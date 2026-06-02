<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();
if (!is_admin()) json_out(['ok'=>false,'message'=>'無權限']);
try {
    $id = (int)post('id');
    $data = [
        post('phone_card_name'),
        post('line_code'),
        post('extension_no'),
        post('has_phone'),
        post('phone_location'),
        post('note'),
        post('note2'),
        post('note3')
    ];
    if ($id > 0) {
        $stmt = db()->prepare('UPDATE phone_card_lines SET phone_card_name=?, line_code=?, extension_no=?, has_phone=?, phone_location=?, note=?, note2=?, note3=?, updated_at=datetime("now") WHERE id=?');
        $data[] = $id;
        $stmt->execute($data);
        json_out(['ok'=>true,'message'=>'線位資料已更新']);
    }
    $stmt = db()->prepare('INSERT INTO phone_card_lines(phone_card_name, line_code, extension_no, has_phone, phone_location, note, note2, note3, updated_at) VALUES(?,?,?,?,?,?,?,?,datetime("now"))');
    $stmt->execute($data);
    json_out(['ok'=>true,'message'=>'線位資料Added']);
} catch (Throwable $e) {
    json_out(['ok'=>false,'message'=>'系統錯誤：'.$e->getMessage()]);
}
