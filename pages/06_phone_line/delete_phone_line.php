<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();
if (!is_admin()) json_out(['ok'=>false,'message'=>'無權限']);
try {
    $id = (int)post('id');
    if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少線位 ID']);
    $stmt = db()->prepare('DELETE FROM phone_card_lines WHERE id = ?');
    $stmt->execute([$id]);
    json_out(['ok'=>true,'message'=>'線位資料Deleted']);
} catch (Throwable $e) {
    json_out(['ok'=>false,'message'=>'系統錯誤：'.$e->getMessage()]);
}
