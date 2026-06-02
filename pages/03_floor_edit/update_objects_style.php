<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$ids_raw = trim((string)post('ids'));
$ids = array_values(array_filter(array_map('intval', explode(',', $ids_raw)), function($v){ return $v > 0; }));
$bg_color = trim((string)post('bg_color'));
$border_color = trim((string)post('border_color'));
$font_size_raw = trim((string)post('font_size'));
$text_align = trim((string)post('text_align'));
$text_rotate_raw = trim((string)post('text_rotate'));
$font_weight = trim((string)post('font_weight'));
$text_padding_raw = trim((string)post('text_padding'));

if (count($ids) <= 0) json_out(['ok'=>false,'message'=>'請先選取卡片']);

$set = [];
$params = [];
$data = ['ids'=>$ids];

if ($bg_color !== '') { $set[] = 'bg_color = ?'; $params[] = $bg_color; $data['bg_color'] = $bg_color; }
if ($border_color !== '') { $set[] = 'border_color = ?'; $params[] = $border_color; $data['border_color'] = $border_color; }
if ($font_size_raw !== '') {
    $font_size = (int)$font_size_raw;
    if (!in_array($font_size, [10,11,12,13,14,16,18], true)) json_out(['ok'=>false,'message'=>'字級不正確']);
    $set[] = 'font_size = ?'; $params[] = $font_size; $data['font_size'] = $font_size;
}
if ($text_align !== '') {
    if (!in_array($text_align, ['left','center','right'], true)) json_out(['ok'=>false,'message'=>'對齊不正確']);
    $set[] = 'text_align = ?'; $params[] = $text_align; $data['text_align'] = $text_align;
}
if ($text_rotate_raw !== '') {
    $text_rotate = (int)$text_rotate_raw;
    if (!in_array($text_rotate, [0,90,180,270], true)) json_out(['ok'=>false,'message'=>'Text方向不正確']);
    $set[] = 'text_rotate = ?'; $params[] = $text_rotate; $data['text_rotate'] = $text_rotate;
}
if ($font_weight !== '') {
    if (!in_array($font_weight, ['normal','bold'], true)) json_out(['ok'=>false,'message'=>'粗細不正確']);
    $set[] = 'font_weight = ?'; $params[] = $font_weight; $data['font_weight'] = $font_weight;
}
if ($text_padding_raw !== '') {
    $text_padding = (int)$text_padding_raw;
    if (!in_array($text_padding, [0,1,2,3,4,6,8], true)) json_out(['ok'=>false,'message'=>'Text內距不正確']);
    $set[] = 'text_padding = ?'; $params[] = $text_padding; $data['text_padding'] = $text_padding;
}

if (count($set) === 0) json_out(['ok'=>false,'message'=>'請至少選擇一個要修改的項目']);
$set[] = 'updated_at = datetime("now")';
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$params = array_merge($params, $ids);
$sql = 'UPDATE floor_objects SET ' . implode(', ', $set) . ' WHERE id IN (' . $placeholders . ')';
$stmt = db()->prepare($sql);
$stmt->execute($params);
json_out(['ok'=>true,'message'=>'已套用 ' . count($ids) . ' 張卡片','data'=>$data]);
