<?php

$eScores = [];
$sScores = [];
$aRaw = [];
for ($raw = 4; $raw <= 20; $raw++) {
    $eScores[] = (int) round((($raw - 4) / 16) * 100);
    $sScores[] = (int) round((($raw - 4) / 16) * 100);
}
for ($raw = 2; $raw <= 10; $raw++) {
    $aRaw[$raw] = (int) round((($raw - 2) / 8) * 100);
}
$eScores = array_values(array_unique($eScores));
$sScores = array_values(array_unique($sScores));

foreach ([34, 35, 39, 40, 69, 70, 71] as $target) {
    $found = [];
    foreach ($eScores as $e) {
        foreach ($sScores as $s) {
            foreach ($aRaw as $rawA => $a) {
                $g = (int) round(max(0, min(100, $e * 0.4 + $s * 0.5 + (100 - $a) * 0.1)));
                if ($g === $target) {
                    $found[] = ['e' => $e, 's' => $s, 'a' => $a, 'rawA' => $rawA, 'exact' => $e * 0.4 + $s * 0.5 + (100 - $a) * 0.1];
                }
            }
        }
    }
    echo $target.': '.json_encode(array_slice($found, 0, 4)).PHP_EOL;
}
