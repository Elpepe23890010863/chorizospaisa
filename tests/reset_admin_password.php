<?php
require_once __DIR__ . '/../config/config.php';
$db = Database::getInstance()->getConnection();
$old = [];
$q = $db->query("SELECT id,email,password FROM usuarios WHERE email LIKE '%admin%'");
while($r=$q->fetch_assoc()) $old[]=$r;
file_put_contents(__DIR__.'/admin_password_backup.json', json_encode($old, JSON_PRETTY_PRINT));

$newHash = password_hash('password', PASSWORD_BCRYPT, ['cost'=>10]);
$stmt = $db->prepare("UPDATE usuarios SET password = ? WHERE email = ?");
$emails = ['admin@chorizopaisa.local','admin@visionreal.com','admin@chorizopaisa'];
$updated = [];
foreach ($emails as $e) {
    $s = $db->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
    $s->bind_param('s', $e); $s->execute(); $res=$s->get_result()->fetch_assoc();
    if ($res) {
        $u = $db->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $u->bind_param('si', $newHash, $res['id']);
        $u->execute();
        $updated[] = $e;
    }
}
// Also update first admin found
$s2 = $db->prepare("SELECT id,email FROM usuarios WHERE rol='admin' LIMIT 1");
$s2->execute(); $a = $s2->get_result()->fetch_assoc();
if ($a) {
    $u = $db->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
    $u->bind_param('si', $newHash, $a['id']);
    $u->execute();
    $updated[] = $a['email'];
}

echo json_encode(['updated'=>$updated, 'backup_file'=>'tests/admin_password_backup.json']);
