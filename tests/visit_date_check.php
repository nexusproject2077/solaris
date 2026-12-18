<?php

require dirname(__DIR__).'/src/Service/VisitDate.php';

use App\Service\VisitDate;

$today = new DateTimeImmutable('2026-12-18', new DateTimeZone('Europe/Paris'));
foreach ([
    '2026-12-18' => true,
    '2027-01-05' => true,
    '2028-02-29' => true,
    '2028-12-18' => true,
    '2028-12-19' => false,
    '2026-12-17' => false,
    '2027-02-29' => false,
    '2027-02-30' => false,
    '2027-1-01' => false,
    '' => false,
] as $input => $expected) {
    if ((VisitDate::parse($input, $today) !== null) !== $expected) {
        throw new RuntimeException('Unexpected result: '.$input);
    }
}
echo "Visit date checks passed.\n";
