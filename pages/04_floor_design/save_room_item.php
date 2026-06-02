<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
$id = (int)post('id');
if (!$id) json_out(['ok'=>false,'message'=>'缺少 ID']);
$x=(int)post('x'); $y=(int)post('y'); $w=max(15,(int)post('width')); $h=max(15,(int)post('height'));
$rotate=(int)post('rotate'); if(!in_array($rotate,[0,90,180,270],true)) $rotate=0;
$text=post('text');
$stmt=db()->prepare('UPDATE room_items SET x=?, y=?, width=?, height=?, rotate=?, text=?, updated_at=datetime("now") WHERE id=?');
$stmt->execute([$x,$y,$w,$h,$rotate,$text,$id]);
json_out(['ok'=>true,'message'=>'Saved']);
