<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$id = (int)post('id');
if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少物件 ID']);
$stmt = db()->prepare('DELETE FROM floor_objects WHERE id = ?');
$stmt->execute([$id]);
json_out(['ok'=>true,'message'=>'Deleted','data'=>['id'=>$id]]);
