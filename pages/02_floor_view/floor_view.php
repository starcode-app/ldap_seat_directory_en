<?php require_once __DIR__ . '/../../config.php'; init_schema();
require_once __DIR__ . '/../04_floor_design/svg_icons.php';
require_once __DIR__ . '/../03_floor_edit/object_icons.php';
$is_admin = is_admin();
$floors = db()->query('SELECT * FROM floors ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
$floor_id = isset($_GET['floor_id']) ? (int)$_GET['floor_id'] : (int)($floors[0]['id'] ?? 1);
$stmt = db()->prepare('SELECT * FROM floors WHERE id = ?');
$stmt->execute([$floor_id]);
$floor = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$floor) { echo '<div class="bg-white rounded-2xl p-4">Floor not found</div>'; exit; }
$grid_size = (int)($floor['grid_size'] ?: 15);
$canvas_width = (int)$floor['canvas_width'];
$canvas_height = (int)$floor['canvas_height'];
$stmt = db()->prepare('SELECT * FROM floor_cells WHERE floor_id = ? AND cell_style <> "blue"');
$stmt->execute([$floor_id]);
$cells = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = db()->prepare('SELECT * FROM floor_layers WHERE floor_id = ? ORDER BY sort_order, id');
$stmt->execute([$floor_id]);
$layers = $stmt->fetchAll(PDO::FETCH_ASSOC);
$room_items_map = [];
$room_layer_ids = [];
foreach ($layers as $layer_row) { if (($layer_row['layer_type'] ?? '') === 'room') $room_layer_ids[] = (int)$layer_row['id']; }
if ($room_layer_ids) {
    $placeholders = implode(',', array_fill(0, count($room_layer_ids), '?'));
    $stmt_room_items = db()->prepare('SELECT * FROM room_items WHERE room_layer_id IN (' . $placeholders . ') ORDER BY sort_order, id');
    $stmt_room_items->execute($room_layer_ids);
    foreach ($stmt_room_items->fetchAll(PDO::FETCH_ASSOC) as $room_item_row) { $room_items_map[(int)$room_item_row['room_layer_id']][] = $room_item_row; }
}
$stmt = db()->prepare('SELECT fo.*, lc.cn, lc.telephone_number, lc.department, lc.is_hidden, pcl.line_codes FROM floor_objects fo LEFT JOIN ldap_contacts lc ON lc.ldap_dn = fo.ldap_dn LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE fo.floor_id = ? ORDER BY fo.sort_order, fo.id');
$stmt->execute([$floor_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function room_preview_html_layer($layer, $room_items_map) {
    if (($layer['layer_type'] ?? '') !== 'room') return '';
    $items = $room_items_map[(int)$layer['id']] ?? [];
    return room_preview_html($layer, $items);
}

function item_border_style_view($border_color) {
    $border_color = trim((string)$border_color);
    if ($border_color === '' || strtolower($border_color) === 'none') return 'border:0;';
    return 'border-color:' . htmlspecialchars($border_color) . ';';
}
?>
<div class="grid lg:grid-cols-[190px_1fr] gap-3 h-full">
    <aside class="bg-white rounded-2xl p-3 shadow-sm space-y-3 self-start">
        <div class="text-lg font-bold text-slate-800">Floor Plan</div>

        <div class="space-y-1">
            <div class="text-xs font-semibold text-slate-500">Floor</div>
            <div class="space-y-2">
                <?php foreach ($floors as $f): ?>
                <button type="button" class="view_floor_btn w-full text-left px-3 py-2 rounded-xl border text-sm <?= $f['id']==$floor_id?'bg-sky-600 text-white border-sky-600 shadow-sm':'bg-white text-slate-700 border-slate-200 hover:bg-sky-50' ?>" data-id="<?= $f['id'] ?>">
                    <?= htmlspecialchars($f['floor_name']) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>

    <section class="bg-white rounded-2xl p-3 shadow-sm overflow-hidden min-w-0 flex flex-col min-h-0">
        <div class="mb-2 flex items-center justify-end gap-2 text-sm">
            <span class="text-xs text-slate-500">Zoom</span>
            <span id="view_zoom_current" class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">0.75x</span>
            <select id="view_zoom_select" class="border rounded-xl px-2 py-1 text-sm bg-white">
                <option value="0.3">0.3x</option>
                <option value="0.5">0.5x</option>
                <option value="0.7">0.7x</option>
                <option value="0.75" selected>0.75x</option>
                <option value="1">1x</option>
            </select>
        </div>
        <div class="floor_canvas_outer border flex-1 min-h-0">
            <div id="view_zoom_wrap" class="zoom_canvas_wrap" style="width:<?= (int)round($canvas_width * 0.75) ?>px;height:<?= (int)round($canvas_height * 0.75) ?>px;">
                <div id="view_canvas" data-canvas-width="<?= $canvas_width ?>" data-canvas-height="<?= $canvas_height ?>" class="floor_canvas zoom_canvas rounded-xl" style="width:<?= $canvas_width ?>px;height:<?= $canvas_height ?>px;background-size:<?= $grid_size ?>px <?= $grid_size ?>px;transform:scale(0.75);">
                    <div id="view_konva_stage" class="konva_floor_stage"></div>
                    <?php foreach ($cells as $c): ?>
                    <div class="floor_cell cell_<?= htmlspecialchars($c['cell_style']) ?>" style="left:<?= (int)$c['grid_x'] * $grid_size ?>px;top:<?= (int)$c['grid_y'] * $grid_size ?>px;width:<?= $grid_size ?>px;height:<?= $grid_size ?>px;"></div>
                    <?php endforeach; ?>
                    <?php foreach ($layers as $it): ?>
                    <div class="floor_layer locked_layer layer_<?= htmlspecialchars($it['layer_type']) ?>" style="left:<?= (int)$it['x'] ?>px;top:<?= (int)$it['y'] ?>px;width:<?= (int)$it['width'] ?>px;height:<?= (int)$it['height'] ?>px;background:<?= htmlspecialchars($it['bg_color']) ?>;transform:rotate(<?= (int)($it['layer_rotate'] ?? 0) ?>deg);"><?= room_preview_html_layer($it, $room_items_map) ?><div class="layer_label" style="transform:rotate(<?= (int)($it['text_rotate'] ?? 0) ?>deg);"><?= htmlspecialchars($it['text'] ?: '') ?></div></div>
                    <?php endforeach; ?>
                    <?php foreach ($items as $it):
                        if ($it['object_type'] === 'seat') {
                            $is_hidden_contact = (int)($it['is_hidden'] ?? 0) === 1;
                            $name = $is_hidden_contact ? 'Hidden' : htmlspecialchars($it['cn'] ?: 'Unbound');
                            $phone_text = (!$is_hidden_contact && !empty($it['telephone_number'])) ? format_extension_with_line($it['telephone_number'], $is_admin ? ($it['line_codes'] ?? '') : '') : '';
                            $phone = $phone_text !== '' ? '<div class="seat_phone">' . htmlspecialchars($phone_text) . '</div>' : '';
                            $note = trim((string)($it['text'] ?? '')) !== '' ? '<div class="seat_note">' . htmlspecialchars($it['text']) . '</div>' : '';
                            $label = '<div class="seat_name">' . $name . '</div>' . $phone . $note;
                        } else {
                            $label = floor_object_label_html($it);
                        }
                    ?>
                    <div class="floor_item <?= htmlspecialchars($it['object_type']) ?> seat_card_view <?= floor_equipment_config($it['object_type']) ? 'floor_equipment_icon_card floor_equipment_' . htmlspecialchars($it['object_type']) : '' ?>" data-id="<?= $it['id'] ?>" style="left:<?= (int)$it['x'] ?>px;top:<?= (int)$it['y'] ?>px;width:<?= (int)$it['width'] ?>px;height:<?= (int)$it['height'] ?>px;background:<?= htmlspecialchars($it['bg_color']) ?>;<?= item_border_style_view($it['border_color']) ?>font-size:<?= (int)$it['font_size'] ?>px;">
                        <div class="item_label" style="<?= card_item_style($it) ?>"><?= $label ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
</div>
<script>

function render_konva_floor(stage_id, canvas_id) {
    if (typeof Konva === 'undefined') return;
    let canvas = $('#' + canvas_id);
    let box = $('#' + stage_id);
    if (!canvas.length || !box.length) return;
    let w = Number(canvas.data('canvas-width')) || canvas.width();
    let h = Number(canvas.data('canvas-height')) || canvas.height();
    let grid = 15;
    box.css({width: w + 'px', height: h + 'px'}).empty();
    let stage = new Konva.Stage({ container: stage_id, width: w, height: h });
    let bg = new Konva.Layer({ listening: false });
    bg.add(new Konva.Rect({ x:0, y:0, width:w, height:h, fill:'#eff6ff' }));
    for (let x=0; x<=w; x+=grid) bg.add(new Konva.Line({ points:[x,0,x,h], stroke:'rgba(147,197,253,.35)', strokeWidth:1 }));
    for (let y=0; y<=h; y+=grid) bg.add(new Konva.Line({ points:[0,y,w,y], stroke:'rgba(147,197,253,.35)', strokeWidth:1 }));
    stage.add(bg);
}
render_konva_floor('view_konva_stage', 'view_canvas');

var view_zoom_level = 0.75;
function set_view_zoom(v) {
    let z = Number(v) || 1;
    view_zoom_level = z;
    let canvas = $('#view_canvas');
    let w = Number(canvas.data('canvas-width')) || canvas.width();
    let h = Number(canvas.data('canvas-height')) || canvas.height();
    canvas.css('transform', 'scale(' + z + ')');
    $('#view_zoom_wrap').css({ width: Math.round(w * z) + 'px', height: Math.round(h * z) + 'px' });
    let fixed = ['0.3','0.5','0.7','0.75','1'];
    let val = String(Math.round(z * 100) / 100);
    $('#view_zoom_select').val(fixed.includes(val) ? val : '');
    $('#view_zoom_current').text((Math.round(z * 100) / 100).toFixed(2).replace(/\.00$/, '') + 'x');
}
$('#view_zoom_select').on('change', function(){ set_view_zoom($(this).val()); });
$('#view_canvas').on('wheel', function(e){
    if (!e.altKey) return;
    e.preventDefault();
    let delta = e.originalEvent.deltaY > 0 ? -0.05 : 0.05;
    set_view_zoom(Math.max(0.3, Math.min(1, Math.round((view_zoom_level + delta) * 100) / 100)));
});
$('.view_floor_btn').on('click', function(){
    $('#page_floor_view').load('pages/02_floor_view/floor_view.php?floor_id=' + $(this).data('id')).hide().fadeIn(500);
});
</script>
