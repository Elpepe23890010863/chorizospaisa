<?php
$hash = '$2y$10$r9h.cIPz0gi.URNNX3kh2OPST9/PgBkqquzi.Ss7KIUgO2t0jKMzK';
$tests = ['password','admin','123456','admin123'];
$out = [];
foreach ($tests as $t) {
    $out[$t] = password_verify($t, $hash) ? true : false;
}
echo json_encode($out, JSON_PRETTY_PRINT);
