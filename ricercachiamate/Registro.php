<?php
namespace RicercaChiamate;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;

final class Registro
{
    const MAX_GROUPS = 500;
    const PAGE_SIZE = 50;
    const STATES = [
        'ANSWERED' => 'Risposta', 'NO ANSWER' => 'Non risposta', 'BUSY' => 'Occupato',
        'FAILED' => 'Fallita', 'CONGESTION' => 'Congestione', 'CANCEL' => 'Annullata',
        'CANCELLED' => 'Annullata', 'CANCELED' => 'Annullata',
    ];
    const DIRECTIONS = ['in' => 'Entrata', 'out' => 'Uscita', 'internal' => 'Interna', 'unknown' => 'Indeterminata'];

    private $db;
    private $table;
    private $timezone;
    private $storageTimezone;
    private $root;

    public function __construct(PDO $db, string $table, DateTimeZone $timezone, bool $gmt, string $root)
    {
        $this->db = $db;
        $this->table = self::identifier($table);
        $this->timezone = $timezone;
        $this->storageTimezone = $gmt ? new DateTimeZone('UTC') : $timezone;
        $this->root = $root;
    }

    private static function identifier(string $value): string
    {
        if (!preg_match('/\A[A-Za-z0-9_]+\z/', $value)) {
            throw new InvalidArgumentException('Nome della tabella CDR non supportato.');
        }
        return '`' . $value . '`';
    }

    public function today(): string
    {
        return (new DateTimeImmutable('now', $this->timezone))->format('Y-m-d');
    }

    public function displayTime(string $value): string
    {
        return (new DateTimeImmutable($value, $this->storageTimezone))->setTimezone($this->timezone)->format('d/m/Y H:i:s');
    }

    public function bounds(string $from, string $to): array
    {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $from, $this->timezone);
        $end = DateTimeImmutable::createFromFormat('!Y-m-d', $to, $this->timezone);
        if (!$start || !$end || $start->format('Y-m-d') !== $from || $end->format('Y-m-d') !== $to) {
            throw new InvalidArgumentException('Inserisci due date valide.');
        }
        if ($end < $start || $start->diff($end)->days > 30) {
            throw new InvalidArgumentException('Seleziona un intervallo da 1 a 31 giorni.');
        }
        return [$start->setTimezone($this->storageTimezone)->format('Y-m-d H:i:s'),
            $end->modify('+1 day')->setTimezone($this->storageTimezone)->format('Y-m-d H:i:s')];
    }

    public static function variants(string $value): array
    {
        $value = preg_replace('/[\s().-]/', '', $value);
        if (!preg_match('/\A\+?[0-9*#]{1,24}\z/', $value)) {
            throw new InvalidArgumentException('Inserisci un numero o interno valido.');
        }
        if (preg_match('/\A(?:\+39|0039)([0-9]{6,12})\z/', $value, $parts)
            || preg_match('/\A39([0-9]{9,10})\z/', $value, $parts)
            || preg_match('/\A([0-9]{6,12})\z/', $value, $parts)) {
            $number = $parts[1];
            return [$number, '+39' . $number, '0039' . $number, '39' . $number];
        }
        return [$value];
    }

    private function rows(string $sql, array $params): array
    {
        $statement = $this->db->prepare($sql);
        if (!$statement || !$statement->execute($params)) {
            throw new \RuntimeException('Lettura archivio non riuscita.');
        }
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function numberClause(array $columns, string $input, array &$params): string
    {
        $variants = self::variants($input);
        $placeholders = implode(',', array_fill(0, count($variants), '?'));
        $clauses = [];
        foreach ($columns as $column) {
            $normalized = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column,' ',''),'-',''),'(',''),')',''),'.','')";
            $clauses[] = "$normalized IN ($placeholders)";
            array_push($params, ...$variants);
        }
        return '(' . implode(' OR ', $clauses) . ')';
    }

    public function search(array $filter, bool $all = false): array
    {
        $bounds = $this->bounds($filter['from'], $filter['to']);
        $params = $bounds;
        $where = ['calldate >= ?', 'calldate < ?'];
        $source = ['src', 'cnum', 'outbound_cnum'];
        $target = ['dst', 'did'];
        foreach (['number' => array_merge($source, $target), 'source' => $source, 'target' => $target] as $name => $columns) {
            if ($filter[$name] !== '') {
                $where[] = $this->numberClause($columns, $filter[$name], $params);
            }
        }
        $group = "COALESCE(NULLIF(linkedid,''), NULLIF(uniqueid,''))";
        $candidates = $this->rows("SELECT $group AS call_key, MAX(calldate) AS stamp FROM {$this->table} WHERE "
            . implode(' AND ', $where) . " AND $group IS NOT NULL GROUP BY call_key ORDER BY stamp DESC, call_key DESC LIMIT 501", $params);
        $limited = count($candidates) > self::MAX_GROUPS;
        $keys = array_column(array_slice($candidates, 0, self::MAX_GROUPS), 'call_key');
        if (!$keys) {
            return [[], $limited, 0];
        }
        $marks = implode(',', array_fill(0, count($keys), '?'));
        // Extend the window to include legs that start just outside the selected dates.
        $legs = $this->rows("SELECT *,$group AS call_key FROM {$this->table}
            WHERE calldate >= DATE_SUB(?, INTERVAL 1 DAY) AND calldate < DATE_ADD(?, INTERVAL 1 DAY)
              AND $group IN ($marks) ORDER BY calldate, sequence LIMIT 30001", array_merge($bounds, $keys));
        if (count($legs) > 30000) {
            throw new InvalidArgumentException('Troppi passaggi da consultare. Riduci l’intervallo o filtra per numero.');
        }
        $groups = [];
        foreach ($legs as $leg) {
            $groups[$leg['call_key']][] = $leg;
        }
        $calls = [];
        foreach ($keys as $key) {
            if (!isset($groups[$key])) {
                continue;
            }
            $call = $this->summarize($groups[$key]);
            if (($filter['direction'] && $call['direction'] !== $filter['direction'])
                || ($filter['state'] === '__unknown__' && isset(self::STATES[$call['state']])
                    || $filter['state'] && $filter['state'] !== '__unknown__' && $call['state'] !== $filter['state'])
                || ($filter['audio'] === '1' && !$call['audio'])
                || ($filter['audio'] === '0' && $call['audio'])) {
                continue;
            }
            $calls[] = $call;
        }
        return [$all ? $calls : array_slice($calls, ($filter['page'] - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            $limited, count($calls)];
    }

    private static function legDirection(array $leg): string
    {
        $recording = strtolower($leg['recordingfile']);
        foreach (['internal', 'out', 'in'] as $prefix) {
            if (strpos($recording, $prefix . '-') === 0) {
                return $prefix;
            }
        }
        $context = strtolower($leg['dcontext']);
        if (preg_match('/^(from-trunk|from-pstn|ext-did)/', $context) || $leg['did'] !== '') {
            return 'in';
        }
        if (preg_match('/^(outbound|macro-dialout|sub-dialout|from-internal-additional-out)/', $context)) {
            return 'out';
        }
        if (in_array($context, ['ext-local', 'from-internal'], true)
            && preg_match('/\A[0-9]{2,6}\z/', $leg['src']) && preg_match('/\A[0-9]{2,6}\z/', $leg['dst'])) {
            return 'internal';
        }
        return 'unknown';
    }

    public static function extension(string $channel): string
    {
        return preg_match('~^(?:PJSIP|SIP|DAHDI|IAX2)/([0-9]{1,8})-[a-f0-9]+$~i', $channel, $match) ? $match[1] : '';
    }

    private function summarize(array $legs): array
    {
        $first = $legs[0];
        $main = $first;
        $direction = 'unknown';
        $audio = [];
        $state = '';
        $answeredBy = '';
        $answered = false;
        $approximate = false;
        $duration = 0;
        foreach ($legs as $leg) {
            $legDirection = self::legDirection($leg);
            if ($direction === 'unknown' && $legDirection !== 'unknown') {
                $direction = $legDirection;
                $main = $leg;
            }
            $duration = max($duration, (int) $leg['duration']);
            $approximate = $approximate || strpos($leg['userfield'], 'RECUPERO ') === 0;
            if ($state === '' && $leg['disposition'] !== '') {
                $state = $leg['disposition'];
            }
            if ($leg['disposition'] === 'ANSWERED') {
                $answered = true;
                $targetExtension = self::extension($leg['dstchannel']);
                if ($answeredBy === '' && $targetExtension !== '' && $legDirection !== 'out' && trim($leg['dstchannel']) !== '') {
                    $answeredBy = $targetExtension;
                }
            }
            $name = $leg['recordingfile'];
            if ($name !== '' && !isset($audio[$name]) && $this->path($name, $leg['calldate']) !== null) {
                $audio[$name] = ['name' => $name, 'id' => $leg['uniqueid'], 'stamp' => $leg['calldate']];
            }
        }
        if ($answered) {
            $state = 'ANSWERED';
        } elseif (in_array($state, ['CANCELLED', 'CANCELED'], true)) {
            $state = 'CANCEL';
        }
        $source = $main['src'];
        $target = $main['dst'];
        if ($direction === 'in' && $main['did'] !== '') {
            $target = $main['did'];
        }
        if ($direction === 'out' && self::extension($main['channel']) !== '') {
            $source = self::extension($main['channel']);
        }
        return ['key' => $first['call_key'], 'stamp' => $first['calldate'], 'source' => $source, 'target' => $target,
            'direction' => $direction, 'state' => $state, 'extension' => $answeredBy, 'duration' => $duration,
            'audio' => $audio, 'legs' => $legs, 'approximate' => $approximate];
    }

    public static function stateLabel(string $state): string
    {
        return self::STATES[$state] ?? ($state === '' ? 'Non disponibile' : 'Altro esito (' . $state . ')');
    }

    public function events(string $key): array
    {
        if ($key === '' || strlen($key) > 64) {
            throw new InvalidArgumentException('Identificativo chiamata non valido.');
        }
        return $this->rows("SELECT eventtime,eventtype,exten,context,channame,peer,appname
            FROM cel WHERE linkedid = ? OR uniqueid = ? ORDER BY eventtime,id LIMIT 251", [$key, $key]);
    }

    public function recording(string $id, string $fingerprint, string $stamp): ?string
    {
        if ($id === '' || strlen($id) > 64 || !preg_match('/\A[a-f0-9]{64}\z/', $fingerprint) || strlen($stamp) !== 19) {
            return null;
        }
        $found = $this->rows("SELECT calldate, recordingfile FROM {$this->table}
            WHERE uniqueid = ? AND calldate = ? AND SHA2(recordingfile, 256) = ? LIMIT 1", [$id, $stamp, $fingerprint]);
        return $found ? $this->path($found[0]['recordingfile'], $found[0]['calldate']) : null;
    }

    private function path(string $name, string $stamp): ?string
    {
        if (!preg_match('/\A[+A-Za-z0-9_.#@=-]+\.(wav|wav49|mp3|ogg|gsm|ulaw|alaw)\z/i', $name)) {
            return null;
        }
        $root = realpath($this->root);
        if ($root === false || $root === '/') {
            return null;
        }
        $recordingDate = null;
        if (preg_match('/-(\d{4})(\d{2})(\d{2})-\d{6}-/', $name, $date) && checkdate((int)$date[2], (int)$date[3], (int)$date[1])) {
            $recordingDate = $date[1] . '/' . $date[2] . '/' . $date[3];
        }
        $dirs = array_unique(array_filter([$recordingDate, (new DateTimeImmutable($stamp, $this->storageTimezone))->setTimezone($this->timezone)->format('Y/m/d'), '.']));
        $filename = strcasecmp(substr($name, -6), '.wav49') === 0 ? substr($name, 0, -6) . '.WAV' : $name;
        foreach ($dirs as $dir) {
            $path = realpath($root . '/' . $dir . '/' . $filename);
            if ($path !== false && strpos($path, $root . '/') === 0 && is_file($path) && is_readable($path)
                && filesize($path) > (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'wav' ? 44 : 0)) {
                return $path;
            }
        }
        return null;
    }
}
