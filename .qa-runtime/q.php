<?php
$p = new PDO('sqlite:'.getenv('QA_DB'));
$p->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$sql = $argv[1] ?? getenv('QA_SQL');
foreach ($p->query($sql) as $r) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
}
