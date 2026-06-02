<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
$id = (int)post('id');
$stmt = db()->prepare('SELECT * FROM floor_objects WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) { echo '找不到物件'; exit; }
$bg_colors = ['#ffffff','#fef3c7','#dcfce7','#dbeafe','#fce7f3','#ede9fe','#e0f2fe','#fee2e2','#f1f5f9','#ecfccb'];
$border_colors = ['#cbd5e1','#60a5fa','#4ade80','#facc15','#f472b6','#a78bfa','#f87171','#fb923c','#22d3ee','#111827'];
$is_seat = $row['object_type'] === 'seat';
$panel_title = $is_seat ? 'Seat Card' : 'General Card';
function color_buttons($name, $colors, $current, $allow_none = false) {
    echo '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($current) . '">';
    echo '<div class="grid grid-cols-5 gap-2 mt-1">';
    if ($allow_none) {
        $active = (strtolower((string)$current) === 'none' || (string)$current === '') ? ' active' : '';
        echo '<button type="button" class="color_pick_btn' . $active . ' h-8 rounded-lg border bg-white text-xs font-semibold text-slate-600" data-target="' . htmlspecialchars($name) . '" data-color="none">無</button>';
    }
    foreach ($colors as $c) {
        $active = strtolower((string)$current) === strtolower($c) ? ' active' : '';
        echo '<button type="button" class="color_pick_btn' . $active . ' w-8 h-8 rounded-lg border" data-target="' . htmlspecialchars($name) . '" data-color="' . htmlspecialchars($c) . '" style="background:' . htmlspecialchars($c) . '"></button>';
    }
    echo '</div>';
}

function option_buttons($name, $options, $current) {
    echo '<input type="hidden" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars((string)$current) . '">';
    echo '<div class="flex flex-wrap gap-2 mt-1">';
    foreach ($options as $value => $label) {
        $active = (string)$current === (string)$value ? ' active' : '';
        echo '<button type="button" class="option_pick_btn' . $active . ' px-3 py-1.5 rounded-lg border bg-white text-sm" data-target="' . htmlspecialchars($name) . '" data-value="' . htmlspecialchars((string)$value) . '">' . htmlspecialchars($label) . '</button>';
    }
    echo '</div>';
}
$align_options = ['left'=>'左','center'=>'中','right'=>'右'];
$font_size_options = ['10'=>'10','11'=>'11','12'=>'12','13'=>'13','14'=>'14','16'=>'16','18'=>'18'];
$rotate_options = ['0'=>'0','90'=>'90','180'=>'180','270'=>'270'];
$weight_options = ['normal'=>'正常','bold'=>'粗體'];
$padding_options = ['0'=>'0','1'=>'1','2'=>'2','3'=>'3','4'=>'4','6'=>'6','8'=>'8'];
?>
<form id="object_prop_form" class="ajax_form space-y-3" action="pages/03_floor_edit/update_object.php" method="post">
    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
    <div class="flex items-center justify-between border-b pb-2">
        <div class="font-bold text-base"><?= htmlspecialchars($panel_title) ?></div>
        <div class="text-xs text-slate-400">ID：<?= (int)$row['id'] ?></div>
    </div>
    <div class="form_status hidden rounded-xl border px-4 py-3 text-sm"></div>

    <?php if ($is_seat): ?>
    <input type="hidden" name="ldap_dn" value="<?= htmlspecialchars($row['ldap_dn']) ?>">
    <button type="button" class="bind_contact_btn w-full px-4 py-2 rounded-xl bg-blue-600 text-white" data-id="<?= (int)$row['id'] ?>">Bind Contact</button>
    <label class="block text-sm">卡片Note
        <input name="text" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars($row['text']) ?>" placeholder="沒資料就不顯示">
    </label>
    <?php else: ?>
    <label class="block text-sm">Text內容
        <input name="text" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars($row['text']) ?>">
    </label>
    <input type="hidden" name="ldap_dn" value="">
    <?php endif; ?>

    <div>
        <div class="text-sm">背景色</div>
        <?php color_buttons('bg_color', $bg_colors, $row['bg_color'] ?: '#ffffff'); ?>
    </div>
    <div>
        <div class="text-sm">邊框色</div>
        <?php color_buttons('border_color', $border_colors, $row['border_color'] ?: '#cbd5e1', true); ?>
    </div>
    <div class="border-t pt-3 space-y-3">
        <div class="text-sm font-semibold">Text樣式</div>
        <div>
            <div class="text-sm">對齊</div>
            <?php option_buttons('text_align', $align_options, $row['text_align'] ?: 'center'); ?>
        </div>
        <div>
            <div class="text-sm">字級</div>
            <?php option_buttons('font_size', $font_size_options, (string)($row['font_size'] ?: 16)); ?>
        </div>
        <div>
            <div class="text-sm">Text方向</div>
            <?php option_buttons('text_rotate', $rotate_options, (string)($row['text_rotate'] ?? 0)); ?>
        </div>
        <div>
            <div class="text-sm">粗細</div>
            <?php option_buttons('font_weight', $weight_options, $row['font_weight'] ?: 'normal'); ?>
        </div>
        <div>
            <div class="text-sm">Text內距</div>
            <?php option_buttons('text_padding', $padding_options, (string)($row['text_padding'] ?? 4)); ?>
        </div>
    </div>
    <div class="flex gap-2 pt-1">
        <button class="submit_btn px-4 py-2 rounded-xl bg-slate-900 text-white">Save</button>
        <button type="button" class="delete_object_btn px-4 py-2 rounded-xl bg-red-600 text-white" data-id="<?= (int)$row['id'] ?>">Delete</button>
    </div>
</form>
<script>
$('.color_pick_btn').on('click', function(){
    let btn = $(this);
    let target = btn.data('target');
    $('input[name="' + target + '"]').val(btn.data('color'));
    btn.closest('.grid').find('.color_pick_btn').removeClass('active');
    btn.addClass('active');
});
$('.option_pick_btn').on('click', function(){
    let btn = $(this);
    let target = btn.data('target');
    $('input[name="' + target + '"]').val(btn.data('value'));
    btn.closest('div').find('.option_pick_btn').removeClass('active');
    btn.addClass('active');
});
$('.delete_object_btn').on('click', function(){
    let id = $(this).data('id');
    $.post('pages/03_floor_edit/delete_object.php', { id: id }, function(res){
        if (!res.ok) {
            $('#object_prop_form .form_status').removeClass('hidden').addClass('bg-red-50 text-red-700 border-red-200').text(res.message || 'Delete失敗').show();
            return;
        }
        $('#floor_object_' + id).fadeOut(200, function(){ $(this).remove(); });
        $('#prop_panel').html('<div class="font-bold mb-3">卡片資料</div><div class="text-sm text-slate-500">Deleted</div>');
    }, 'json');
});
</script>
