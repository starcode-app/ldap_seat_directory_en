<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$id = (int)post('id');
if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少物件 ID']);
$stmt = db()->prepare('SELECT f.grid_size FROM floor_objects fo LEFT JOIN floors f ON f.id = fo.floor_id WHERE fo.id = ?');
$stmt->execute([$id]);
$grid = (int)$stmt->fetchColumn();
if ($grid <= 0) $grid = 15;
$x = round(((int)post('x')) / $grid) * $grid;
$y = round(((int)post('y')) / $grid) * $grid;
$width = max($grid, round(((int)post('width')) / $grid) * $grid);
$height = max($grid, round(((int)post('height')) / $grid) * $grid);
$stmt = db()->prepare('UPDATE floor_objects SET x=?, y=?, width=?, height=?, updated_at=datetime("now") WHERE id=?');
$stmt->execute([$x,$y,$width,$height,$id]);
json_out(['ok'=>true,'message'=>'SavedLocation']);
