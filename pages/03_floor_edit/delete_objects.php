<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$ids = $_POST['ids'] ?? [];
if (!is_array($ids)) {
    $ids = explode(',', (string)$ids);
}
$clean_ids = [];
foreach ($ids as $id) {
    $id = (int)$id;
    if ($id > 0) {
        $clean_ids[] = $id;
    }
}
$clean_ids = array_values(array_unique($clean_ids));
if (count($clean_ids) === 0) {
    json_out(['ok'=>false,'message'=>'缺少物件 ID']);
}
$placeholders = implode(',', array_fill(0, count($clean_ids), '?'));
$stmt = db()->prepare('DELETE FROM floor_objects WHERE id IN (' . $placeholders . ')');
$stmt->execute($clean_ids);
json_out(['ok'=>true,'message'=>'Deleted','data'=>['ids'=>$clean_ids]]);
