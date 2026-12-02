<?php
require dirname(__DIR__) . '/ricercachiamate/Registro.php';

use RicercaChiamate\Registro;
final class OfflinePdo extends PDO
{
    public function __construct() {}
}

function assertSame($expected, $value, string $test): void
{
    if ($expected !== $value) {
        throw new RuntimeException('Controllo fallito: ' . $test);
    }
}

$registry = new Registro(new OfflinePdo(), 'cdr', new DateTimeZone('Europe/Rome'), true, '/dev/null');
assertSame(['3200000000', '+393200000000', '00393200000000', '393200000000'],
    Registro::variants('+39 (320) 000-0000'), 'prefissi italiani');
assertSame(['0212345678', '+390212345678', '00390212345678', '390212345678'],
    Registro::variants('0039 02 12345678'), 'zero iniziale del fisso');
assertSame(['211'], Registro::variants('211'), 'interno');
assertSame(['2026-03-28 23:00:00', '2026-03-29 22:00:00'],
    $registry->bounds('2026-03-29', '2026-03-29'), 'cambio ora legale');
assertSame('02/12/2026 01:15:00', $registry->displayTime('2026-12-02 00:15:00'), 'orario italiano');
assertSame('Non risposta', Registro::stateLabel('NO ANSWER'), 'traduzione esito');
assertSame('211', Registro::extension('PJSIP/211-0001ab00'), 'interno da canale');
try {
    $registry->bounds('2026-02-31', '2026-03-01');
    throw new RuntimeException('Data inesistente accettata');
} catch (InvalidArgumentException $expected) {
}
try {
    Registro::variants('1 OR 1=1');
    throw new RuntimeException('Numero non valido accettato');
} catch (InvalidArgumentException $expected) {
}
echo "Controlli offline riusciti.\n";
