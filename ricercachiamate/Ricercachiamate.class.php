<?php
namespace FreePBX\modules;

use DateTimeZone;
use RicercaChiamate\Registro;
use RicercaChiamate\Esportazione;
use Throwable;

require_once __DIR__ . '/Registro.php';
require_once __DIR__ . '/Esportazione.php';

final class Ricercachiamate extends \FreePBX_Helpers implements \BMO
{
    private $freepbx;
    private $options;

    public function __construct($freepbx)
    {
        $this->freepbx = $freepbx;
        $file = '/etc/freepbx-ricerca-chiamate.php';
        $this->options = is_readable($file) ? (array) require $file : [];
    }

    public function install(): void
    {
        if (PHP_VERSION_ID < 70400) {
            throw new \RuntimeException('Ricerca chiamate richiede PHP 7.4 o superiore.');
        }
    }

    public function uninstall(): void
    {
        // Il modulo non possiede tabelle o registrazioni da rimuovere.
    }

    public static function authorized(): bool
    {
        $user = $_SESSION['AMP_user'] ?? null;
        return is_object($user) && method_exists($user, 'checkSection')
            && $user->checkSection('ricercachiamate') && $user->checkSection('cdr');
    }

    public function registry(): Registro
    {
        $config = $this->freepbx->Config();
        $cdr = $this->freepbx->Cdr();
        $localtime = realpath('/etc/localtime');
        $systemZone = $localtime && strpos($localtime, '/zoneinfo/') !== false
            ? explode('/zoneinfo/', $localtime, 2)[1] : date_default_timezone_get();
        return new Registro($cdr->cdrdb, (string) ($config->get('CDRDBTABLENAME') ?: 'cdr'),
            new DateTimeZone($this->options['timezone'] ?? $systemZone), (bool) $config->get('CDRUSEGMT'),
            $this->options['recordings'] ?? ($config->get('MIXMON_DIR') ?: ($config->get('ASTSPOOLDIR') ?: '/var/spool/asterisk') . '/monitor'));
    }

    public static function input(array $source, string $key, string $default = ''): string
    {
        $value = $source[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    public static function filters(array $source, string $today): array
    {
        foreach (['from' => $today, 'to' => $today, 'number' => '', 'source' => '', 'target' => '',
            'direction' => '', 'state' => '', 'audio' => '', 'page' => '1'] as $name => $default) {
            $filter[$name] = Ricercachiamate::input($source, $name, $default);
        }
        $filter['page'] = max(1, min(10, (int) $filter['page']));
        if (!isset(Registro::DIRECTIONS[$filter['direction']])) {
            $filter['direction'] = '';
        }
        if (!isset(Registro::STATES[$filter['state']]) && $filter['state'] !== '__unknown__') {
            $filter['state'] = '';
        }
        if (isset(Registro::STATES[$filter['state']]) && Registro::STATES[$filter['state']] === 'Annullata') {
            $filter['state'] = 'CANCEL';
        }
        return $filter;
    }

    private function ffmpeg(): string
    {
        return $this->options['ffmpeg'] ?? '/usr/bin/ffmpeg';
    }

    public function canConvert(): bool
    {
        return is_executable($this->ffmpeg()) && is_executable('/usr/bin/timeout') && function_exists('proc_open');
    }

    public function ajaxRequest($command, &$settings): bool
    {
        $settings['authenticate'] = true;
        $settings['allowremote'] = false;
        return in_array($command, ['stream', 'download', 'mp3', 'events', 'exportcsv', 'exportpdf'], true);
    }

    public function ajaxHandler(): array
    {
        return ['ok' => false];
    }

    public function ajaxCustomHandler(): bool
    {
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        if (!self::authorized()) {
            return $this->error(403, 'Accesso non autorizzato.');
        }
        try {
            $command = self::input($_POST, 'command', self::input($_GET, 'command'));
            if (in_array($command, ['exportcsv', 'exportpdf'], true)) {
                if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                    header('Allow: POST');
                    return $this->error(405, 'Metodo non consentito.');
                }
                $registry = $this->registry();
                $filter = self::filters($_POST, $registry->today());
                [$calls, $limited] = $registry->search($filter, true);
                if ($command === 'exportcsv') {
                    Esportazione::downloadCsv($registry, $calls);
                } else {
                    Esportazione::printPage($registry, $filter, $calls, $limited);
                }
                return true;
            }
            if ($command === 'events') {
                header('Content-Type: application/json; charset=utf-8');
                $records = $this->registry()->events(self::input($_GET, 'key'));
                $events = [];
                $registry = $this->registry();
                foreach (array_slice($records, 0, 250) as $record) {
                    $events[] = self::event($registry, $record);
                }
                echo json_encode(['events' => $events, 'limited' => count($records) > 250], JSON_INVALID_UTF8_SUBSTITUTE);
                return true;
            }
            if (!in_array($command, ['stream', 'download', 'mp3'], true)) {
                return $this->error(404, 'Funzione non disponibile.');
            }
            $name = self::input($_GET, 'file');
            $path = $this->registry()->recording(self::input($_GET, 'id'), $name, self::input($_GET, 'stamp'));
            if ($path === null) {
                return $this->error(404, 'Registrazione non disponibile.');
            }
            if ($command === 'mp3' && strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'mp3') {
                return $this->convert($path);
            }
            return $this->send($path, basename($path), $command !== 'stream');
        } catch (\InvalidArgumentException $e) {
            return $this->error(400, $e->getMessage());
        } catch (Throwable $e) {
            error_log('ricercachiamate: ' . get_class($e) . ' ' . $e->getCode());
            return $this->error(503, 'Dati temporaneamente non disponibili.');
        }
    }

    private static function event(Registro $registry, array $row): array
    {
        $labels = [
            'CHAN_START' => 'Canale avviato', 'CHAN_END' => 'Canale terminato', 'ANSWER' => 'Risposta del canale',
            'HANGUP' => 'Chiusura della chiamata', 'APP_START' => 'Applicazione avviata', 'APP_END' => 'Applicazione terminata',
            'BRIDGE_ENTER' => 'Ingresso in conversazione', 'BRIDGE_EXIT' => 'Uscita dalla conversazione',
            'BRIDGE_START' => 'Conversazione avviata', 'BRIDGE_END' => 'Conversazione terminata',
            'BLINDTRANSFER' => 'Trasferimento diretto', 'ATTENDEDTRANSFER' => 'Trasferimento con consultazione',
            'PARK_START' => 'Chiamata parcheggiata', 'PARK_END' => 'Uscita dal parcheggio',
            'LINKEDID_END' => 'Fine del flusso', 'FORWARD' => 'Inoltro', 'PICKUP' => 'Presa della chiamata',
            'LOCAL_OPTIMIZE' => 'Ottimizzazione del canale locale', 'USER_DEFINED' => 'Evento personalizzato',
        ];
        return [
            'time' => $registry->displayTime($row['eventtime']),
            'event' => $labels[$row['eventtype']] ?? ('Altro evento (' . $row['eventtype'] . ')'),
            'stage' => self::stage($row['context'], $row['appname']),
            'extension' => $row['exten'], 'channel' => $row['channame'], 'peer' => $row['peer'],
        ];
    }

    public static function stage(string $context, string $application): string
    {
        if (stripos($context, 'ivr-') === 0) {
            return 'Menu vocale (IVR)';
        }
        if ($application === 'Queue' || stripos($context, 'ext-queues') === 0) {
            return 'Coda';
        }
        if (stripos($context, 'ext-group') === 0) {
            return 'Gruppo di squillo';
        }
        if ($application === 'VoiceMail' || stripos($context, 'ext-local-vm') === 0) {
            return 'Segreteria';
        }
        if ($application === 'Dial') {
            return 'Composizione o squillo';
        }
        return $context ?: 'Non disponibile';
    }

    private function convert(string $path): bool
    {
        if (!$this->canConvert()) {
            return $this->error(503, 'Conversione MP3 non disponibile.');
        }
        $temporary = tempnam(sys_get_temp_dir(), 'ricercachiamate-');
        if ($temporary === false) {
            return $this->error(503, 'Impossibile preparare il file temporaneo.');
        }
        try {
            $program = ['/usr/bin/timeout', '-k', '5', '120', $this->ffmpeg(), '-nostdin', '-v', 'error',
                '-i', $path, '-map', '0:a:0', '-map_metadata', '-1', '-vn', '-c:a', 'libmp3lame',
                '-b:a', '64k', '-threads', '1', '-f', 'mp3', '-y', $temporary];
            $discard = ['file', '/dev/null', 'w'];
            $process = proc_open($program, [['file', '/dev/null', 'r'], $discard, $discard], $pipes);
            if (!is_resource($process) || proc_close($process) !== 0 || !filesize($temporary)) {
                return $this->error(503, 'Conversione non riuscita. Scarica il file originale.');
            }
            return $this->send($temporary, pathinfo($path, PATHINFO_FILENAME) . '.mp3', true);
        } finally {
            unlink($temporary);
        }
    }

    private function send(string $path, string $name, bool $download): bool
    {
        $size = filesize($path);
        $handle = fopen($path, 'rb');
        if (!$size || !$handle) {
            return $this->error(404, 'Registrazione non disponibile.');
        }
        $first = 0;
        $last = $size - 1;
        $range = $_SERVER['HTTP_RANGE'] ?? '';
        if ($range !== '' && !$download) {
            if (!preg_match('/\Abytes=([0-9]{0,18})-([0-9]{0,18})\z/', $range, $matches)
                || ($matches[1] === '' && ($matches[2] === '' || (int) $matches[2] === 0))) {
                fclose($handle);
                header('Content-Range: bytes */' . $size);
                return $this->error(416, 'Intervallo audio non valido.');
            }
            if ($matches[1] === '') {
                $first = max(0, $size - (int) $matches[2]);
            } else {
                $first = (int) $matches[1];
                $last = $matches[2] === '' ? $last : min($last, (int) $matches[2]);
            }
            if ($first >= $size || $first > $last) {
                fclose($handle);
                header('Content-Range: bytes */' . $size);
                return $this->error(416, 'Intervallo audio non disponibile.');
            }
            http_response_code(206);
            header("Content-Range: bytes $first-$last/$size");
        }
        $mime = ['wav' => 'audio/wav', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg'];
        $type = $mime[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        if (!$download && $type === 'application/octet-stream') {
            fclose($handle);
            return $this->error(415, 'Ascolto nel browser non disponibile per questo formato.');
        }
        $remaining = $last - $first + 1;
        header('Content-Type: ' . $type);
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $name . '"');
        header('Content-Length: ' . $remaining);
        if (!$download) {
            header('Accept-Ranges: bytes');
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
            fseek($handle, $first);
            while ($remaining > 0 && !connection_aborted()) {
                $chunk = fread($handle, min(65536, $remaining));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
            }
        }
        fclose($handle);
        return true;
    }

    private function error(int $code, string $message): bool
    {
        http_response_code($code);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        return true;
    }
}
