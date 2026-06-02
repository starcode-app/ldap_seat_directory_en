<?php require_once __DIR__ . '/../../config.php'; require_once __DIR__ . '/svg_icons.php'; require_admin(); init_schema();
$room_layer_id = (int)($_POST['room_layer_id'] ?? $_GET['room_layer_id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM floor_layers WHERE id = ? AND layer_type = "room"');
$stmt->execute([$room_layer_id]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$room) { echo '<div class="text-red-700 bg-red-50 border border-red-200 rounded-xl p-3">Room object not found</div>'; exit; }
$stmt = db()->prepare('SELECT * FROM room_items WHERE room_layer_id = ? ORDER BY sort_order, id');
$stmt->execute([$room_layer_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);


function room_item_html($it) {
    $type_raw = room_component_type($it['item_type'] ?? 'label');
    $type = htmlspecialchars($type_raw);
    $text = htmlspecialchars($it['text'] ?: '');
    $rotate = (int)($it['rotate'] ?? 0);
    if (!in_array($rotate, [0,90,180,270], true)) $rotate = 0;
    $z_index = room_item_z_index($type_raw);
    $delete_btn = '<button type="button" class="delete_room_item_btn" data-id="' . (int)$it['id'] . '">×</button><span class="resize_handle_hint"></span>';
    return '<div id="room_item_' . (int)$it['id'] . '" class="room_item plan_item plan_' . $type . '" data-id="' . (int)$it['id'] . '" data-type="' . $type . '" data-raw-x="' . (int)$it['x'] . '" data-raw-y="' . (int)$it['y'] . '" data-rotate="' . $rotate . '" style="left:' . (int)$it['x'] . 'px;top:' . (int)$it['y'] . 'px;width:' . (int)$it['width'] . 'px;height:' . (int)$it['height'] . 'px;transform:rotate(' . $rotate . 'deg);background:' . htmlspecialchars($it['bg_color'] ?: '#fff') . ';border-color:' . htmlspecialchars($it['border_color'] ?: '#334155') . ';z-index:' . $z_index . ';"><div class="room_item_symbol">' . room_item_svg_icon($type_raw) . '</div><div class="room_item_text">' . $text . '</div>' . $delete_btn . '</div>';
}
$room_w = max(90, (int)$room['width']);
$room_h = max(90, (int)$room['height']);
?>
<div id="room_editor_box" data-room-layer-id="<?= $room_layer_id ?>" data-grid="15" class="grid lg:grid-cols-[200px_1fr_240px] gap-3 h-full min-h-0">
    <aside class="rounded-2xl border bg-slate-50 p-3 space-y-3 overflow-y-auto">
        <div class="font-bold">Room Layout</div>
        <div class="text-sm text-slate-600"><?= htmlspecialchars($room['text'] ?: 'Unnamed Room') ?></div>
        <div class="grid grid-cols-2 gap-2 text-sm">
            <button class="add_room_item_btn rounded-xl border bg-amber-100 px-3 py-2" data-type="door">Right Door</button>
            <button class="add_room_item_btn rounded-xl border bg-orange-100 px-3 py-2" data-type="door_left">Left Door</button>
            <button class="add_room_item_btn rounded-xl border bg-sky-100 px-3 py-2" data-type="window_single">Single Window</button>
            <button class="add_room_item_btn rounded-xl border bg-cyan-100 px-3 py-2" data-type="window_double">Double Window</button>
            <button class="add_room_item_btn rounded-xl border bg-slate-300 px-3 py-2" data-type="pillar">Pillar</button>
            <button class="add_room_item_btn rounded-xl border bg-violet-100 px-3 py-2" data-type="stairs">Stairs</button>
            <button class="add_room_item_btn rounded-xl border bg-cyan-100 px-3 py-2" data-type="elevator">Elevator</button>
            <button class="add_room_item_btn rounded-xl border bg-teal-100 px-3 py-2" data-type="toilet">Toilet</button>
            <button class="add_room_item_btn rounded-xl border bg-red-100 px-3 py-2" data-type="fire">Fire</button>
            <button class="add_room_item_btn rounded-xl border bg-rose-50 px-3 py-2" data-type="camera">Camera</button>
            <button class="add_room_item_btn rounded-xl border bg-slate-800 text-white px-3 py-2" data-type="wall">Wall</button>
            <button class="add_room_item_btn rounded-xl border bg-white px-3 py-2" data-type="label">Text</button>
        </div>
        <div id="room_editor_status" class="hidden rounded-xl border px-3 py-2 text-sm"></div>
    </aside>
    <section class="rounded-2xl border bg-white p-3 overflow-auto min-h-0">
        <div id="room_canvas" class="room_canvas" style="width:<?= $room_w ?>px;height:<?= $room_h ?>px;">
            <?php foreach ($items as $it) echo room_item_html($it); ?>
        </div>
    </section>
    <aside class="rounded-2xl border bg-slate-50 p-3 space-y-3 overflow-y-auto">
        <div class="font-bold">Object Settings</div>
        <div id="room_item_empty" class="rounded-xl border border-dashed p-4 text-sm text-slate-500">Select an object in the room to edit.</div>
        <div id="room_item_prop" class="hidden space-y-3">
            <input type="hidden" id="selected_room_item_id">
            <label class="block text-xs font-semibold text-slate-500">Name
                <input id="selected_room_item_text" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal">
            </label>
            <div class="grid grid-cols-2 gap-2">
                <label class="block text-xs font-semibold text-slate-500">Width
                    <input id="selected_room_item_width" type="number" step="15" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal">
                </label>
                <label class="block text-xs font-semibold text-slate-500">Height
                    <input id="selected_room_item_height" type="number" step="15" class="mt-1 w-full border rounded-xl px-3 py-2 text-sm font-normal">
                </label>
            </div>
            <div class="space-y-1">
                <div class="text-xs font-semibold text-slate-500">Rotate</div>
                <div class="grid grid-cols-4 gap-1">
                    <button type="button" class="room_item_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="0">0</button>
                    <button type="button" class="room_item_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="90">90</button>
                    <button type="button" class="room_item_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="180">180</button>
                    <button type="button" class="room_item_rotate_btn option_pick_btn rounded-lg border px-2 py-1 text-xs" data-value="270">270</button>
                </div>
            </div>
            <button type="button" id="save_room_item_prop_btn" class="w-full rounded-xl bg-slate-900 text-white px-3 py-2 text-sm">SaveObject Settings</button>
        </div>
    </aside>
</div>
<div id="room_confirm_modal" class="hidden fixed inset-0 z-[99999] bg-slate-900/40 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5 space-y-4">
        <div class="font-bold text-lg">Delete物件</div>
        <div id="room_confirm_text" class="text-sm text-slate-600">確定Delete此物件？</div>
        <div class="flex justify-end gap-2">
            <button type="button" id="room_confirm_cancel" class="rounded-xl border px-4 py-2">Cancel</button>
            <button type="button" id="room_confirm_ok" class="rounded-xl bg-red-600 text-white px-4 py-2">Delete</button>
        </div>
    </div>
</div>
<script>
(function(){
let room_grid = 15;
function snap(v){ return Math.round(v / room_grid) * room_grid; }
function room_status(type,msg){ let b=$('#room_editor_status'); b.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200'); if(type==='success')b.addClass('bg-green-50 text-green-700 border-green-200'); else if(type==='loading')b.addClass('bg-yellow-50 text-yellow-700 border-yellow-200'); else b.addClass('bg-red-50 text-red-700 border-red-200'); b.text(msg).show(); }
function refresh_room_preview(){ let rid=$('#room_editor_box').data('room-layer-id'); if(!rid)return; $.post('pages/04_floor_design/get_room_preview.php',{room_layer_id:rid},function(res){ if(res && res.ok){ let layer=$('#floor_layer_'+rid); layer.children('.room_preview').remove(); layer.prepend(res.data.html); if(typeof mark_page_dirty==='function'){ mark_page_dirty('#page_floor_editor'); mark_page_dirty('#page_floor_view'); } } },'json'); }
function save_room_item(el){ let item=$(el); $.post('pages/04_floor_design/save_room_item.php',{id:item.data('id'),x:parseInt(item.css('left'))||0,y:parseInt(item.css('top'))||0,width:item.outerWidth(),height:item.outerHeight(),rotate:item.attr('data-rotate')||0,text:item.find('.room_item_text').text()},function(res){ if(!res.ok){ room_status('error',res.message||'Save失敗'); return; } refresh_room_preview(); },'json'); }
function bind_room_item(node){
    let el = node instanceof jQuery ? node[0] : node;
    $(el).off('click.room_select').on('click.room_select',function(e){ if($(e.target).closest('.delete_room_item_btn').length)return; e.stopPropagation(); select_room_item($(this)); });
    interact(el).unset();
    interact(el).draggable({listeners:{
        start(event){
            let t = event.target;
            t.setAttribute('data-drag-x', parseFloat(t.getAttribute('data-raw-x')) || parseFloat(t.style.left) || 0);
            t.setAttribute('data-drag-y', parseFloat(t.getAttribute('data-raw-y')) || parseFloat(t.style.top) || 0);
        },
        move(event){
            let t = event.target;
            let raw_x = (parseFloat(t.getAttribute('data-drag-x')) || 0) + event.dx;
            let raw_y = (parseFloat(t.getAttribute('data-drag-y')) || 0) + event.dy;
            t.setAttribute('data-drag-x', raw_x);
            t.setAttribute('data-drag-y', raw_y);
            t.style.left = snap(raw_x) + 'px';
            t.style.top = snap(raw_y) + 'px';
        },
        end(event){
            let t = event.target;
            let x = snap(parseFloat(t.getAttribute('data-drag-x')) || parseFloat(t.style.left) || 0);
            let y = snap(parseFloat(t.getAttribute('data-drag-y')) || parseFloat(t.style.top) || 0);
            t.style.left = x + 'px';
            t.style.top = y + 'px';
            t.setAttribute('data-raw-x', x);
            t.setAttribute('data-raw-y', y);
            save_room_item(t);
        }
    }}).resizable({edges:{right:true,bottom:true,left:false,top:false},listeners:{
        move(event){
            let t = event.target;
            let type = String($(t).data('type') || '');
            let now_w = Math.max(room_grid, snap(event.rect.width));
            let now_h = Math.max(room_grid, snap(event.rect.height));

            if (type === 'wall') {
                t.style.width = now_w + 'px';
                t.style.height = now_h + 'px';
            } else if (type === 'window' || type === 'window_single' || type === 'window_double') {
                t.style.width = now_w + 'px';
                t.style.height = '15px';
            } else if (type === 'stairs') {
                t.style.width = now_w + 'px';
                t.style.height = now_h + 'px';
            } else {
                let size = Math.max(now_w, now_h);
                t.style.width = size + 'px';
                t.style.height = size + 'px';
            }
        },
        end(event){
            if(String($('#selected_room_item_id').val())===String($(event.target).data('id'))){
                $('#selected_room_item_width').val(Math.round($(event.target).outerWidth()));
                $('#selected_room_item_height').val(Math.round($(event.target).outerHeight()));
            }
            save_room_item(event.target);
        }
    }});
}
function select_room_item(item){ $('.room_item').removeClass('selected'); item.addClass('selected'); $('#room_item_empty').addClass('hidden'); $('#room_item_prop').removeClass('hidden'); $('#selected_room_item_id').val(item.data('id')); $('#selected_room_item_text').val($.trim(item.find('.room_item_text').text())); $('#selected_room_item_width').val(Math.round(item.outerWidth())); $('#selected_room_item_height').val(Math.round(item.outerHeight())); $('.room_item_rotate_btn').removeClass('active').filter('[data-value="'+(item.attr('data-rotate')||0)+'"]').addClass('active'); }
$('.room_item').each(function(){ bind_room_item(this); });
$(document).off('click.add_room_item').on('click.add_room_item','.add_room_item_btn',function(){ let type=$(this).data('type'); room_status('loading','Add中...'); $.post('pages/04_floor_design/create_room_item.php',{room_layer_id:$('#room_editor_box').data('room-layer-id'),item_type:type},function(res){ if(!res.ok){room_status('error',res.message||'Add失敗');return;} $('#room_canvas').append(res.data.html); let item=$('#room_item_'+res.data.id); bind_room_item(item); select_room_item(item); refresh_room_preview(); room_status('success','Added'); },'json').fail(function(xhr){room_status('error',xhr.responseText||'Add失敗');}); });
function open_room_confirm(text, ok_callback){
    $('#room_confirm_text').text(text || '確定Delete此物件？');
    $('#room_confirm_modal').removeClass('hidden');
    $('#room_confirm_ok').off('click.room_confirm_ok').on('click.room_confirm_ok', function(){
        $('#room_confirm_modal').addClass('hidden');
        if (typeof ok_callback === 'function') ok_callback();
    });
}
$(document).off('click.room_confirm_cancel').on('click.room_confirm_cancel','#room_confirm_cancel',function(){ $('#room_confirm_modal').addClass('hidden'); });
$(document).off('click.delete_room_item').on('click.delete_room_item','.delete_room_item_btn',function(e){ e.stopPropagation(); let id=$(this).data('id'); open_room_confirm('確定Delete此物件？', function(){ $.post('pages/04_floor_design/delete_room_item.php',{id:id},function(res){ if(!res.ok){room_status('error',res.message||'Delete失敗');return;} $('#room_item_'+id).remove(); $('#room_item_prop').addClass('hidden'); $('#room_item_empty').removeClass('hidden'); refresh_room_preview(); room_status('success','Deleted'); },'json'); }); });
$(document).off('click.room_item_rotate').on('click.room_item_rotate','.room_item_rotate_btn',function(){ let id=$('#selected_room_item_id').val(); if(!id)return; let v=Number($(this).data('value'))||0; $('.room_item_rotate_btn').removeClass('active'); $(this).addClass('active'); let item=$('#room_item_'+id); item.attr('data-rotate',v).css('transform','rotate('+v+'deg)'); save_room_item(item[0]); });
$(document).off('change.room_item_prop keyup.room_item_prop').on('change.room_item_prop keyup.room_item_prop','#selected_room_item_text,#selected_room_item_width,#selected_room_item_height',function(){ let id=$('#selected_room_item_id').val(); if(!id)return; let item=$('#room_item_'+id); item.find('.room_item_text').text($('#selected_room_item_text').val()); let type = String(item.data('type') || '');
let input_w = Math.max(room_grid, snap(Number($('#selected_room_item_width').val()) || item.outerWidth()));
let input_h = Math.max(room_grid, snap(Number($('#selected_room_item_height').val()) || item.outerHeight()));
if (type === 'window' || type === 'window_single' || type === 'window_double') {
    item.css({width:input_w+'px', height:'15px'});
    $('#selected_room_item_height').val(15);
} else if (type === 'wall' || type === 'stairs') {
    item.css({width:input_w+'px', height:input_h+'px'});
} else {
    let size = Math.max(input_w, input_h);
    item.css({width:size+'px', height:size+'px'});
    $('#selected_room_item_width').val(size);
    $('#selected_room_item_height').val(size);
} });
$(document).off('click.save_room_item_prop').on('click.save_room_item_prop','#save_room_item_prop_btn',function(){ let id=$('#selected_room_item_id').val(); if(!id)return; save_room_item($('#room_item_'+id)[0]); room_status('success','Saved'); });
})();
</script>
