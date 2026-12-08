<?php

$g = [];
for ($e = 4; $e <= 20; $e++) {
    for ($s = 4; $s <= 20; $s++) {
        for ($a = 2; $a <= 10; $a++) {
            $se = (int) round((($e - 4) / 16) * 100);
            $ss = (int) round((($s - 4) / 16) * 100);
            $sa = (int) round((($a - 2) / 8) * 100);
            $gl = (int) round(max(0, min(100, ($se * 0.40) + ($ss * 0.50) + ((100 - $sa) * 0.10))));
            $g[$gl][] = [$e, $s, $a, $se, $ss, $sa];
        }
    }
}

ksort($g);

foreach ([0, 1, 34, 35, 39, 40, 41, 69, 70, 71, 99, 100] as $k) {
    echo $k.': '.(isset($g[$k]) ? count($g[$k]).' combos, ej '.json_encode($g[$k][0]) : 'none').PHP_EOL;
}
