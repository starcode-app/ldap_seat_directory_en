<?php require_once __DIR__ . '/../../config.php'; require_once __DIR__ . '/svg_icons.php'; require_admin(); init_schema();


$room_layer_id = (int)post('room_layer_id');
$item_type = post('item_type');
$allowed = ['wall','door','door_left','window','window_single','window_double','pillar','stairs','elevator','toilet','fire','camera','label'];
if (!$room_layer_id || !in_array($item_type, $allowed, true)) json_out(['ok'=>false,'message'=>'參數錯誤']);
$item_type = room_component_type($item_type);
$stmt = db()->prepare('SELECT id FROM floor_layers WHERE id = ? AND layer_type = "room"');
$stmt->execute([$room_layer_id]);
if (!$stmt->fetch()) json_out(['ok'=>false,'message'=>'Room not found']);
$component = room_component_config($item_type);
$text = $component['text'] ?? 'Text';
$w = (int)($component['width'] ?? 90);
$h = (int)($component['height'] ?? 30);
$bg = $component['bg_color'] ?? '#ffffff';
$border = $component['border_color'] ?? '#64748b';
$sort_order = (int)($component['z_index'] ?? 40);
$stmt = db()->prepare('INSERT INTO room_items(room_layer_id,item_type,x,y,width,height,text,bg_color,border_color,sort_order,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,datetime("now"))');
$stmt->execute([$room_layer_id,$item_type,15,15,$w,$h,$text,$bg,$border,$sort_order]);
$id = (int)db()->lastInsertId();
$z_index = room_item_z_index($item_type);
$type = htmlspecialchars($item_type);
$html = '<div id="room_item_'.$id.'" class="room_item plan_item plan_'.$type.'" data-id="'.$id.'" data-type="'.$type.'" data-raw-x="15" data-raw-y="15" data-rotate="0" style="left:15px;top:15px;width:'.$w.'px;height:'.$h.'px;background:'.$bg.';border-color:'.$border.';z-index:'.$z_index.';"><div class="room_item_symbol">'.room_item_svg_icon($item_type).'</div><div class="room_item_text">'.htmlspecialchars($text).'</div><button type="button" class="delete_room_item_btn" data-id="'.$id.'">×</button><span class="resize_handle_hint"></span></div>';
json_out(['ok'=>true,'message'=>'Added','data'=>['id'=>$id,'html'=>$html]]);
