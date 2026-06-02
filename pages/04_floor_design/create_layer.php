<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/svg_icons.php';
require_admin(); init_schema();
$floor_id = (int)post('floor_id', 1);
$type = post('layer_type','gray');
$allowed = ['wall','gray','green','unused','room'];
if (!in_array($type, $allowed, true)) json_out(['ok'=>false,'message'=>'區塊Type不正確']);
$map = [
    'wall' => ['Wall', '#111827', 240, 45],
    'gray' => ['Gray Area', '#e5e7eb', 180, 90],
    'green' => ['Green Area', '#dcfce7', 180, 90],
    'unused' => ['Unused', '#f1f5f9', 180, 90],
    'room' => ['Room', '#eff6ff', 240, 180]
];
[$text, $bg, $w, $h] = $map[$type];
$custom_text = post('text', '');
if ($type === 'room' && $custom_text !== '') { $text = $custom_text; }
if ($type === 'room') {
    $post_w = (int)post('width', $w);
    $post_h = (int)post('height', $h);
    $grid = 15;
    $w = max(90, (int)(round($post_w / $grid) * $grid));
    $h = max(90, (int)(round($post_h / $grid) * $grid));
}
$stmt = db()->prepare('INSERT INTO floor_layers(floor_id, layer_type, x, y, width, height, text, bg_color, layer_rotate, text_rotate) VALUES(?,?,?,?,?,?,?,?,0,0)');
$stmt->execute([$floor_id, $type, 15, 15, $w, $h, $text, $bg]);
$id = (int)db()->lastInsertId();
$preview_html = '<div class="room_preview"></div>';
if ($type === 'room') {
    ensure_room_default_walls($id);
    $stmt_preview = db()->prepare('SELECT * FROM room_items WHERE room_layer_id = ? ORDER BY sort_order, id');
    $stmt_preview->execute([$id]);
    $preview_html = room_preview_html(['layer_type' => 'room'], $stmt_preview->fetchAll(PDO::FETCH_ASSOC));
}
$html = '<div id="floor_layer_' . $id . '" class="floor_layer design_layer layer_' . htmlspecialchars($type) . '" data-id="' . $id . '" data-type="' . htmlspecialchars($type) . '" data-raw-x="15" data-raw-y="15" data-layer-rotate="0" data-text-rotate="0" data-approx-width="" data-approx-depth="" data-layer-note="" style="left:15px;top:15px;width:' . $w . 'px;height:' . $h . 'px;background:' . htmlspecialchars($bg) . ';transform:rotate(0deg);">' . $preview_html . '<div class="layer_label" style="transform:rotate(0deg);">' . htmlspecialchars($text) . '</div><button type="button" class="delete_layer_btn" data-id="' . $id . '" title="Delete區塊">Del</button><span class="resize_handle_hint"></span></div>';
json_out(['ok'=>true,'message'=>'Added設計區塊','data'=>['id'=>$id,'html'=>$html]]);
