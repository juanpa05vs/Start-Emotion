<?php
$db = getenv('QA_DB');
$p = new PDO('sqlite:'.$db);
echo "DB file: $db\n";
foreach ($p->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name") as $r) {
    echo ' - '.$r[0]."\n";
}
echo 'sessions='.$p->query('SELECT COUNT(*) FROM sessions')->fetchColumn()."\n";
echo 'usuarios='.$p->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()."\n";
echo 'consentimientos='.$p->query('SELECT COUNT(*) FROM consentimientos')->fetchColumn()."\n";
echo 'registros_emociones='.$p->query('SELECT COUNT(*) FROM registros_emociones')->fetchColumn()."\n";
