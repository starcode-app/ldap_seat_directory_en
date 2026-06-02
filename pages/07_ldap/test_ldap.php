<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
try {
    $conn = ldap_connect_by_settings();
    ldap_unbind($conn);
    json_out(['ok'=>true,'message'=>'LDAP 連線成功']);
} catch (Throwable $e) {
    json_out(['ok'=>false,'message'=>$e->getMessage()]);
}
