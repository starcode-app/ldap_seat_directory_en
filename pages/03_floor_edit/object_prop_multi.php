<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
$ids_raw = trim((string)post('ids'));
$ids = array_values(array_filter(array_map('intval', explode(',', $ids_raw)), function($v){ return $v > 0; }));
$count = count($ids);
if ($count <= 0) { echo '<div class="font-bold mb-2">卡片資料</div><div class="text-sm text-slate-500">請點選畫布上的卡片</div>'; exit; }
$bg_colors = ['#ffffff','#fef3c7','#dcfce7','#dbeafe','#fce7f3','#ede9fe','#e0f2fe','#fee2e2','#f1f5f9','#ecfccb'];
$border_colors = ['#cbd5e1','#60a5fa','#4ade80','#facc15','#f472b6','#a78bfa','#f87171','#fb923c','#22d3ee','#111827'];
function multi_color_buttons($name, $colors, $allow_none = false) {
    echo '<input type="hidden" name="' . htmlspecialchars($name) . '" value="">';
    echo '<div class="grid grid-cols-5 gap-2 mt-1">';
    if ($allow_none) {
        echo '<button type="button" class="multi_color_pick_btn h-8 rounded-lg border bg-white text-xs font-semibold text-slate-600" data-target="' . htmlspecialchars($name) . '" data-color="none">無</button>';
    }
    foreach ($colors as $c) {
        echo '<button type="button" class="multi_color_pick_btn w-8 h-8 rounded-lg border" data-target="' . htmlspecialchars($name) . '" data-color="' . htmlspecialchars($c) . '" style="background:' . htmlspecialchars($c) . '"></button>';
    }
    echo '</div>';
}
function multi_option_buttons($name, $options) {
    echo '<input type="hidden" name="' . htmlspecialchars($name) . '" value="">';
    echo '<div class="flex flex-wrap gap-2 mt-1">';
    foreach ($options as $value => $label) {
        echo '<button type="button" class="multi_option_pick_btn px-3 py-1.5 rounded-lg border bg-white text-sm" data-target="' . htmlspecialchars($name) . '" data-value="' . htmlspecialchars((string)$value) . '">' . htmlspecialchars($label) . '</button>';
    }
    echo '</div>';
}
$align_options = ['left'=>'左','center'=>'中','right'=>'右'];
$font_size_options = ['10'=>'10','11'=>'11','12'=>'12','13'=>'13','14'=>'14','16'=>'16','18'=>'18'];
$rotate_options = ['0'=>'0','90'=>'90','180'=>'180','270'=>'270'];
$weight_options = ['normal'=>'正常','bold'=>'粗體'];
$padding_options = ['0'=>'0','1'=>'1','2'=>'2','3'=>'3','4'=>'4','6'=>'6','8'=>'8'];
?>
<form id="object_multi_prop_form" class="space-y-3">
    <input type="hidden" name="ids" value="<?= htmlspecialchars(implode(',', $ids)) ?>">
    <div class="flex items-center justify-between border-b pb-2">
        <div class="font-bold text-base">已選取 <?= (int)$count ?> 張</div>
        <div class="text-xs text-slate-400">批次樣式</div>
    </div>
    <div class="form_status hidden rounded-xl border px-4 py-3 text-sm"></div>

    <div>
        <div class="text-sm">背景色</div>
        <?php multi_color_buttons('bg_color', $bg_colors); ?>
    </div>
    <div>
        <div class="text-sm">邊框色</div>
        <?php multi_color_buttons('border_color', $border_colors, true); ?>
    </div>
    <div class="border-t pt-3 space-y-3">
        <div class="text-sm font-semibold">Text樣式</div>
        <div><div class="text-sm">對齊</div><?php multi_option_buttons('text_align', $align_options); ?></div>
        <div><div class="text-sm">字級</div><?php multi_option_buttons('font_size', $font_size_options); ?></div>
        <div><div class="text-sm">Text方向</div><?php multi_option_buttons('text_rotate', $rotate_options); ?></div>
        <div><div class="text-sm">粗細</div><?php multi_option_buttons('font_weight', $weight_options); ?></div>
        <div><div class="text-sm">Text內距</div><?php multi_option_buttons('text_padding', $padding_options); ?></div>
    </div>
    <div class="flex gap-2 pt-1">
        <button class="submit_btn px-4 py-2 rounded-xl bg-slate-900 text-white">套用</button>
        <button type="button" id="clear_multi_select_btn" class="px-4 py-2 rounded-xl border">Cancel選取</button>
    </div>
</form>
<script>
$('.multi_color_pick_btn').off('click').on('click', function(){
    let btn = $(this);
    let target = btn.data('target');
    $('input[name="' + target + '"]').val(btn.data('color'));
    btn.closest('.grid').find('.multi_color_pick_btn').removeClass('active');
    btn.addClass('active');
});
$('.multi_option_pick_btn').off('click').on('click', function(){
    let btn = $(this);
    let target = btn.data('target');
    $('input[name="' + target + '"]').val(btn.data('value'));
    btn.closest('div').find('.multi_option_pick_btn').removeClass('active');
    btn.addClass('active');
});
$('#clear_multi_select_btn').off('click').on('click', function(){
    if (typeof clear_selection === 'function') {
        clear_selection();
    }
    $('#prop_panel').html('<div class="font-bold mb-2">卡片資料</div><div class="text-sm text-slate-500">請點選畫布上的卡片</div>');
});
$('#object_multi_prop_form').off('submit').on('submit', function(e){
    e.preventDefault();
    let form = $(this);
    let btn = form.find('.submit_btn');
    let status = form.find('.form_status');
    status.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200')
        .addClass('bg-yellow-50 text-yellow-700 border-yellow-200')
        .text('Processing, please wait...').show();
    btn.prop('disabled', true).addClass('opacity-50 cursor-not-allowed');

    $.ajax({
        url: 'pages/03_floor_edit/update_objects_style.php',
        method: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(res){
            if (!res.ok) {
                status.removeClass('bg-yellow-50 text-yellow-700 border-yellow-200 bg-green-50 text-green-700 border-green-200')
                    .addClass('bg-red-50 text-red-700 border-red-200')
                    .text(res.message || 'Operation failed');
                btn.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
                return;
            }
            let data = res.data || {};
            let selected = $('.edit_item.selected');
            if (data.bg_color) selected.css('background', data.bg_color);
            if (data.border_color) {
                if (data.border_color === 'none') {
                    selected.addClass('no_border').css('border', '0');
                } else {
                    selected.removeClass('no_border').css('border', '2px solid ' + data.border_color);
                }
            }
            if (data.font_size) selected.css('font-size', data.font_size + 'px');
            if (data.text_align) selected.find('.item_label').css('text-align', data.text_align);
            if (data.text_rotate !== '' && data.text_rotate !== null && data.text_rotate !== undefined) selected.find('.item_label').css('--text-rotate', data.text_rotate + 'deg');
            if (data.font_weight) selected.find('.item_label').css('font-weight', data.font_weight);
            if (data.text_padding !== '' && data.text_padding !== null && data.text_padding !== undefined) selected.find('.item_label').css('padding', data.text_padding + 'px');

            status.removeClass('bg-yellow-50 text-yellow-700 border-yellow-200 bg-red-50 text-red-700 border-red-200')
                .addClass('bg-green-50 text-green-700 border-green-200')
                .text(res.message || '已套用');
            btn.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
        },
        error: function(xhr){
            status.removeClass('bg-yellow-50 text-yellow-700 border-yellow-200 bg-green-50 text-green-700 border-green-200')
                .addClass('bg-red-50 text-red-700 border-red-200')
                .text(xhr.responseText || 'An error occurred');
            btn.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
        }
    });
});
</script>
