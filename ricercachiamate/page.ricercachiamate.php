<?php
if (!defined('FREEPBX_IS_AUTH')) {
    http_response_code(403);
    exit;
}
use FreePBX\modules\Ricercachiamate;
use RicercaChiamate\Registro;
require_once __DIR__ . '/Ricercachiamate.class.php';
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
if (!Ricercachiamate::authorized()) {
    http_response_code(403);
    echo '<p>Accesso non autorizzato alla ricerca chiamate.</p>';
    return;
}

$module = FreePBX::Ricercachiamate();
$searched = ($_POST['rc_search'] ?? '') === '1';
$error = '';
$calls = [];
$limited = false;
$total = 0;
$filter = [];
$flow = static function (array $audio, string $command): string {
    return '?' . http_build_query(['module' => 'ricercachiamate', 'command' => $command,
        'id' => $audio['id'], 'stamp' => $audio['stamp'], 'file' => hash('sha256', $audio['name'])]);
};
try {
    $registry = $module->registry();
    $today = $registry->today();
    $filter = Ricercachiamate::filters($_POST, $today);
    if ($searched) {
        [$calls, $limited, $total] = $registry->search($filter);
    }
} catch (InvalidArgumentException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log('ricercachiamate: ' . get_class($exception) . ' ' . $exception->getCode());
    $error = 'Archivio temporaneamente non disponibile. Contatta l’amministratore del centralino.';
}
?>
<link rel="stylesheet" href="modules/ricercachiamate/assets/page.css?v=3">
<script src="modules/ricercachiamate/assets/page.js?v=3" defer></script>
<div class="rc-page" lang="it">
    <h1>Ricerca chiamate</h1>
    <?php if ($error !== ''): ?><div class="alert alert-warning" role="alert"><?= $escape($error) ?></div><?php endif; ?>
    <?php if (!$filter) { return; } ?>
    <form method="post" action="config.php?display=ricercachiamate" class="rc-form">
        <input type="hidden" name="rc_search" value="1">
        <div class="rc-dates">
            <label>Dal <input class="form-control" type="date" name="from" required value="<?= $escape($filter['from']) ?>"></label>
            <label>Al <input class="form-control" type="date" name="to" required value="<?= $escape($filter['to']) ?>"></label>
            <button type="button" class="btn btn-default" data-rc-date="<?= $escape($today) ?>">Oggi</button>
            <button type="button" class="btn btn-default" data-rc-date="<?= $escape((new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d')) ?>">Ieri</button>
        </div>
        <div class="rc-grid">
            <?php foreach (['number' => 'Numero (mittente o destinatario)', 'source' => 'Mittente', 'target' => 'Destinazione'] as $name => $label): ?>
                <label><?= $escape($label) ?><input class="form-control" name="<?= $escape($name) ?>"
                    type="tel" maxlength="32" value="<?= $escape($filter[$name]) ?>"></label>
            <?php endforeach; ?>
            <?php foreach (['direction' => ['Direzione', Registro::DIRECTIONS],
                'state' => ['Esito', array_diff_key(Registro::STATES, ['CANCELLED' => true, 'CANCELED' => true]) + ['__unknown__' => 'Altro o non disponibile']],
                'audio' => ['Registrazione', ['1' => 'Con audio', '0' => 'Senza audio']]] as $name => [$label, $items]): ?>
                <label><?= $escape($label) ?>
                    <select class="form-control" name="<?= $escape($name) ?>">
                        <option value="">Tutti</option>
                        <?php foreach ($items as $value => $text): ?>
                            <option value="<?= $escape($value) ?>" <?= $filter[$name] === (string) $value ? 'selected' : '' ?>><?= $escape($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-primary" type="submit" name="page" value="1">Cerca</button>
        <?php if ($searched && !$error && $total > Registro::PAGE_SIZE): ?>
            <nav class="rc-pagination" aria-label="Pagine dei risultati">
                <?php for ($page = 1; $page <= (int) ceil($total / Registro::PAGE_SIZE); $page++): ?>
                    <button class="btn btn-default" type="submit" name="page" value="<?= $page ?>"
                        <?= $filter['page'] === $page ? 'aria-current="page" disabled' : '' ?>><?= $page ?></button>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </form>
    <?php if ($searched && !$error): ?>
        <div class="rc-results-heading">
            <h2>Risultati <span class="rc-total"><?= $total ?></span></h2>
            <?php if ($total > 0): ?>
                <form method="post" action="ajax.php" class="rc-exports">
                    <input type="hidden" name="module" value="ricercachiamate">
                    <?php foreach ($filter as $field => $value): ?>
                        <input type="hidden" name="<?= $escape($field) ?>" value="<?= $escape($value) ?>">
                    <?php endforeach; ?>
                    <button class="btn btn-default btn-sm" name="command" value="exportcsv">Esporta CSV</button>
                    <button class="btn btn-default btn-sm" name="command" value="exportpdf" formtarget="_blank">Stampa / PDF</button>
                </form>
            <?php endif; ?>
        </div>
        <?php if ($limited): ?><div class="alert alert-info">Ricerca limitata alle 500 chiamate candidate più recenti. Riduci l’intervallo o filtra per numero per cercare nello storico restante.</div><?php endif; ?>
        <?php if (!$calls): ?>
            <p>Nessuna chiamata trovata in questa pagina.</p>
        <?php else:
            $columns = ['Data e ora', 'Esito', 'Direzione', 'Mittente', 'Destinazione', 'Interno che risponde', 'Durata', 'Audio', 'Percorso'];
            $legColumns = ['Data e ora', 'Mittente', 'Destinazione', 'Passaggio', 'Esito del ramo'];
            $head = static function (array $labels) use ($escape): void { ?>
                <thead role="rowgroup"><tr role="row">
                    <?php foreach ($labels as $label): ?><th scope="col" role="columnheader"><?= $escape($label) ?></th><?php endforeach; ?>
                </tr></thead>
            <?php };
            $cells = static function (array $labels, array $values) use ($escape): void {
                foreach ($values as $position => $value): ?>
                    <td role="cell" data-label="<?= $escape($labels[$position]) ?>"><?= $escape($value) ?></td>
                <?php endforeach;
            };
        ?>
            <table class="table table-condensed rc-results" role="table" aria-label="Risultati della ricerca chiamate">
                <?php $head($columns); ?>
                <?php foreach ($calls as $index => $call):
                    $pathId = 'rc-path-' . $index;
                    $audioId = 'rc-audio-' . $index;
                    $tone = \RicercaChiamate\Esportazione::tone($call['state']);
                ?>
                    <tbody role="rowgroup">
                        <tr class="rc-result" role="row">
                            <td role="cell" data-label="Data e ora"><time><?= $escape($registry->displayTime($call['stamp'])) ?></time></td>
                            <td role="cell" data-label="Esito">
                                <strong class="rc-state <?= $tone ?>"><?= $escape(Registro::stateLabel($call['state'])) ?></strong>
                                <?php if ($call['approximate']): ?><small class="rc-note">Scheda parziale</small><?php endif; ?>
                            </td>
                            <?php $cells(array_slice($columns, 2), [Registro::DIRECTIONS[$call['direction']],
                                $call['source'] ?: 'Sconosciuto', $call['target'] ?: 'Sconosciuta', $call['extension'] ?: '—',
                                (int) $call['duration'] . ' s']); ?>
                            <td role="cell" data-label="Audio">
                                <?php if ($call['audio']): ?>
                                    <button type="button" class="btn btn-default btn-sm" aria-expanded="false" aria-controls="<?= $audioId ?>"
                                        data-rc-toggle>Apri audio<?= count($call['audio']) > 1 ? ' (' . count($call['audio']) . ')' : '' ?></button>
                                <?php else: ?><span class="rc-muted">Non disponibile</span><?php endif; ?>
                            </td>
                            <td role="cell" data-label="Percorso">
                                <button type="button" class="btn btn-default btn-sm" aria-expanded="false" aria-controls="<?= $pathId ?>"
                                    data-rc-toggle>Apri percorso</button>
                            </td>
                        </tr>
                        <?php if ($call['audio']): ?>
                            <tr id="<?= $audioId ?>" class="rc-panel" role="row" hidden>
                                <td colspan="9" role="cell">
                                    <?php $audioIndex = 0; foreach ($call['audio'] as $recording): ++$audioIndex; ?>
                                        <div class="rc-audio">
                                            <?php if (count($call['audio']) > 1): ?><strong>Audio <?= $audioIndex ?></strong><?php endif; ?>
                                            <?php if (preg_match('/\.(wav|wav49|mp3|ogg)$/i', $recording['name'])): ?>
                                                <audio controls preload="none" aria-label="Ascolta registrazione <?= $audioIndex ?>" src="ajax.php<?= $escape($flow($recording, 'stream')) ?>"></audio>
                                            <?php endif; ?>
                                            <a class="btn btn-default btn-sm" href="ajax.php<?= $escape($flow($recording, 'download')) ?>">Scarica originale</a>
                                            <?php if ($module->canConvert() && !preg_match('/\.mp3$/i', $recording['name'])): ?>
                                                <a class="btn btn-default btn-sm" href="ajax.php<?= $escape($flow($recording, 'mp3')) ?>">Scarica MP3</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr id="<?= $pathId ?>" class="rc-panel" role="row" hidden>
                            <td colspan="9" role="cell">
                                <h3>Percorso della chiamata</h3>
                                <table class="table table-condensed rc-legs" role="table" aria-label="Passaggi della chiamata">
                                    <?php $head($legColumns); ?>
                                    <tbody role="rowgroup">
                                        <?php foreach ($call['legs'] as $leg): ?>
                                            <tr role="row">
                                                <?php $cells($legColumns, [$registry->displayTime($leg['calldate']), $leg['src'],
                                                    Registro::extension($leg['dstchannel']) ?: $leg['dst'],
                                                    Ricercachiamate::stage($leg['dcontext'], $leg['lastapp']),
                                                    Registro::stateLabel($leg['disposition'])]); ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <button type="button" class="btn btn-default btn-sm" data-rc-events="ajax.php?<?= $escape(http_build_query([
                                    'module' => 'ricercachiamate', 'command' => 'events', 'key' => $call['key'],
                                ])) ?>">Mostra eventi di Asterisk</button>
                                <div class="rc-events" aria-live="polite"></div>
                            </td>
                        </tr>
                    </tbody>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>
