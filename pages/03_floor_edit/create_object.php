<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
require_once __DIR__ . '/object_icons.php';
$floor_id = (int)post('floor_id', 1);
$type = post('object_type','seat');
$allowed = array_merge(['seat','note','desk','equipment'], floor_equipment_types());
if (!in_array($type, $allowed, true)) {
    json_out(['ok'=>false,'message'=>'物件Type不正確']);
}
$width = 120;
$height = 60;
$text_map = [
    'seat' => '',
    'note' => '空白卡',
    'desk' => '桌子',
    'equipment' => '設備'
];
$bg_map = [
    'seat' => '#ffffff',
    'note' => '#fef3c7',
    'desk' => '#e0f2fe',
    'equipment' => '#f1f5f9'
];
$border_color = '#cbd5e1';
$font_size = 16;
$equip_config = floor_equipment_config($type);
if ($equip_config) {
    $width = (int)($equip_config['width'] ?? 120);
    $height = (int)($equip_config['height'] ?? 60);
    $text = (string)($equip_config['text'] ?? '');
    $bg_color = (string)($equip_config['bg_color'] ?? '#ffffff');
    $border_color = (string)($equip_config['border_color'] ?? '#111827');
    $font_size = (int)($equip_config['font_size'] ?? 12);
} else {
    $text = $text_map[$type];
    $bg_color = $bg_map[$type];
}
$stmt = db()->prepare('INSERT INTO floor_objects(floor_id, object_type, x, y, width, height, text, bg_color, border_color, font_size, text_align, text_rotate, font_weight, text_padding) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$stmt->execute([$floor_id, $type, 15, 15, $width, $height, $text, $bg_color, $border_color, $font_size, 'center', 0, 'normal', 2]);
$id = (int)db()->lastInsertId();
$tmp_row = ['object_type'=>$type, 'text'=>$text];
$label = $type === 'seat' ? '<div class="font-bold">Unbound</div>' : floor_object_label_html($tmp_row);
$extra_class = $equip_config ? ' floor_equipment_icon_card floor_equipment_' . htmlspecialchars($type) : '';
$html = '<div id="floor_object_' . $id . '" class="floor_item edit_item ' . htmlspecialchars($type) . $extra_class . '" data-id="' . $id . '" data-type="' . htmlspecialchars($type) . '" data-raw-x="15" data-raw-y="15" data-x="15" data-y="15" style="left:15px;top:15px;width:' . $width . 'px;height:' . $height . 'px;background:' . htmlspecialchars($bg_color) . ';border-color:' . htmlspecialchars($border_color) . ';font-size:' . $font_size . 'px;"><div class="item_label" style="text-align:center;font-weight:normal;padding:2px;--text-rotate:0deg;">' . $label . '</div><span class="resize_handle_hint"></span></div>';
json_out(['ok'=>true,'message'=>'Added物件','data'=>['id'=>$id,'html'=>$html]]);
