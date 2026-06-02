<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/svg_icons.php';
require_admin();
init_schema();
$room_layer_id = (int)($_POST['room_layer_id'] ?? $_GET['room_layer_id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM floor_layers WHERE id = ? AND layer_type = "room"');
$stmt->execute([$room_layer_id]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$room) json_out(['ok' => false, 'message' => 'Room not found']);
$stmt = db()->prepare('SELECT * FROM room_items WHERE room_layer_id = ? ORDER BY sort_order, id');
$stmt->execute([$room_layer_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
json_out(['ok' => true, 'data' => ['html' => room_preview_html($room, $items)]]);
