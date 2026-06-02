<?php require_once __DIR__ . '/../../config.php'; require_once __DIR__ . '/svg_icons.php'; require_admin(); init_schema();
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
$cols = max(1, (int)ceil($canvas_width / $grid_size));
$rows = max(1, (int)ceil($canvas_height / $grid_size));
$stmt = db()->prepare('SELECT grid_x, grid_y, cell_style FROM floor_cells WHERE floor_id = ?');
$stmt->execute([$floor_id]);
$cell_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$cell_map = [];
foreach ($cell_rows as $c) { $cell_map[$c['grid_x'] . '_' . $c['grid_y']] = $c['cell_style']; }
$stmt = db()->prepare('SELECT * FROM floor_layers WHERE floor_id = ? ORDER BY sort_order, id');
$stmt->execute([$floor_id]);
$layers = $stmt->fetchAll(PDO::FETCH_ASSOC);
$room_items_map = [];
$room_layer_ids = [];
foreach ($layers as $layer_row) {
    if (($layer_row['layer_type'] ?? '') === 'room') {
        $room_layer_ids[] = (int)$layer_row['id'];
    }
}
if ($room_layer_ids) {
    $placeholders = implode(',', array_fill(0, count($room_layer_ids), '?'));
    $stmt_room_items = db()->prepare('SELECT * FROM room_items WHERE room_layer_id IN (' . $placeholders . ') ORDER BY sort_order, id');
    $stmt_room_items->execute($room_layer_ids);
    foreach ($stmt_room_items->fetchAll(PDO::FETCH_ASSOC) as $room_item_row) {
        $room_items_map[(int)$room_item_row['room_layer_id']][] = $room_item_row;
    }
}
$stmt = db()->prepare('SELECT fo.*, lc.cn, lc.telephone_number, lc.is_hidden, pcl.line_codes FROM floor_objects fo LEFT JOIN ldap_contacts lc ON lc.ldap_dn = fo.ldap_dn LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE fo.floor_id = ? ORDER BY fo.sort_order, fo.id');
$stmt->execute([$floor_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function design_layer_html($it, $room_items_map = []) {
    $layer_rotate = (int)($it['layer_rotate'] ?? 0);
    if (!in_array($layer_rotate, [0,90,180,270], true)) $layer_rotate = 0;
    $text_rotate = (int)($it['text_rotate'] ?? 0);
    if (!in_array($text_rotate, [0,90,180,270], true)) $text_rotate = 0;
    $preview_html = room_preview_html($it, $room_items_map[(int)$it['id']] ?? []);
    return '<div id="floor_layer_' . (int)$it['id'] . '" class="floor_layer design_layer layer_' . htmlspecialchars($it['layer_type']) . '" data-id="' . (int)$it['id'] . '" data-type="' . htmlspecialchars($it['layer_type']) . '" data-raw-x="' . (int)$it['x'] . '" data-raw-y="' . (int)$it['y'] . '" data-layer-rotate="' . $layer_rotate . '" data-text-rotate="' . $text_rotate . '" data-approx-width="' . htmlspecialchars($it['approx_width'] ?? '') . '" data-approx-depth="' . htmlspecialchars($it['approx_depth'] ?? '') . '" data-layer-note="' . htmlspecialchars($it['layer_note'] ?? '') . '" style="left:' . (int)$it['x'] . 'px;top:' . (int)$it['y'] . 'px;width:' . (int)$it['width'] . 'px;height:' . (int)$it['height'] . 'px;background:' . htmlspecialchars($it['bg_color']) . ';transform:rotate(' . $layer_rotate . 'deg);">' . $preview_html . '<div class="layer_label" style="transform:rotate(' . $text_rotate . 'deg);">' . htmlspecialchars($it['text'] ?: '') . '</div><button type="button" class="delete_layer_btn" data-id="' . (int)$it['id'] . '" title="Delete區塊">Del</button><span class="resize_handle_hint"></span></div>';
}
function item_border_style_design($border_color) {
    $border_color = trim((string)$border_color);
    if ($border_color === '' || strtolower($border_color) === 'none') return 'border:0;';
    return 'border-color:' . htmlspecialchars($border_color) . ';';
}
function locked_item_html($it) {
    $type = htmlspecialchars($it['object_type']);
    if ($it['object_type'] === 'seat') {
        $is_hidden_contact = (int)($it['is_hidden'] ?? 0) === 1;
        $name = $is_hidden_contact ? 'Hidden' : htmlspecialchars($it['cn'] ?: 'Unbound');
        $phone_text = (!$is_hidden_contact && !empty($it['telephone_number'])) ? format_extension_with_line($it['telephone_number'], is_admin() ? ($it['line_codes'] ?? '') : '') : '';
                            $phone = $phone_text !== '' ? '<div class="seat_phone">' . htmlspecialchars($phone_text) . '</div>' : '';
        $note = trim((string)($it['text'] ?? '')) !== '' ? '<div class="seat_note">' . htmlspecialchars($it['text']) . '</div>' : '';
        $label = '<div class="seat_name">' . $name . '</div>' . $phone . $note;
    } else {
        $label = htmlspecialchars($it['text'] ?: '');
    }
    return '<div class="floor_item locked_item ' . $type . '" style="left:' . (int)$it['x'] . 'px;top:' . (int)$it['y'] . 'px;width:' . (int)$it['width'] . 'px;height:' . (int)$it['height'] . 'px;background:' . htmlspecialchars($it['bg_color']) . ';' . item_border_style_design($it['border_color']) . 'font-size:' . (int)$it['font_size'] . 'px;"><div class="item_label" style="' . card_item_style($it) . '">' . $label . '</div></div>';
}
?>
<div class="floor_design_layout grid lg:grid-cols-[260px_1fr_300px] gap-3 h-full min-h-0">
    <aside class="bg-white rounded-2xl p-3 shadow-sm space-y-3 overflow-y-auto min-h-0">
        <div class="font-bold">Floor Design</div>
        <select id="design_floor_select" class="w-full border rounded-xl px-3 py-2">
            <?php foreach ($floors as $f): ?>
            <option value="<?= $f['id'] ?>" <?= $f['id']==$floor_id?'selected':'' ?>><?= htmlspecialchars($f['floor_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="flex rounded-xl bg-slate-100 p-1 text-sm">
            <button type="button" class="design_tool_tab flex-1 rounded-lg px-2 py-2 bg-white shadow-sm font-semibold" data-target="floor_surface_tools">Surface</button>
            <button type="button" class="design_tool_tab flex-1 rounded-lg px-2 py-2 text-slate-600" data-target="floor_tools">Floor Design</button>
        </div>

        <div id="floor_surface_tools" class="design_tool_panel space-y-3">
            <button id="design_add_floor_btn" class="w-full px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-600 text-white shadow-sm hover:bg-emerald-700">＋ Add Floor</button>

            <div class="space-y-2 border-t pt-3">
                <label class="block text-sm font-semibold">Floor Name
                    <input id="design_floor_name" class="w-full border rounded-xl px-3 py-2 font-normal" value="<?= htmlspecialchars($floor['floor_name']) ?>">
                </label>
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-sm">
                        <div class="w-8 shrink-0 font-medium text-slate-600">Width</div>
                        <button type="button" class="canvas_step_btn border rounded-lg px-3 py-2 bg-white hover:bg-slate-50" data-target="design_canvas_width" data-step="-15">-</button>
                        <input id="design_canvas_width" type="number" step="15" class="w-full border rounded-xl px-3 py-2" value="<?= $canvas_width ?>">
                        <button type="button" class="canvas_step_btn border rounded-lg px-3 py-2 bg-white hover:bg-slate-50" data-target="design_canvas_width" data-step="15">+</button>
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <div class="w-8 shrink-0 font-medium text-slate-600">Height</div>
                        <button type="button" class="canvas_step_btn border rounded-lg px-3 py-2 bg-white hover:bg-slate-50" data-target="design_canvas_height" data-step="-15">-</button>
                        <input id="design_canvas_height" type="number" step="15" class="w-full border rounded-xl px-3 py-2" value="<?= $canvas_height ?>">
                        <button type="button" class="canvas_step_btn border rounded-lg px-3 py-2 bg-white hover:bg-slate-50" data-target="design_canvas_height" data-step="15">+</button>
                    </div>
                </div>
                <button id="save_floor_settings_btn" class="w-full rounded-xl bg-slate-900 text-white px-3 py-2">Save Canvas Settings</button>
                <div class="text-xs text-slate-500">最大 4800 × 4800，格線固定 15 × 15。</div>
            </div>

            <div class="space-y-2 border-t pt-3">
                <button type="button" id="design_pan_mode_btn" class="w-full rounded-xl border px-3 py-2 bg-sky-600 text-white text-sm">Pan Canvas</button>
                <div class="text-xs text-slate-500">Alt + 滾輪可縮放畫布。</div>
            </div>
        </div>

        <div id="floor_tools" class="design_tool_panel space-y-3 hidden">
            <div class="space-y-2">
                <div class="text-sm font-semibold">Floor Blocks</div>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    <button class="add_layer_btn rounded-xl border px-3 py-2 bg-slate-900 text-white" data-type="wall">Wall</button>
                    <button class="add_layer_btn rounded-xl border px-3 py-2 bg-slate-100" data-type="unused">Unused</button>
                    <button class="add_layer_btn rounded-xl border px-3 py-2 bg-green-50" data-type="green">Green Area</button>
                    <button class="add_layer_btn rounded-xl border px-3 py-2 bg-slate-50" data-type="gray">Gray Area</button>
                    <button class="add_layer_btn rounded-xl border px-3 py-2 bg-indigo-50 text-indigo-700 border-indigo-200" data-type="room">Room</button>
                </div>
            </div>
            <div class="space-y-2 border-t pt-3">
                <div class="text-sm font-semibold">Grid Brush</div>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    <button class="cell_style_btn rounded-xl border px-3 py-2 bg-blue-50" data-style="blue">復原</button>
                    <button class="cell_style_btn rounded-xl border px-3 py-2 bg-slate-50" data-style="gray">超淡灰</button>
                    <button class="cell_style_btn rounded-xl border px-3 py-2 bg-green-50" data-style="green">超淡綠</button>
                    <button class="cell_style_btn rounded-xl border px-3 py-2 bg-slate-900 text-white" data-style="wall">Wall</button>
                </div>
                <button id="save_cells_btn" class="w-full rounded-xl bg-blue-600 text-white px-3 py-2">Save格線</button>
            </div>
        </div>

        <div class="space-y-2 border-t pt-3">
            <div id="design_status" class="floor_status rounded-xl border px-3 py-2 text-sm"></div>
            <div class="text-xs text-slate-500 leading-6">Surface/筆刷 z=5，Room z=10，Room內Right DoorWindow設備在配置中編輯，座位卡 z=100。</div>
        </div>
    </aside>

    <section class="bg-white rounded-2xl p-3 shadow-sm overflow-hidden min-h-0 flex flex-col">
        <div class="mb-2 flex items-center justify-between gap-3">
            <div class="font-bold"><?= htmlspecialchars($floor['floor_name']) ?></div>
            <div class="flex items-center gap-2 text-sm">
                <span class="text-xs text-slate-500"><?= $cols ?> × <?= $rows ?> 格</span>
                <span class="text-xs text-slate-500">Zoom</span>
                <span id="design_zoom_current" class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">0.75x</span>
                <select id="design_zoom_select" class="border rounded-xl px-2 py-1 text-sm bg-white">
                    <option value="0.3">0.3x</option>
                    <option value="0.5">0.5x</option>
                    <option value="0.7">0.7x</option>
                    <option value="0.75" selected>0.75x</option>
                    <option value="1">1x</option>
                </select>
            </div>
        </div>
        <div class="floor_canvas_outer border flex-1 min-h-0">
            <div id="design_zoom_wrap" class="zoom_canvas_wrap" style="width:<?= (int)round($canvas_width * 0.75) ?>px;height:<?= (int)round($canvas_height * 0.75) ?>px;">
                <div id="design_canvas" data-floor-id="<?= $floor_id ?>" data-grid="<?= $grid_size ?>" data-zoom="0.75" data-canvas-width="<?= $canvas_width ?>" data-canvas-height="<?= $canvas_height ?>" class="floor_canvas zoom_canvas" style="width:<?= $canvas_width ?>px;height:<?= $canvas_height ?>px;background-size:<?= $grid_size ?>px <?= $grid_size ?>px;transform:scale(0.75);">
                    <div id="design_konva_stage" class="konva_floor_stage"></div>
                    <?php for ($y=0; $y<$rows; $y++): for ($x=0; $x<$cols; $x++):
                        $style = $cell_map[$x . '_' . $y] ?? 'blue';
                        if ($style === 'blue') continue;
                    ?>
                    <div id="design_cell_<?= $x ?>_<?= $y ?>" class="floor_cell design_cell cell_<?= htmlspecialchars($style) ?>" data-x="<?= $x ?>" data-y="<?= $y ?>" data-style="<?= htmlspecialchars($style) ?>" style="left:<?= $x * $grid_size ?>px;top:<?= $y * $grid_size ?>px;width:<?= $grid_size ?>px;height:<?= $grid_size ?>px;"></div>
                    <?php endfor; endfor; ?>
                    <?php foreach ($layers as $it) { echo design_layer_html($it, $room_items_map); } ?>
                    <?php foreach ($items as $it) { echo locked_item_html($it); } ?>
                </div>
            </div>
        </div>
    </section>
    <aside class="bg-white rounded-2xl p-3 shadow-sm overflow-y-auto min-h-0">
        <div class="font-bold mb-3">右側設定</div>
        <div id="room_create_modal" class="hidden fixed inset-0 z-[9999] bg-slate-900/40 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-5 space-y-4">
                <div class="font-bold text-lg">Add Room</div>
                <label class="block text-sm font-semibold text-slate-600">RoomName
                    <input id="new_room_name" class="mt-1 w-full border rounded-xl px-3 py-2 font-normal" value="Room">
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="block text-sm font-semibold text-slate-600">Width px
                        <input id="new_room_width" type="number" step="15" class="mt-1 w-full border rounded-xl px-3 py-2 font-normal" value="240">
                    </label>
                    <label class="block text-sm font-semibold text-slate-600">Height px
                        <input id="new_room_height" type="number" step="15" class="mt-1 w-full border rounded-xl px-3 py-2 font-normal" value="180">
                    </label>
                </div>
                <div id="room_create_status" class="hidden rounded-xl border px-3 py-2 text-sm"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="cancel_room_create_btn" class="rounded-xl border px-4 py-2">Cancel</button>
                    <button type="button" id="confirm_room_create_btn" class="rounded-xl bg-indigo-600 text-white px-4 py-2">Add</button>
                </div>
            </div>
        </div>
        <div id="design_confirm_modal" class="hidden fixed inset-0 z-[9999] bg-slate-900/40 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5 space-y-4">
                <div id="design_confirm_title" class="font-bold text-lg">Confirm</div>
                <div id="design_confirm_text" class="text-sm text-slate-600"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" id="design_confirm_cancel" class="rounded-xl border px-4 py-2">Cancel</button>
                    <button type="button" id="design_confirm_ok" class="rounded-xl bg-red-600 text-white px-4 py-2">Delete</button>
                </div>
            </div>
        </div>

        <div id="selected_layer_panel" class="space-y-3 border-t pt-3 hidden">
            <div class="text-sm font-semibold">Block Settings</div>
            <input type="hidden" id="selected_layer_id" value="">
            <input type="hidden" id="selected_layer_type" value="">

            <div class="grid grid-cols-2 gap-2 text-sm">
                <label class="block text-xs font-semibold text-slate-500">Type
                    <input id="selected_layer_type_text" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal bg-slate-50" readonly>
                </label>
                <label class="block text-xs font-semibold text-slate-500">Name
                    <input id="selected_layer_text" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal" value="">
                </label>
            </div>

            <div class="grid grid-cols-2 gap-2 text-sm">
                <label class="block text-xs font-semibold text-slate-500">Width px
                    <input id="selected_layer_width" type="number" step="15" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-xs font-semibold text-slate-500">Height px
                    <input id="selected_layer_height" type="number" step="15" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal">
                </label>
            </div>

            <div class="grid grid-cols-2 gap-2 text-sm">
                <label class="block text-xs font-semibold text-slate-500">Approx. Width
                    <input id="selected_layer_approx_width" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal" placeholder="例：3.2m">
                </label>
                <label class="block text-xs font-semibold text-slate-500">Approx. Depth
                    <input id="selected_layer_approx_depth" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal" placeholder="例：4.5m">
                </label>
            </div>

            <label class="block text-xs font-semibold text-slate-500">Note
                <textarea id="selected_layer_note" rows="2" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal"></textarea>
            </label>

            <div class="space-y-1">
                <div class="text-xs font-semibold text-slate-500">Block Rotate</div>
                <div class="grid grid-cols-4 gap-1">
                    <button type="button" class="layer_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="0">0</button>
                    <button type="button" class="layer_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="90">90</button>
                    <button type="button" class="layer_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="180">180</button>
                    <button type="button" class="layer_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="270">270</button>
                </div>
            </div>
            <div class="space-y-1">
                <div class="text-xs font-semibold text-slate-500">Text Rotate</div>
                <div class="grid grid-cols-4 gap-1">
                    <button type="button" class="layer_text_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="0">0</button>
                    <button type="button" class="layer_text_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="90">90</button>
                    <button type="button" class="layer_text_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="180">180</button>
                    <button type="button" class="layer_text_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="270">270</button>
                </div>
            </div>
            <button type="button" id="enter_room_config_btn" class="hidden w-full rounded-xl bg-indigo-600 text-white px-3 py-2 text-sm">Open Room Layout</button>
            <button type="button" id="save_selected_layer_btn" class="w-full rounded-xl bg-slate-900 text-white px-3 py-2 text-sm">SaveBlock Settings</button>
        </div>


        <div id="empty_layer_panel" class="rounded-xl border border-dashed p-4 text-sm text-slate-500">Select a room or block to edit here.</div>
    </aside>

</div>
<script>
window.selected_cell_style = 'blue';
window.design_tool = 'pan';
window.changed_cells = {};
window.is_painting = false;
window.floor_ui_state = window.floor_ui_state || {};
window.floor_ui_state.design = window.floor_ui_state.design || { zoom: 0.75, pan_x: 0, pan_y: 0 };
window.floor_ui_state.design.floor_id = <?= (int)$floor_id ?>;
var design_zoom_level = Number(window.floor_ui_state.design.zoom) || 0.75;
var design_pan_x = Number(window.floor_ui_state.design.pan_x) || 0;
var design_pan_y = Number(window.floor_ui_state.design.pan_y) || 0;
var design_is_panning = false;
var design_pan_start = null;
var design_grid_size = Number($('#design_canvas').data('grid')) || 15;
function design_snap(v) { return Math.round(v / design_grid_size) * design_grid_size; }
function apply_design_transform() {
    let canvas = $('#design_canvas');
    let w = Number(canvas.data('canvas-width')) || canvas.width();
    let h = Number(canvas.data('canvas-height')) || canvas.height();
    canvas.attr('data-zoom', design_zoom_level).css('transform', 'translate(' + design_pan_x + 'px,' + design_pan_y + 'px) scale(' + design_zoom_level + ')');
    $('#design_zoom_wrap').css({ width: Math.round(w * design_zoom_level + Math.abs(design_pan_x)) + 'px', height: Math.round(h * design_zoom_level + Math.abs(design_pan_y)) + 'px' });
    window.floor_ui_state.design = { zoom: design_zoom_level, pan_x: design_pan_x, pan_y: design_pan_y, floor_id: <?= (int)$floor_id ?> };
}
function update_design_zoom_label() {
    $('#design_zoom_current').text((Math.round(design_zoom_level * 100) / 100).toFixed(2).replace(/\.00$/, '') + 'x');
}
function set_design_zoom(v) {
    design_zoom_level = Number(v) || 1;
    let fixed = ['0.3','0.5','0.7','0.75','1'];
    let val = String(Math.round(design_zoom_level * 100) / 100);
    $('#design_zoom_select').val(fixed.includes(val) ? val : '');
    update_design_zoom_label();
    apply_design_transform();
}
function show_design_status(type, msg) {
    let box = $('#design_status');
    box.removeClass('bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200');
    if (type === 'success') box.addClass('bg-green-50 text-green-700 border-green-200');
    else if (type === 'loading') box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    else box.addClass('bg-red-50 text-red-700 border-red-200');
    box.text(msg).hide().fadeIn(200);
}
function get_cell_by_mouse(e) {
    let canvas = $('#design_canvas');
    if (canvas.length === 0) return null;
    let offset = canvas.offset();
    let grid = Number(canvas.data('grid')) || 15;
    let zoom = Number(canvas.attr('data-zoom')) || 1;
    let x = Math.floor((e.pageX - offset.left - design_pan_x) / zoom / grid);
    let y = Math.floor((e.pageY - offset.top - design_pan_y) / zoom / grid);
    if (x < 0 || y < 0) return null;
    return {x:x, y:y};
}
function paint_cell(pos) {
    if (!pos) return;
    let key = pos.x + '_' + pos.y;
    let cell = $('#design_cell_' + key);
    if (window.selected_cell_style === 'blue') {
        cell.remove();
    } else {
        if (cell.length === 0) {
            $('#design_canvas').prepend('<div id="design_cell_' + key + '" class="floor_cell design_cell" data-x="' + pos.x + '" data-y="' + pos.y + '"></div>');
            cell = $('#design_cell_' + key);
        }
        cell.removeClass('cell_blue cell_gray cell_green cell_wall').addClass('cell_' + window.selected_cell_style)
            .attr('data-style', window.selected_cell_style)
            .css({ left: (pos.x * design_grid_size) + 'px', top: (pos.y * design_grid_size) + 'px', width: design_grid_size + 'px', height: design_grid_size + 'px' });
    }
    window.changed_cells[key] = { grid_x: pos.x, grid_y: pos.y, cell_style: window.selected_cell_style };
}
function save_layer_pos(el) {
    let item = $(el);
    let post_data = {
        id: item.data('id'),
        x: parseInt(item.css('left')) || 0,
        y: parseInt(item.css('top')) || 0,
        width: item.outerWidth(),
        height: item.outerHeight(),
        layer_rotate: item.attr('data-layer-rotate') || 0,
        text_rotate: item.attr('data-text-rotate') || 0
    };
    if (String($('#selected_layer_id').val()) === String(item.data('id'))) {
        post_data.text = $('#selected_layer_text').val();
        post_data.approx_width = $('#selected_layer_approx_width').val();
        post_data.approx_depth = $('#selected_layer_approx_depth').val();
        post_data.layer_note = $('#selected_layer_note').val();
    }
    $.post('pages/04_floor_design/save_layer_position.php', post_data, function(){ if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_editor'); mark_page_dirty('#page_floor_view'); } }, 'json');
}
function bind_design_layer(target) {
    let node = target instanceof jQuery ? target[0] : target;
    $(node).off('click.select_layer').on('click.select_layer', function(e){
        if ($(e.target).closest('.delete_layer_btn').length) return;
        e.stopPropagation();
        select_design_layer($(this));
    });
    interact(node).unset();
    interact(node).draggable({
        listeners: {
            move(event) {
                let target = event.target;
                let z = design_zoom_level || 1;
                let raw_x = (parseFloat(target.getAttribute('data-raw-x')) || 0) + (event.dx / z);
                let raw_y = (parseFloat(target.getAttribute('data-raw-y')) || 0) + (event.dy / z);
                let x = design_snap(raw_x);
                let y = design_snap(raw_y);
                target.style.left = x + 'px';
                target.style.top = y + 'px';
                target.setAttribute('data-raw-x', raw_x);
                target.setAttribute('data-raw-y', raw_y);
            },
            end(event) {
                let target = event.target;
                target.setAttribute('data-raw-x', parseInt(target.style.left) || 0);
                target.setAttribute('data-raw-y', parseInt(target.style.top) || 0);
                save_layer_pos(target);
            }
        }
    }).resizable({
        edges: { left: false, right: true, bottom: true, top: false },
        listeners: {
            move(event) {
                let z = design_zoom_level || 1;
                let target = event.target;
                let min_size = ($(target).data('type') === 'room') ? 90 : design_grid_size;
                target.style.width = Math.max(min_size, design_snap(event.rect.width / z)) + 'px';
                target.style.height = Math.max(min_size, design_snap(event.rect.height / z)) + 'px';
            },
            end(event) {
                if (String($('#selected_layer_id').val()) === String($(event.target).data('id'))) {
                    $('#selected_layer_width').val(Math.round($(event.target).outerWidth()));
                    $('#selected_layer_height').val(Math.round($(event.target).outerHeight()));
                }
                save_layer_pos(event.target);
            }
        }
    });
}
function highlight_layer(card) {
    card.css('z-index', 4);
    card[0].scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
    let count = 0;
    let timer = setInterval(function(){
        card.toggleClass('new_card_flash');
        count++;
        if (count >= 6) { clearInterval(timer); card.removeClass('new_card_flash'); card.css('z-index', ''); }
    }, 250);
}

function layer_type_text(type) {
    let map = {
        wall: 'Wall', unused: 'Unused', green: 'Green Area', gray: 'Gray Area',
        room: 'Room', door: 'Right Door', window: 'Window', pillar: 'Pillar', stairs: 'Stairs',
        elevator: 'Elevator', toilet: 'Toilet', fire: 'Fire'
    };
    return map[type] || type || '';
}
function select_design_layer(layer) {
    $('.design_layer').removeClass('selected');
    layer.addClass('selected');
    let type = layer.data('type') || '';
    $('#selected_layer_id').val(layer.data('id'));
    $('#selected_layer_type').val(type);
    $('#selected_layer_type_text').val(layer_type_text(type));
    $('#selected_layer_text').val($.trim(layer.find('.layer_label').text()));
    $('#selected_layer_width').val(Math.round(layer.outerWidth()));
    $('#selected_layer_height').val(Math.round(layer.outerHeight()));
    $('#selected_layer_approx_width').val(layer.attr('data-approx-width') || '');
    $('#selected_layer_approx_depth').val(layer.attr('data-approx-depth') || '');
    $('#selected_layer_note').val(layer.attr('data-layer-note') || '');
    $('#empty_layer_panel').addClass('hidden');
    $('#selected_layer_panel').removeClass('hidden');
    if (type === 'room') {
        $('#enter_room_config_btn').removeClass('hidden');
    } else {
        $('#enter_room_config_btn').addClass('hidden');
    }
    $('.layer_rotate_btn').removeClass('active').filter('[data-value="' + (layer.attr('data-layer-rotate') || 0) + '"]').addClass('active');
    $('.layer_text_rotate_btn').removeClass('active').filter('[data-value="' + (layer.attr('data-text-rotate') || 0) + '"]').addClass('active');
}
function save_selected_layer_style() {
    let id = $('#selected_layer_id').val();
    if (!id) return;
    let layer = $('#floor_layer_' + id);
    save_layer_pos(layer[0]);
}
function update_selected_layer_rotate(type, value) {
    let id = $('#selected_layer_id').val();
    if (!id) return;
    let layer = $('#floor_layer_' + id);
    value = Number(value) || 0;
    if (type === 'layer') {
        layer.attr('data-layer-rotate', value).css('transform', 'rotate(' + value + 'deg)');
    } else {
        layer.attr('data-text-rotate', value).find('.layer_label').css('transform', 'rotate(' + value + 'deg)');
    }
    save_selected_layer_style();
}

function render_konva_floor_design() {
    if (typeof Konva === 'undefined') return;
    let canvas = $('#design_canvas');
    let box = $('#design_konva_stage');
    if (!canvas.length || !box.length) return;
    let w = Number(canvas.data('canvas-width')) || canvas.width();
    let h = Number(canvas.data('canvas-height')) || canvas.height();
    let grid = Number(canvas.data('grid')) || 15;
    box.css({width: w + 'px', height: h + 'px'}).empty();
    let stage = new Konva.Stage({ container: 'design_konva_stage', width: w, height: h });
    let bg = new Konva.Layer({ listening: false });
    bg.add(new Konva.Rect({ x:0, y:0, width:w, height:h, fill:'#eff6ff' }));
    for (let x=0; x<=w; x+=grid) bg.add(new Konva.Line({ points:[x,0,x,h], stroke:'rgba(147,197,253,.35)', strokeWidth:1 }));
    for (let y=0; y<=h; y+=grid) bg.add(new Konva.Line({ points:[0,y,w,y], stroke:'rgba(147,197,253,.35)', strokeWidth:1 }));
    stage.add(bg);
}
render_konva_floor_design();
set_design_zoom(design_zoom_level);

$('.design_layer').each(function(){ bind_design_layer(this); });
$(document).off('change.design_zoom').on('change.design_zoom', '#design_zoom_select', function () { set_design_zoom($(this).val()); });
$(document).off('click.layer_rotate').on('click.layer_rotate', '.layer_rotate_btn', function(){ $('.layer_rotate_btn').removeClass('active'); $(this).addClass('active'); update_selected_layer_rotate('layer', $(this).data('value')); });
$(document).off('click.layer_text_rotate').on('click.layer_text_rotate', '.layer_text_rotate_btn', function(){ $('.layer_text_rotate_btn').removeClass('active'); $(this).addClass('active'); update_selected_layer_rotate('text', $(this).data('value')); });
$(document).off('change.layer_text_input keyup.layer_text_input').on('change.layer_text_input keyup.layer_text_input', '#selected_layer_text', function(){
    let id = $('#selected_layer_id').val();
    if (!id) return;
    $('#floor_layer_' + id).find('.layer_label').text($(this).val());
});
$(document).off('change.layer_size_input keyup.layer_size_input').on('change.layer_size_input keyup.layer_size_input', '#selected_layer_width,#selected_layer_height', function(){
    let id = $('#selected_layer_id').val();
    if (!id) return;
    let layer = $('#floor_layer_' + id);
    let min_size = (layer.data('type') === 'room') ? 90 : design_grid_size;
    let w = Math.max(min_size, design_snap(Number($('#selected_layer_width').val()) || layer.outerWidth()));
    let h = Math.max(min_size, design_snap(Number($('#selected_layer_height').val()) || layer.outerHeight()));
    layer.css({ width: w + 'px', height: h + 'px' });
});
$(document).off('change.layer_meta_input keyup.layer_meta_input').on('change.layer_meta_input keyup.layer_meta_input', '#selected_layer_approx_width,#selected_layer_approx_depth,#selected_layer_note', function(){
    let id = $('#selected_layer_id').val();
    if (!id) return;
    let layer = $('#floor_layer_' + id);
    layer.attr('data-approx-width', $('#selected_layer_approx_width').val());
    layer.attr('data-approx-depth', $('#selected_layer_approx_depth').val());
    layer.attr('data-layer-note', $('#selected_layer_note').val());
});
$(document).off('blur.layer_text_input blur.layer_size_input blur.layer_meta_input').on('blur.layer_text_input blur.layer_size_input blur.layer_meta_input', '#selected_layer_text,#selected_layer_width,#selected_layer_height,#selected_layer_approx_width,#selected_layer_approx_depth,#selected_layer_note', function(){
    let id = $('#selected_layer_id').val();
    if (!id) return;
    save_layer_pos($('#floor_layer_' + id)[0]);
});
$(document).off('click.save_selected_layer').on('click.save_selected_layer', '#save_selected_layer_btn', function(){
    let id = $('#selected_layer_id').val();
    if (!id) return;
    let layer = $('#floor_layer_' + id);
    let min_size = (layer.data('type') === 'room') ? 90 : design_grid_size;
    let w = Math.max(min_size, design_snap(Number($('#selected_layer_width').val()) || layer.outerWidth()));
    let h = Math.max(min_size, design_snap(Number($('#selected_layer_height').val()) || layer.outerHeight()));
    layer.css({ width: w + 'px', height: h + 'px' });
    layer.attr('data-approx-width', $('#selected_layer_approx_width').val());
    layer.attr('data-approx-depth', $('#selected_layer_approx_depth').val());
    layer.attr('data-layer-note', $('#selected_layer_note').val());
    save_layer_pos(layer[0]);
    show_design_status('success', 'Block SettingsSaved');
});
$(document).off('click.design_tool_tab').on('click.design_tool_tab', '.design_tool_tab', function(){
    $('.design_tool_tab').removeClass('bg-white shadow-sm font-semibold').addClass('text-slate-600');
    $(this).addClass('bg-white shadow-sm font-semibold').removeClass('text-slate-600');
    $('.design_tool_panel').addClass('hidden');
    $('#' + $(this).data('target')).removeClass('hidden');
});
$(document).off('click.design_pan_mode').on('click.design_pan_mode', '#design_pan_mode_btn', function(){
    window.design_tool = 'pan';
    $('.cell_style_btn').removeClass('active');
    $(this).addClass('bg-sky-600 text-white').removeClass('bg-white');
});
$(document).off('click.floor_design_style').on('click.floor_design_style', '.cell_style_btn', function () {
    window.design_tool = 'brush';
    $('#design_pan_mode_btn').removeClass('bg-sky-600 text-white').addClass('bg-white');
    $('.cell_style_btn').removeClass('active');
    $(this).addClass('active');
    window.selected_cell_style = $(this).data('style');
});
$(document).off('mousedown.floor_design').on('mousedown.floor_design', '#design_canvas', function (e) {
    if (e.button !== 0) return;
    if ((window.design_tool === 'pan' || e.shiftKey) && !$(e.target).closest('.floor_layer,.floor_item,.delete_layer_btn').length) {
        e.preventDefault();
        design_is_panning = true;
        design_pan_start = { page_x: e.pageX, page_y: e.pageY, pan_x: design_pan_x, pan_y: design_pan_y };
        $('#design_canvas').addClass('is_panning');
        return;
    }
    if ($(e.target).closest('.floor_layer,.floor_item,.delete_layer_btn').length) return;
    e.preventDefault();
    window.is_painting = true;
    paint_cell(get_cell_by_mouse(e));
});
$(document).off('mousemove.floor_design').on('mousemove.floor_design', '#design_canvas', function (e) {
    if (design_is_panning && design_pan_start) {
        design_pan_x = design_pan_start.pan_x + (e.pageX - design_pan_start.page_x);
        design_pan_y = design_pan_start.pan_y + (e.pageY - design_pan_start.page_y);
        apply_design_transform();
        return;
    }
    if (!window.is_painting) return;
    paint_cell(get_cell_by_mouse(e));
});
$(document).off('mouseup.floor_design').on('mouseup.floor_design', function () { window.is_painting = false; design_is_panning = false; $('#design_canvas').removeClass('is_panning'); });
$(document).off('wheel.floor_design').on('wheel.floor_design', '#design_canvas', function(e){
    if (!e.altKey) return;
    e.preventDefault();
    let old_zoom = design_zoom_level;
    let delta = e.originalEvent.deltaY > 0 ? -0.05 : 0.05;
    design_zoom_level = Math.max(0.3, Math.min(1, Math.round((design_zoom_level + delta) * 100) / 100));
    if (old_zoom !== design_zoom_level) {
        let fixed = ['0.3','0.5','0.7','0.75','1'];
        let val = String(Math.round(design_zoom_level * 100) / 100);
        $('#design_zoom_select').val(fixed.includes(val) ? val : '');
        update_design_zoom_label();
        apply_design_transform();
    }
});
$(document).off('click.clear_layer_select').on('click.clear_layer_select', '#design_canvas', function(e){
    if ($(e.target).is('#design_canvas,#design_konva_stage')) {
        $('.design_layer').removeClass('selected');
        $('#selected_layer_panel').addClass('hidden');
        $('#empty_layer_panel').removeClass('hidden');
    }
});
function show_room_create_status(type, msg) {
    let box = $('#room_create_status');
    box.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200');
    if (type === 'success') box.addClass('bg-green-50 text-green-700 border-green-200');
    else if (type === 'loading') box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    else box.addClass('bg-red-50 text-red-700 border-red-200');
    box.text(msg).show();
}
function create_design_layer(post_data) {
    show_design_status('loading', 'Add區塊中...');
    $.post('pages/04_floor_design/create_layer.php', post_data, function(res){
        if (!res.ok) { show_design_status('error', res.message || 'Add失敗'); show_room_create_status('error', res.message || 'Add失敗'); return; }
        $('#design_canvas').append(res.data.html);
        let layer = $('#floor_layer_' + res.data.id);
        bind_design_layer(layer);
        highlight_layer(layer);
        $('#room_create_modal').addClass('hidden');
        if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_editor'); mark_page_dirty('#page_floor_view'); }
        show_design_status('success', 'Added區塊');
    }, 'json').fail(function(xhr){ show_design_status('error', xhr.responseText || 'Add失敗'); show_room_create_status('error', xhr.responseText || 'Add失敗'); });
}
$(document).off('click.add_layer').on('click.add_layer', '.add_layer_btn', function(){
    let layer_type = $(this).data('type');
    if (layer_type === 'room') {
        $('#new_room_name').val('Room');
        $('#new_room_width').val(240);
        $('#new_room_height').val(180);
        $('#room_create_status').addClass('hidden').text('');
        $('#room_create_modal').removeClass('hidden');
        return;
    }
    create_design_layer({ floor_id: $('#design_canvas').data('floor-id'), layer_type: layer_type });
});
$(document).off('click.cancel_room_create').on('click.cancel_room_create', '#cancel_room_create_btn', function(){
    $('#room_create_modal').addClass('hidden');
});
$(document).off('click.confirm_room_create').on('click.confirm_room_create', '#confirm_room_create_btn', function(){
    let w = Math.max(90, design_snap(Number($('#new_room_width').val()) || 240));
    let h = Math.max(90, design_snap(Number($('#new_room_height').val()) || 180));
    $('#new_room_width').val(w);
    $('#new_room_height').val(h);
    show_room_create_status('loading', 'Add中...');
    create_design_layer({ floor_id: $('#design_canvas').data('floor-id'), layer_type: 'room', width: w, height: h, text: $('#new_room_name').val() || 'Room' });
});
function open_design_confirm(title, text, ok_callback) {
    $('#design_confirm_title').text(title || 'Confirm');
    $('#design_confirm_text').text(text || '');
    $('#design_confirm_modal').removeClass('hidden');
    $('#design_confirm_ok').off('click.design_confirm_ok').on('click.design_confirm_ok', function(){
        $('#design_confirm_modal').addClass('hidden');
        if (typeof ok_callback === 'function') ok_callback();
    });
}
$(document).off('click.design_confirm_cancel').on('click.design_confirm_cancel', '#design_confirm_cancel', function(){
    $('#design_confirm_modal').addClass('hidden');
});
$(document).off('click.delete_layer').on('click.delete_layer', '.delete_layer_btn', function(e){
    e.stopPropagation();
    let id = $(this).data('id');
    open_design_confirm('Delete區塊', '確定Delete此Floor Blocks？', function(){
        $.post('pages/04_floor_design/delete_layer.php', { id: id }, function(res){
            if (!res.ok) { show_design_status('error', res.message || 'Delete失敗'); return; }
            $('#floor_layer_' + id).fadeOut(150, function(){ $(this).remove(); });
            if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_editor'); mark_page_dirty('#page_floor_view'); }
            show_design_status('success', '區塊Deleted');
        }, 'json').fail(function(xhr){ show_design_status('error', xhr.responseText || 'Delete失敗'); });
    });
});
$(document).off('click.save_cells').on('click.save_cells', '#save_cells_btn', function () {
    let cells = Object.values(window.changed_cells || {});
    if (cells.length === 0) { show_design_status('success', 'No changes'); return; }
    show_design_status('loading', 'Saving...');
    $.post('pages/04_floor_design/save_floor_cells.php', { floor_id: $('#design_canvas').data('floor-id'), cells: JSON.stringify(cells) }, function (res) {
        if (!res.ok) { show_design_status('error', res.message || 'Save失敗'); return; }
        window.changed_cells = {};
        if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_editor'); mark_page_dirty('#page_floor_view'); }
        show_design_status('success', res.message || 'Saved');
    }, 'json').fail(function (xhr) { show_design_status('error', xhr.responseText || 'Save失敗'); });
});
$(document).off('click.canvas_step').on('click.canvas_step', '.canvas_step_btn', function(){
    let target = $('#' + $(this).data('target'));
    let v = Number(target.val()) || 0;
    v = v + Number($(this).data('step'));
    v = Math.max(design_grid_size, Math.min(4800, design_snap(v)));
    target.val(v);
});
$(document).off('click.save_floor_settings').on('click.save_floor_settings', '#save_floor_settings_btn', function () {
    const max_canvas_size = 4800;
    let w = design_snap(Number($('#design_canvas_width').val()));
    let h = design_snap(Number($('#design_canvas_height').val()));
    let name = $('#design_floor_name').val();
    if (w <= 0 || h <= 0) { show_design_status('error', '畫布尺寸不正確'); return; }
    if (w > max_canvas_size || h > max_canvas_size) { show_design_status('error', '畫布最大只能 4800 × 4800'); return; }
    show_design_status('loading', 'Save Canvas Settings中...');
    $.post('pages/04_floor_design/update_floor_settings.php', { floor_id: $('#design_canvas').data('floor-id'), floor_name: name, canvas_width: w, canvas_height: h }, function (res) {
        if (!res.ok) { show_design_status('error', res.message || 'Save失敗'); return; }
        if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_editor'); mark_page_dirty('#page_floor_view'); }
        window.floor_ui_state.design.floor_id = $('#design_canvas').data('floor-id');
        $('#page_floor_design').load('pages/04_floor_design/floor_design.php?floor_id=' + $('#design_canvas').data('floor-id')).hide().fadeIn(500);
    }, 'json').fail(function (xhr) { show_design_status('error', xhr.responseText || 'Save失敗'); });
});

$(document).off('click.enter_room_config').on('click.enter_room_config', '#enter_room_config_btn', function(){
    let id = $('#selected_layer_id').val();
    if (!id) return;
    open_modal('Room Layout', 'pages/04_floor_design/room_editor.php', { room_layer_id: id });
});

$(document).off('click.design_add_floor').on('click.design_add_floor', '#design_add_floor_btn', function(){
    let name = prompt('Floor Name');
    if (!name) return;
    show_design_status('loading', 'Add Floor中...');
    $.post('pages/04_floor_design/create_floor.php', { floor_name: name }, function(res){
        if (!res.ok) { show_design_status('error', res.message || 'Add失敗'); return; }
        $('#page_floor_design').load('pages/04_floor_design/floor_design.php').hide().fadeIn(500);
    }, 'json').fail(function(xhr){ show_design_status('error', xhr.responseText || 'Add失敗'); });
});
$(document).off('change.design_floor_select').on('change.design_floor_select', '#design_floor_select', function () {
    window.floor_ui_state.design.floor_id = $(this).val();
    $('#page_floor_design').load('pages/04_floor_design/floor_design.php?floor_id=' + $(this).val()).hide().fadeIn(500);
});
</script>
