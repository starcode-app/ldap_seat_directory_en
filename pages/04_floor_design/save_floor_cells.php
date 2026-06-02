<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$floor_id = (int)post('floor_id');
$cells_json = $_POST['cells'] ?? '[]';
$cells = json_decode($cells_json, true);
if ($floor_id <= 0) json_out(['ok'=>false,'message'=>'缺少Floor ID']);
if (!is_array($cells)) json_out(['ok'=>false,'message'=>'格線資料格式錯誤']);
$allowed = ['blue','gray','green','wall'];
$pdo = db();
$pdo->beginTransaction();
try {
    $upsert = $pdo->prepare('INSERT INTO floor_cells(floor_id, grid_x, grid_y, cell_style, updated_at) VALUES(?,?,?,?,datetime("now")) ON CONFLICT(floor_id, grid_x, grid_y) DO UPDATE SET cell_style=excluded.cell_style, updated_at=datetime("now")');
    $delete = $pdo->prepare('DELETE FROM floor_cells WHERE floor_id=? AND grid_x=? AND grid_y=?');
    $count = 0;
    foreach ($cells as $c) {
        $grid_x = (int)($c['grid_x'] ?? -1);
        $grid_y = (int)($c['grid_y'] ?? -1);
        $style = (string)($c['cell_style'] ?? 'blue');
        if ($grid_x < 0 || $grid_y < 0) continue;
        if (!in_array($style, $allowed, true)) $style = 'blue';
        if ($style === 'blue') {
            $delete->execute([$floor_id, $grid_x, $grid_y]);
        } else {
            $upsert->execute([$floor_id, $grid_x, $grid_y, $style]);
        }
        $count++;
    }
    $pdo->commit();
    json_out(['ok'=>true,'message'=>'格線Saved，共 ' . $count . ' 格']);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_out(['ok'=>false,'message'=>'格線Save失敗：' . $e->getMessage()]);
}
