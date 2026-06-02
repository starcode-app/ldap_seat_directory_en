<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$stmt = db()->prepare('INSERT INTO floors(floor_name, canvas_width, canvas_height, bg_color, grid_size) VALUES(?,1200,900,"#eff6ff",15)');
$stmt->execute([post('floor_name','新Floor')]);
json_out(['ok'=>true,'message'=>'已Add Floor']);
