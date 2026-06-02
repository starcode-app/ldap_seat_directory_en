<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$id = (int)post('id');
if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少區塊 ID']);
$stmt = db()->prepare('DELETE FROM floor_layers WHERE id=?');
$stmt->execute([$id]);
json_out(['ok'=>true,'message'=>'Deleted']);
