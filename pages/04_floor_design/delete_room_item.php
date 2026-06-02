<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
$id=(int)post('id');
if(!$id) json_out(['ok'=>false,'message'=>'缺少 ID']);

$stmt=db()->prepare('DELETE FROM room_items WHERE id=?');
$stmt->execute([$id]);

json_out(['ok'=>true,'message'=>'Deleted']);
