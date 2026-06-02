<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
require_once __DIR__ . '/../04_floor_design/svg_icons.php';
require_once __DIR__ . '/object_icons.php';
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
$stmt = db()->prepare('SELECT fo.*, lc.cn, lc.telephone_number, lc.is_hidden, pcl.line_codes FROM floor_objects fo LEFT JOIN ldap_contacts lc ON lc.ldap_dn = fo.ldap_dn LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE fo.floor_id = ? ORDER BY fo.sort_order, fo.id');
$stmt->execute([$floor_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
function render_room_preview_locked($layer, $room_items_map) {
    if (($layer['layer_type'] ?? '') !== 'room') return '';
    $items = $room_items_map[(int)$layer['id']] ?? [];
    return room_preview_html($layer, $items);
}
function render_layer_locked($it, $room_items_map = []) {
    $preview_html = render_room_preview_locked($it, $room_items_map);
    return '<div class="floor_layer locked_layer layer_' . htmlspecialchars($it['layer_type']) . '" style="left:' . (int)$it['x'] . 'px;top:' . (int)$it['y'] . 'px;width:' . (int)$it['width'] . 'px;height:' . (int)$it['height'] . 'px;background:' . htmlspecialchars($it['bg_color']) . ';transform:rotate(' . (int)($it['layer_rotate'] ?? 0) . 'deg);">' . $preview_html . '<div class="layer_label" style="transform:rotate(' . (int)($it['text_rotate'] ?? 0) . 'deg);">' . htmlspecialchars($it['text'] ?: '') . '</div></div>';
}
function item_border_style($border_color) {
    $border_color = trim((string)$border_color);
    if ($border_color === '' || strtolower($border_color) === 'none') return 'border:0;';
    return 'border-color:' . htmlspecialchars($border_color) . ';';
}
function floor_item_html($it) {
    $type = htmlspecialchars($it['object_type']);
    if ($it['object_type'] === 'seat') {
        $is_hidden_contact = (int)($it['is_hidden'] ?? 0) === 1;
        $name = $is_hidden_contact ? 'Hidden' : htmlspecialchars($it['cn'] ?: 'Unbound');
        $phone_text = (!$is_hidden_contact && !empty($it['telephone_number'])) ? format_extension_with_line($it['telephone_number'], is_admin() ? ($it['line_codes'] ?? '') : '') : '';
                            $phone = $phone_text !== '' ? '<div class="seat_phone">' . htmlspecialchars($phone_text) . '</div>' : '';
        $note = trim((string)($it['text'] ?? '')) !== '' ? '<div class="seat_note">' . htmlspecialchars($it['text']) . '</div>' : '';
        $label = '<div class="seat_name">' . $name . '</div>' . $phone . $note;
    } else {
        $label = floor_object_label_html($it);
    }
    $equip_class = floor_equipment_config($it['object_type'] ?? '') ? ' floor_equipment_icon_card floor_equipment_' . $type : '';
    return '<div id="floor_object_' . (int)$it['id'] . '" class="floor_item edit_item ' . $type . $equip_class . '" data-id="' . (int)$it['id'] . '" data-type="' . $type . '" data-raw-x="' . (int)$it['x'] . '" data-raw-y="' . (int)$it['y'] . '" data-x="' . (int)$it['x'] . '" data-y="' . (int)$it['y'] . '" style="left:' . (int)$it['x'] . 'px;top:' . (int)$it['y'] . 'px;width:' . (int)$it['width'] . 'px;height:' . (int)$it['height'] . 'px;background:' . htmlspecialchars($it['bg_color']) . ';' . item_border_style($it['border_color']) . 'font-size:' . (int)$it['font_size'] . 'px;"><div class="item_label" style="' . card_item_style($it) . '">' . $label . '</div><span class="resize_handle_hint"></span></div>';
}
?>
<div class="floor_editor_layout grid lg:grid-cols-[210px_1fr_290px] gap-3 h-full min-h-0 overflow-hidden">
    <aside class="bg-white rounded-2xl p-3 shadow-sm space-y-2 h-full min-h-0 overflow-y-auto">
        <div class="font-bold">座位工具箱</div>
        <select id="editor_floor_select" class="w-full border rounded-xl px-3 py-2">
            <?php foreach ($floors as $f): ?>
            <option value="<?= $f['id'] ?>" <?= $f['id']==$floor_id?'selected':'' ?>><?= htmlspecialchars($f['floor_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="add_object_btn w-full px-3 py-2 rounded-xl bg-slate-900 text-white" data-type="seat">Add Seat</button>
        <button class="add_object_btn w-full px-3 py-2 rounded-xl border" data-type="note">Add空白卡</button>
        <button class="add_object_btn w-full px-3 py-2 rounded-xl border" data-type="desk">Add桌子</button>
        <button class="add_object_btn w-full px-3 py-2 rounded-xl border" data-type="equipment">Add設備</button>
        <div class="pt-2 mt-2 border-t text-xs font-semibold text-slate-500">設備元件</div>
        <div class="grid grid-cols-2 gap-2 text-sm">
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="meeting_table_4">Meeting Table 4</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="meeting_table_8">Meeting Table 8</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="round_table">Round Table</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="tv">TV</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="printer">Printer</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="plant">Plant</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="cabinet">Cabinet</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="whiteboard">Whiteboard</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="water_dispenser">Water Dispenser</button>
            <button class="add_object_btn px-2 py-2 rounded-xl border bg-white" data-type="pantry">Pantry</button>
        </div>
        <button id="batch_delete_objects_btn" class="w-full px-3 py-2 rounded-xl border border-red-200 text-red-700 bg-red-50">Delete已選</button>
        <div id="selected_count" class="text-xs text-slate-500">已選 0 個</div>
        <div id="floor_status" class="floor_status rounded-xl border px-3 py-2 text-sm"></div>
        <div class="text-xs text-slate-500 leading-6">格線：15px<br>座位：120 × 60<br>Add後會閃爍定位</div>
    </aside>

    <section class="bg-white rounded-2xl p-3 shadow-sm overflow-hidden h-full min-h-0 flex flex-col">
        <div class="mb-2 flex items-center justify-between gap-3">
            <div class="font-bold"><?= htmlspecialchars($floor['floor_name']) ?></div>
            <div class="flex items-center gap-2 text-sm">
                <span class="text-xs text-slate-500">畫布 <?= $canvas_width ?> × <?= $canvas_height ?></span>
                <span id="editor_zoom_current" class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">0.75x</span>
                <select id="editor_zoom_select" class="border rounded-xl px-2 py-1 text-sm">
                    <option value="0.3">0.3x</option>
                    <option value="0.5">0.5x</option>
                    <option value="0.7">0.7x</option>
                    <option value="0.75" selected>0.75x</option>
                    <option value="1">1x</option>
                </select>
            </div>
        </div>
        <div class="floor_canvas_outer border flex-1 min-h-0">
            <div id="editor_zoom_wrap" class="zoom_canvas_wrap" style="width:<?= (int)round($canvas_width * 0.75) ?>px;height:<?= (int)round($canvas_height * 0.75) ?>px;">
                <div id="editor_canvas" data-floor-id="<?= $floor_id ?>" data-grid="<?= $grid_size ?>" data-zoom="0.75" data-canvas-width="<?= $canvas_width ?>" data-canvas-height="<?= $canvas_height ?>" class="floor_canvas zoom_canvas" style="width:<?= $canvas_width ?>px;height:<?= $canvas_height ?>px;background-size:<?= $grid_size ?>px <?= $grid_size ?>px;transform:scale(0.75);">
                    <div id="editor_konva_stage" class="konva_floor_stage"></div>
                    <?php foreach ($cells as $c): ?>
                    <div class="floor_cell cell_<?= htmlspecialchars($c['cell_style']) ?>" style="left:<?= (int)$c['grid_x'] * $grid_size ?>px;top:<?= (int)$c['grid_y'] * $grid_size ?>px;width:<?= $grid_size ?>px;height:<?= $grid_size ?>px;"></div>
                    <?php endforeach; ?>
                    <?php foreach ($layers as $it) { echo render_layer_locked($it, $room_items_map); } ?>
                    <?php foreach ($items as $it) { echo floor_item_html($it); } ?>
                </div>
            </div>
        </div>
    </section>

    <aside id="prop_panel" class="bg-white rounded-2xl p-3 shadow-sm h-full min-h-0 overflow-y-auto">
        <div class="font-bold mb-2">卡片資料</div>
        <div class="text-sm text-slate-500">請點選畫布上的卡片</div>
    </aside>
</div>
<script>
window.floor_ui_state = window.floor_ui_state || {};
window.floor_ui_state.editor = window.floor_ui_state.editor || { zoom: 0.75 };
window.floor_ui_state.editor.floor_id = <?= (int)$floor_id ?>;
var editor_grid_size = Number($('#editor_canvas').data('grid')) || 15;
var editor_zoom_level = Number(window.floor_ui_state.editor.zoom) || Number($('#editor_canvas').data('zoom')) || 0.75;
function snap(v) { return Math.round(v / editor_grid_size) * editor_grid_size; }
function set_editor_zoom(v) {
    editor_zoom_level = Number(v) || 1;
    let canvas = $('#editor_canvas');
    let w = Number(canvas.data('canvas-width')) || canvas.width();
    let h = Number(canvas.data('canvas-height')) || canvas.height();
    canvas.attr('data-zoom', editor_zoom_level).css('transform', 'scale(' + editor_zoom_level + ')');
    $('#editor_zoom_wrap').css({ width: Math.round(w * editor_zoom_level) + 'px', height: Math.round(h * editor_zoom_level) + 'px' });
    let fixed = ['0.3','0.5','0.7','0.75','1'];
    let val = String(Math.round(editor_zoom_level * 100) / 100);
    $('#editor_zoom_select').val(fixed.includes(val) ? val : '');
    $('#editor_zoom_current').text((Math.round(editor_zoom_level * 100) / 100).toFixed(2).replace(/\.00$/, '') + 'x');
    window.floor_ui_state.editor = { zoom: editor_zoom_level, floor_id: <?= (int)$floor_id ?> };
}
function show_floor_status(type, msg) {
    let box = $('#floor_status');
    box.removeClass('bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200');
    if (type === 'success') box.addClass('bg-green-50 text-green-700 border-green-200');
    else if (type === 'loading') box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    else box.addClass('bg-red-50 text-red-700 border-red-200');
    box.text(msg).hide().fadeIn(200);
}
function apply_item_text_style(item, data) {
    let label = item.find('.item_label');
    label.css({
        'text-align': data.text_align || 'center',
        'font-weight': data.font_weight || 'normal',
        'padding': (data.text_padding ?? 4) + 'px',
        '--text-rotate': (data.text_rotate ?? 0) + 'deg'
    });
}
function update_object_label(id, data) {
    let item = $('#floor_object_' + id);
    if (!item.length) return;
    if (data.object_type === 'seat') {
        let name = data.cn || 'Unbound';
        let phone_text = format_admin_phone(data.telephone_number, data.line_code);
        let phone = phone_text ? '<div class="seat_phone">' + phone_text + '</div>' : '';
        let note = data.text ? '<div class="seat_note">' + data.text + '</div>' : '';
        item.find('.item_label').html('<div class="seat_name">' + name + '</div>' + phone + note);
    } else {
        if (item.hasClass('floor_equipment_icon_card')) {
            item.find('.floor_object_icon_text').text(data.text || '');
        } else {
            item.find('.item_label').text(data.text || '');
        }
    }
    apply_item_text_style(item, data);
    if (data.border_color === 'none' || data.border_color === '') {
        item.addClass('no_border').css({ background: data.bg_color, border: '0', fontSize: data.font_size + 'px' });
    } else {
        item.removeClass('no_border').css({ background: data.bg_color, border: '2px solid ' + data.border_color, fontSize: data.font_size + 'px' });
    }
}
function save_object_pos(el) {
    let item = $(el);
    $.post('pages/03_floor_edit/save_object_position.php', {
        id: item.data('id'),
        x: parseInt(item.css('left')) || 0,
        y: parseInt(item.css('top')) || 0,
        width: item.outerWidth(),
        height: item.outerHeight()
    }, function(){ if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_view'); } }, 'json');
}
function load_prop(id) { $('#prop_panel').load('pages/03_floor_edit/object_prop.php', { id: id }); }
function load_multi_prop() {
    let ids = $('.edit_item.selected').map(function(){ return $(this).data('id'); }).get().join(',');
    $('#prop_panel').load('pages/03_floor_edit/object_prop_multi.php', { ids: ids });
}
function reset_prop_panel() {
    $('#prop_panel').html('<div class="font-bold mb-2">卡片資料</div><div class="text-sm text-slate-500">請點選畫布上的卡片</div>');
}
function update_selected_count() {
    let count = $('.edit_item.selected').length;
    $('#selected_count').text('已選 ' + count + ' 個');
}
function refresh_prop_panel_by_selection() {
    let selected = $('.edit_item.selected');
    if (selected.length === 0) {
        reset_prop_panel();
        return;
    }
    if (selected.length === 1) {
        load_prop(selected.first().data('id'));
        return;
    }
    load_multi_prop();
}
function clear_selection() {
    $('.edit_item').removeClass('selected group_dragging');
    update_selected_count();
    reset_prop_panel();
}
function select_single(item) {
    $('.edit_item').removeClass('selected group_dragging');
    item.addClass('selected');
    update_selected_count();
    refresh_prop_panel_by_selection();
}
function toggle_select(item) {
    item.toggleClass('selected');
    update_selected_count();
    refresh_prop_panel_by_selection();
}
function get_drag_group(target) {
    let item = $(target);
    if (item.hasClass('selected') && $('.edit_item.selected').length > 1) {
        return $('.edit_item.selected');
    }
    return item;
}
function bind_editor_item(target) {
    let node = target instanceof jQuery ? target[0] : target;
    $(node).off('click').on('click', function(e){
        e.stopPropagation();

        if (e.ctrlKey || e.metaKey) {
            toggle_select($(this));
            return;
        }

        select_single($(this));
    });

    interact(node).unset();
    interact(node).draggable({
        listeners: {
            start(event) {
                let group = get_drag_group(event.target);
                group.each(function(){
                    let el = $(this);
                    el.addClass('group_dragging');
                    el.data('start_x', parseInt(el.css('left')) || 0);
                    el.data('start_y', parseInt(el.css('top')) || 0);
                    el.data('drag_dx', 0);
                    el.data('drag_dy', 0);
                });
            },
            move(event) {
                let z = editor_zoom_level || 1;
                let group = get_drag_group(event.target);

                group.each(function(){
                    let el = $(this);
                    let dx = (Number(el.data('drag_dx')) || 0) + (event.dx / z);
                    let dy = (Number(el.data('drag_dy')) || 0) + (event.dy / z);
                    let x = snap((Number(el.data('start_x')) || 0) + dx);
                    let y = snap((Number(el.data('start_y')) || 0) + dy);

                    el.css({ left: x + 'px', top: y + 'px' });
                    el.data('drag_dx', dx);
                    el.data('drag_dy', dy);
                    el.attr('data-raw-x', x);
                    el.attr('data-raw-y', y);
                });
            },
            end(event) {
                let group = $('.edit_item.group_dragging');
                if (group.length === 0) {
                    group = $(event.target);
                }

                group.each(function(){
                    let el = $(this);
                    el.removeClass('group_dragging');
                    el.attr('data-raw-x', parseInt(el.css('left')) || 0);
                    el.attr('data-raw-y', parseInt(el.css('top')) || 0);
                    save_object_pos(this);
                });
            }
        }
    }).resizable({
        edges: { left: false, right: true, bottom: true, top: false },
        listeners: {
            move(event) {
                let z = editor_zoom_level || 1;
                let target = event.target;
                target.style.width = Math.max(editor_grid_size, snap(event.rect.width / z)) + 'px';
                target.style.height = Math.max(editor_grid_size, snap(event.rect.height / z)) + 'px';
            },
            end(event) { save_object_pos(event.target); }
        }
    });
}
function highlight_new_card(card) {
    card.css('z-index', 9999);
    card[0].scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
    let count = 0;
    let timer = setInterval(function () {
        card.toggleClass('new_card_flash');
        count++;
        if (count >= 6) {
            clearInterval(timer);
            card.removeClass('new_card_flash');
            card.css('z-index', '');
        }
    }, 250);
}

function render_konva_floor(stage_id, canvas_id) {
    if (typeof Konva === 'undefined') return;
    let canvas = $('#' + canvas_id);
    let box = $('#' + stage_id);
    if (!canvas.length || !box.length) return;
    let w = Number(canvas.data('canvas-width')) || canvas.width();
    let h = Number(canvas.data('canvas-height')) || canvas.height();
    let grid = Number(canvas.data('grid')) || 15;
    box.css({width: w + 'px', height: h + 'px'});
    box.empty();
    let stage = new Konva.Stage({ container: stage_id, width: w, height: h });
    let bg = new Konva.Layer({ listening: false });
    bg.add(new Konva.Rect({ x:0, y:0, width:w, height:h, fill:'#eff6ff' }));
    for (let x=0; x<=w; x+=grid) bg.add(new Konva.Line({ points:[x,0,x,h], stroke:'rgba(147,197,253,.35)', strokeWidth:1 }));
    for (let y=0; y<=h; y+=grid) bg.add(new Konva.Line({ points:[0,y,w,y], stroke:'rgba(147,197,253,.35)', strokeWidth:1 }));
    stage.add(bg);
}
render_konva_floor('editor_konva_stage', 'editor_canvas');
set_editor_zoom(editor_zoom_level);

$('.edit_item').each(function(){ bind_editor_item(this); });
$('#editor_canvas').on('click', function(){ clear_selection(); });
$('#editor_zoom_select').on('change', function(){ set_editor_zoom($(this).val()); });
$('#editor_canvas').on('wheel', function(e){
    if (!e.altKey) return;
    e.preventDefault();
    let delta = e.originalEvent.deltaY > 0 ? -0.05 : 0.05;
    set_editor_zoom(Math.max(0.3, Math.min(1, Math.round((editor_zoom_level + delta) * 100) / 100)));
});
$('#editor_floor_select').on('change', function(){ window.floor_ui_state.editor.floor_id = $(this).val(); $('#page_floor_editor').load('pages/03_floor_edit/floor_editor.php?floor_id=' + $(this).val()).hide().fadeIn(500); });
$('.add_object_btn').on('click', function(){
    show_floor_status('loading', 'Add中...');
    $.post('pages/03_floor_edit/create_object.php', { floor_id: $('#editor_canvas').data('floor-id'), object_type: $(this).data('type') }, function(res){
        if (!res.ok) { show_floor_status('error', res.message || 'Add失敗'); return; }
        $('#editor_canvas').append(res.data.html);
        let new_card = $('#floor_object_' + res.data.id);
        bind_editor_item(new_card);
        new_card.hide().fadeIn(300);
        highlight_new_card(new_card);
        select_single(new_card);
        if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_view'); }
        show_floor_status('success', 'Added');
    }, 'json').fail(function(xhr){ show_floor_status('error', xhr.responseText || 'Add失敗'); });
});

$('#batch_delete_objects_btn').on('click', function(){
    let selected = $('.edit_item.selected');
    if (selected.length === 0) {
        show_floor_status('error', '請先選取卡片');
        return;
    }

    if (!confirm('確定Delete已選 ' + selected.length + ' 個卡片？')) {
        return;
    }

    let ids = selected.map(function(){ return $(this).data('id'); }).get();
    show_floor_status('loading', 'Delete中...');

    $.post('pages/03_floor_edit/delete_objects.php', { ids: ids }, function(res){
        if (!res.ok) {
            show_floor_status('error', res.message || 'Delete失敗');
            return;
        }

        selected.fadeOut(150, function(){ $(this).remove(); update_selected_count(); });
        reset_prop_panel();
        if (typeof mark_page_dirty === 'function') { mark_page_dirty('#page_floor_view'); }
        show_floor_status('success', 'Deleted');
    }, 'json').fail(function(xhr){
        show_floor_status('error', xhr.responseText || 'Delete失敗');
    });
});

</script>
