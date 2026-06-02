<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$floor_id = (int)post('floor_id');
$grid_size = 15;
$canvas_width = (int)post('canvas_width', 1200);
$canvas_height = (int)post('canvas_height', 900);
$floor_name = post('floor_name');
if ($floor_id <= 0) json_out(['ok'=>false,'message'=>'缺少Floor ID']);
if ($canvas_width <= 0 || $canvas_height <= 0) json_out(['ok'=>false,'message'=>'畫布尺寸不正確']);
if ($canvas_width > 4800 || $canvas_height > 4800) json_out(['ok'=>false,'message'=>'畫布最大只能 4800 × 4800']);
$canvas_width = max($grid_size, round($canvas_width / $grid_size) * $grid_size);
$canvas_height = max($grid_size, round($canvas_height / $grid_size) * $grid_size);
if ($floor_name === '') $floor_name = 'UnnamedFloor';
$stmt = db()->prepare('UPDATE floors SET floor_name=?, canvas_width=?, canvas_height=?, grid_size=? WHERE id=?');
$stmt->execute([$floor_name, $canvas_width, $canvas_height, $grid_size, $floor_id]);
json_out(['ok'=>true,'message'=>'Floor設定Saved']);
