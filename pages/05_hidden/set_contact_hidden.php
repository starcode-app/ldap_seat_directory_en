<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();
try {
    $ldap_dn = post('ldap_dn');
    $is_hidden = (int)post('is_hidden', 0) === 1 ? 1 : 0;
    if ($ldap_dn === '') {
        json_out(['ok'=>false,'message'=>'缺少 LDAP DN']);
    }
    $stmt = db()->prepare('UPDATE ldap_contacts SET is_hidden = ?, hidden_at = CASE WHEN ? = 1 THEN datetime("now") ELSE NULL END WHERE ldap_dn = ?');
    $stmt->execute([$is_hidden, $is_hidden, $ldap_dn]);
    if ($stmt->rowCount() === 0) {
        json_out(['ok'=>false,'message'=>'找不到人員資料']);
    }
    json_out(['ok'=>true,'message'=>$is_hidden ? '已設為隱藏' : '已恢復顯示']);
} catch (Throwable $e) {
    json_out(['ok'=>false,'message'=>'系統錯誤：' . $e->getMessage()]);
}
