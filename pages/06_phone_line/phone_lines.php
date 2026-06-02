<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
if (!is_admin()) { echo '<div class="bg-white rounded-2xl p-4">無權限</div>'; exit; }
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$key = '%' . $q . '%';
$stmt = db()->prepare('SELECT pcl.*, person.contact_names
FROM phone_card_lines pcl
LEFT JOIN (
    SELECT telephone_number, group_concat(cn, " / ") AS contact_names
    FROM ldap_contacts
    WHERE IFNULL(telephone_number, "") <> "" AND IFNULL(is_hidden, 0) = 0
    GROUP BY telephone_number
) person ON person.telephone_number = pcl.extension_no
WHERE IFNULL(pcl.phone_card_name, "") LIKE ?
   OR IFNULL(pcl.line_code, "") LIKE ?
   OR IFNULL(pcl.extension_no, "") LIKE ?
   OR IFNULL(pcl.phone_location, "") LIKE ?
   OR IFNULL(pcl.note, "") LIKE ?
   OR IFNULL(pcl.note2, "") LIKE ?
   OR IFNULL(pcl.note3, "") LIKE ?
   OR IFNULL(person.contact_names, "") LIKE ?
ORDER BY pcl.phone_card_name, pcl.line_code, pcl.id
LIMIT 300');
$stmt->execute([$key, $key, $key, $key, $key, $key, $key, $key]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="space-y-3">
    <div class="bg-white rounded-2xl p-3 shadow-sm border border-sky-100 flex items-center gap-2">
        <div class="font-bold shrink-0 text-slate-800">Line Code管理</div>
        <input id="phone_line_q" value="<?= htmlspecialchars($q) ?>" class="flex-1 border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/40 focus:outline-none focus:ring-2 focus:ring-sky-200" placeholder="SearchPhone Card / 線位 / Extension / Location / Note">
        <button id="search_phone_line_btn" class="px-3 py-2 rounded-xl bg-sky-600 text-white shadow-sm">Search</button>
        <a href="pages/06_phone_line/export_csv.php" class="px-3 py-2 rounded-xl bg-emerald-600 text-white shadow-sm">Export CSV</a>
    </div>

    <div id="phone_line_status" class="hidden rounded-xl border border-sky-100 bg-sky-50 text-sky-700 px-3 py-2 text-sm min-h-[38px]"></div>

    <form id="phone_line_form" class="bg-white rounded-2xl p-3 shadow-sm border border-sky-100 grid grid-cols-12 gap-2 text-sm overflow-x-auto">
        <input type="hidden" name="id" id="phone_line_id" value="">
        <input name="phone_card_name" id="phone_card_name" class="col-span-3 min-w-[120px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Phone Card">
        <input name="line_code" id="line_code" class="col-span-3 min-w-[120px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Line Code(V)">
        <input name="extension_no" id="extension_no" class="col-span-3 min-w-[110px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Extension(P)">
        <input name="has_phone" id="has_phone" class="col-span-3 min-w-[100px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Has Phone">

        <input name="phone_location" id="phone_location" class="col-span-3 min-w-[130px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Phone Location">
        <input name="note" id="phone_note" class="col-span-2 min-w-[100px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Note">
        <input name="note2" id="phone_note2" class="col-span-2 min-w-[100px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Note 2">
        <input name="note3" id="phone_note3" class="col-span-2 min-w-[100px] border border-sky-100 rounded-xl px-3 py-2" placeholder="Note 3">
        <div class="col-span-3 min-w-[150px] flex justify-end gap-2">
            <button type="button" id="phone_line_clear_btn" class="px-4 py-2 rounded-xl border border-sky-100">清空</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white">Save</button>
        </div>
    </form>

    <div class="bg-white rounded-2xl shadow-sm border border-sky-100 overflow-hidden">
        <div class="grid grid-cols-[1fr_90px_90px_80px_1.1fr_1fr_1.2fr_120px] gap-2 px-3 py-2 text-xs font-bold text-slate-500 border-b bg-slate-50">
            <div>Phone Card</div>
            <div>線位</div>
            <div>Extension</div>
            <div>話機</div>
            <div>Location</div>
            <div>Name</div>
            <div>Note</div>
            <div class="text-right">操作</div>
        </div>
        <div class="divide-y">
            <?php foreach ($rows as $row): ?>
            <div class="phone_line_row grid grid-cols-[1fr_90px_90px_80px_1.1fr_1fr_1.2fr_120px] gap-2 px-3 py-2 items-center text-sm"
                data-id="<?= (int)$row['id'] ?>"
                data-phone_card_name="<?= htmlspecialchars($row['phone_card_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-line_code="<?= htmlspecialchars($row['line_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-extension_no="<?= htmlspecialchars($row['extension_no'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-has_phone="<?= htmlspecialchars($row['has_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-phone_location="<?= htmlspecialchars($row['phone_location'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-note="<?= htmlspecialchars($row['note'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-note2="<?= htmlspecialchars($row['note2'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                data-note3="<?= htmlspecialchars($row['note3'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div class="truncate"><?= htmlspecialchars($row['phone_card_name'] ?? '') ?></div>
                <div class="truncate font-mono text-xs"><?= htmlspecialchars($row['line_code'] ?? '') ?></div>
                <div class="truncate font-bold"><?= htmlspecialchars($row['extension_no'] ?? '') ?></div>
                <div class="truncate"><?= htmlspecialchars($row['has_phone'] ?? '') ?></div>
                <div class="truncate"><?= htmlspecialchars($row['phone_location'] ?? '') ?></div>
                <div class="truncate text-xs text-slate-700"><?= htmlspecialchars($row['contact_names'] ?? '') ?></div>
                <div class="truncate text-xs text-slate-500"><?= htmlspecialchars(trim(($row['note'] ?? '') . ' ' . ($row['note2'] ?? '') . ' ' . ($row['note3'] ?? ''))) ?></div>
                <div class="text-right flex justify-end gap-2">
                    <button class="edit_phone_line_btn px-3 py-1.5 rounded-xl border border-sky-100 hover:bg-sky-50" type="button">修改</button>
                    <button class="delete_phone_line_btn px-3 py-1.5 rounded-xl bg-red-50 text-red-700" type="button">Delete</button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
            <div class="px-3 py-6 text-sm text-slate-500">查無資料</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function show_phone_line_status(type, msg) {
    let box = $('#phone_line_status');
    box.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200 bg-sky-50 text-sky-700 border-sky-100');
    if (type === 'success') box.addClass('bg-green-50 text-green-700 border-green-200');
    else if (type === 'loading') box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    else box.addClass('bg-red-50 text-red-700 border-red-200');
    box.text(msg).show();
}
function reload_phone_lines() {
    $('#page_phone_lines').load('pages/06_phone_line/phone_lines.php?q=' + encodeURIComponent($('#phone_line_q').val())).hide().fadeIn(300);
}
$('#search_phone_line_btn').on('click', reload_phone_lines);
$('#phone_line_q').on('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); reload_phone_lines(); } });
$('#phone_line_clear_btn').on('click', function(){
    $('#phone_line_form')[0].reset();
    $('#phone_line_id').val('');
});
$('.edit_phone_line_btn').on('click', function(){
    let row = $(this).closest('.phone_line_row');
    $('#phone_line_id').val(row.data('id') || '');
    $('#phone_card_name').val(row.data('phone_card_name') || '');
    $('#line_code').val(row.data('line_code') || '');
    $('#extension_no').val(row.data('extension_no') || '');
    $('#has_phone').val(row.data('has_phone') || '');
    $('#phone_location').val(row.data('phone_location') || '');
    $('#phone_note').val(row.data('note') || '');
    $('#phone_note2').val(row.data('note2') || '');
    $('#phone_note3').val(row.data('note3') || '');
    show_phone_line_status('loading', '已帶入資料，修改後按Save。');
});
$('#phone_line_form').on('submit', function(e){
    e.preventDefault();
    show_phone_line_status('loading', 'Saving...');
    $.post('pages/06_phone_line/save_phone_line.php', $(this).serialize(), function(res){
        if (!res.ok) { show_phone_line_status('error', res.message || 'Save失敗'); return; }
        show_phone_line_status('success', res.message || 'Saved');
        setTimeout(reload_phone_lines, 400);
    }, 'json').fail(function(xhr){ show_phone_line_status('error', xhr.responseText || 'Save失敗'); });
});
$('.delete_phone_line_btn').on('click', function(){
    let row = $(this).closest('.phone_line_row');
    if (!confirm('確定Delete這筆線位資料？')) return;
    show_phone_line_status('loading', 'Delete中...');
    $.post('pages/06_phone_line/delete_phone_line.php', { id: row.data('id') }, function(res){
        if (!res.ok) { show_phone_line_status('error', res.message || 'Delete失敗'); return; }
        show_phone_line_status('success', res.message || 'Deleted');
        row.fadeOut(200, function(){ $(this).remove(); });
    }, 'json').fail(function(xhr){ show_phone_line_status('error', xhr.responseText || 'Delete失敗'); });
});
</script>
