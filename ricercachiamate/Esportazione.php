<?php
namespace RicercaChiamate;

final class Esportazione
{
    const COLUMNS = ['Data e ora', 'Esito', 'Direzione', 'Mittente', 'Destinazione', 'Interno che risponde', 'Durata (s)'];

    public static function row(Registro $registry, array $call): array
    {
        return [
            $registry->displayTime($call['stamp']), Registro::stateLabel($call['state']),
            Registro::DIRECTIONS[$call['direction']], $call['source'], $call['target'],
            $call['extension'], (int) $call['duration'],
        ];
    }

    private static function csvField($value)
    {
        // Keep caller-controlled strings from becoming formulas in spreadsheets.
        if (is_string($value) && preg_match('/\A[\x00-\x20]*[=+@-]|\A[\r\n\t]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    public static function downloadCsv(Registro $registry, array $calls): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="chiamate.csv"');
        $stream = fopen('php://output', 'wb');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, self::COLUMNS, ';', '"', '');
        foreach ($calls as $call) {
            fputcsv($stream, array_map([self::class, 'csvField'], self::row($registry, $call)), ';', '"', '');
        }
        fclose($stream);
    }

    public static function printPage(Registro $registry, array $filter, array $calls, bool $limited): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        $escape = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $from = \DateTimeImmutable::createFromFormat('!Y-m-d', $filter['from'])->format('d/m/Y');
        $to = \DateTimeImmutable::createFromFormat('!Y-m-d', $filter['to'])->format('d/m/Y');
        ?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ricerca chiamate</title>
    <link rel="stylesheet" href="modules/ricercachiamate/assets/page.css?v=3">
    <script src="modules/ricercachiamate/assets/page.js?v=3" defer></script>
</head>
<body class="rc-print">
    <main class="rc-page">
        <div class="rc-results-heading">
            <h1>Ricerca chiamate</h1>
            <button type="button" class="rc-print-action" data-rc-print>Stampa / Salva come PDF</button>
        </div>
        <p><?= $escape($from) ?> – <?= $escape($to) ?> · <?= count($calls) ?> risultati</p>
        <?php if ($limited): ?><p>Ricerca limitata alle 500 chiamate candidate più recenti.</p><?php endif; ?>
        <table class="rc-results rc-print-results" aria-label="Risultati della ricerca chiamate">
            <thead><tr>
                <?php foreach (self::COLUMNS as $label): ?><th scope="col"><?= $escape($label) ?></th><?php endforeach; ?>
            </tr></thead>
            <tbody>
                <?php foreach ($calls as $call): ?>
                    <tr>
                        <?php foreach (self::row($registry, $call) as $position => $value): ?>
                            <td>
                                <?php if ($position === 1): ?>
                                    <strong class="rc-state <?= self::tone($call['state']) ?>"><?= $escape($value) ?></strong>
                                <?php else: ?><?= $escape($value === '' ? '—' : $value) ?><?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
        <?php
    }

    public static function tone(string $state): string
    {
        if ($state === 'ANSWERED') {
            return 'rc-state-good';
        }
        return in_array($state, ['NO ANSWER', 'BUSY', 'FAILED', 'CONGESTION', 'CANCEL'], true)
            ? 'rc-state-attention' : 'rc-state-neutral';
    }
}
