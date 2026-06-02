<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();

$id = (int)post('id');
$x = (int)post('x');
$y = (int)post('y');
$w = max(15, (int)post('width', 120));
$h = max(15, (int)post('height', 60));
$layer_rotate = (int)post('layer_rotate', 0);
$text_rotate = (int)post('text_rotate', 0);
$text = post('text', null);
$approx_width = post('approx_width', null);
$approx_depth = post('approx_depth', null);
$layer_note = post('layer_note', null);

if (!in_array($layer_rotate, [0,90,180,270], true)) $layer_rotate = 0;
if (!in_array($text_rotate, [0,90,180,270], true)) $text_rotate = 0;
if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少區塊 ID']);

$stmt_type = db()->prepare('SELECT layer_type FROM floor_layers WHERE id = ?');
$stmt_type->execute([$id]);
$layer_type = (string)$stmt_type->fetchColumn();
if ($layer_type === 'room') {
    $w = max(90, $w);
    $h = max(90, $h);
}

$sets = ['x=?', 'y=?', 'width=?', 'height=?', 'layer_rotate=?', 'text_rotate=?', 'updated_at=datetime("now")'];
$params = [$x, $y, $w, $h, $layer_rotate, $text_rotate];

if ($text !== null) {
    $sets[] = 'text=?';
    $params[] = trim((string)$text);
}
if ($approx_width !== null) {
    $sets[] = 'approx_width=?';
    $params[] = trim((string)$approx_width);
}
if ($approx_depth !== null) {
    $sets[] = 'approx_depth=?';
    $params[] = trim((string)$approx_depth);
}
if ($layer_note !== null) {
    $sets[] = 'layer_note=?';
    $params[] = trim((string)$layer_note);
}

$params[] = $id;
$sql = 'UPDATE floor_layers SET ' . implode(', ', $sets) . ' WHERE id=?';
$stmt = db()->prepare($sql);
$stmt->execute($params);

json_out(['ok'=>true,'message'=>'Saved']);
