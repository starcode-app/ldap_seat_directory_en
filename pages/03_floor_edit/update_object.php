<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$id = (int)post('id');
$text = post('text');
$ldap_dn = post('ldap_dn');
$bg_color = post('bg_color', '#ffffff');
$border_color = trim((string)post('border_color', '#cbd5e1'));
if ($border_color === '') $border_color = 'none';
$font_size = (int)post('font_size', 16);
$text_align = post('text_align', 'center');
$text_rotate = (int)post('text_rotate', 0);
$font_weight = post('font_weight', 'normal');
$text_padding = (int)post('text_padding', 4);
if ($id <= 0) json_out(['ok'=>false,'message'=>'缺少物件 ID']);
if (!in_array($font_size, [10,11,12,13,14,16,18], true)) $font_size = 16;
if (!in_array($text_align, ['left','center','right'], true)) $text_align = 'center';
if (!in_array($text_rotate, [0,90,180,270], true)) $text_rotate = 0;
if (!in_array($font_weight, ['normal','bold'], true)) $font_weight = 'normal';
if (!in_array($text_padding, [0,1,2,3,4,6,8], true)) $text_padding = 4;
$stmt = db()->prepare('UPDATE floor_objects SET text=?, ldap_dn=?, bg_color=?, border_color=?, font_size=?, text_align=?, text_rotate=?, font_weight=?, text_padding=?, updated_at=datetime("now") WHERE id=?');
$stmt->execute([$text, $ldap_dn, $bg_color, $border_color, $font_size, $text_align, $text_rotate, $font_weight, $text_padding, $id]);
$stmt = db()->prepare('SELECT fo.*, lc.cn, lc.telephone_number, lc.is_hidden, pcl.line_codes FROM floor_objects fo LEFT JOIN ldap_contacts lc ON lc.ldap_dn = fo.ldap_dn LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE fo.id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
json_out(['ok'=>true,'message'=>'Saved','data'=>[
    'id'=>(int)$row['id'],
    'object_type'=>$row['object_type'],
    'text'=>$row['text'],
    'bg_color'=>$row['bg_color'],
    'border_color'=>$row['border_color'],
    'font_size'=>(int)$row['font_size'],
    'text_align'=>$row['text_align'] ?? 'center',
    'text_rotate'=>(int)($row['text_rotate'] ?? 0),
    'font_weight'=>$row['font_weight'] ?? 'normal',
    'text_padding'=>(int)($row['text_padding'] ?? 4),
    'cn'=>$row['cn'],
    'telephone_number'=>$row['telephone_number'],
        'line_code'=>$row['line_codes'] ?? ''
]]);
