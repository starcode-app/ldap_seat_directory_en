<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();
try {
    $id = (int)post('id');
    $ldap_dn = post('ldap_dn');
    if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少卡片 ID']);
    $stmt = db()->prepare('UPDATE floor_objects SET ldap_dn = ?, updated_at = datetime("now") WHERE id = ? AND object_type = "seat"');
    $stmt->execute([$ldap_dn, $id]);
    $stmt = db()->prepare('SELECT fo.*, lc.cn, lc.telephone_number, lc.is_hidden, pcl.line_codes FROM floor_objects fo LEFT JOIN ldap_contacts lc ON lc.ldap_dn = fo.ldap_dn LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE fo.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    json_out(['ok'=>true,'message'=>'已Bind Contact','data'=>[
        'id'=>(int)$row['id'],
        'object_type'=>$row['object_type'],
        'text'=>$row['text'],
        'bg_color'=>$row['bg_color'],
        'border_color'=>$row['border_color'],
        'font_size'=>(int)$row['font_size'],
        'cn'=>$row['cn'],
        'telephone_number'=>$row['telephone_number'],
        'line_code'=>$row['line_codes'] ?? '',
        'is_hidden'=>(int)($row['is_hidden'] ?? 0)
    ]]);
} catch (Throwable $e) {
    json_out(['ok'=>false,'message'=>'系統錯誤：'.$e->getMessage()]);
}
