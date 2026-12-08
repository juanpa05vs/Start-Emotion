<?php

for ($e = 4; $e <= 20; $e++) {
    for ($s = 4; $s <= 20; $s++) {
        for ($a = 2; $a <= 10; $a++) {
            $se = (int) round((($e - 4) / 16) * 100);
            $ss = (int) round((($s - 4) / 16) * 100);
            $sa = (int) round((($a - 2) / 8) * 100);
            $gl = (int) round(max(0, min(100, ($se * 0.40) + ($ss * 0.50) + ((100 - $sa) * 0.10))));
            if (($gl === 34 || $gl === 35) && $a >= 6) {
                echo "global=$gl e=$e s=$s a=$a (subes $se $ss $sa)\n";
            }
        }
    }
}
