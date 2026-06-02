<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$key = '%' . $q . '%';
$sql = 'SELECT lc.*, pcl.line_codes FROM ldap_contacts lc LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE lc.cn LIKE ? OR lc.uid LIKE ? OR lc.mail LIKE ? OR lc.telephone_number LIKE ? OR lc.department LIKE ? OR lc.title LIKE ? ORDER BY lc.is_hidden DESC, lc.department, lc.cn';
$stmt = db()->prepare($sql);
$stmt->execute([$key, $key, $key, $key, $key, $key]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="space-y-3">
    <div class="bg-white rounded-2xl p-3 shadow-sm border border-sky-100 flex items-center gap-2">
        <div class="font-bold shrink-0 text-slate-800">DirectoryVisibility</div>
        <input id="hidden_contact_q" value="<?= htmlspecialchars($q) ?>" class="flex-1 border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/40 focus:outline-none focus:ring-2 focus:ring-sky-200" placeholder="SearchName / Account / Extension / Department">
        <button id="search_hidden_contact_btn" class="px-3 py-2 rounded-xl bg-sky-600 text-white shadow-sm">Search</button>
    </div>
    <div id="hidden_contact_status" class="hidden rounded-xl border border-sky-100 bg-sky-50 text-sky-700 px-3 py-2 text-sm min-h-[38px]"></div>
    <div class="bg-white rounded-2xl shadow-sm border border-sky-100 overflow-hidden">
        <div class="grid grid-cols-[1.2fr_1fr_1fr_90px_170px] gap-2 px-3 py-2 text-xs font-bold text-slate-500 border-b bg-slate-50">
            <div>Name / Account</div>
            <div>Extension / Email</div>
            <div>Department / Title</div>
            <div>狀態</div>
            <div class="text-right">操作</div>
        </div>
        <div class="divide-y">
            <?php foreach ($rows as $row): ?>
            <?php $is_hidden = (int)($row['is_hidden'] ?? 0) === 1; ?>
            <div class="hidden_contact_row grid grid-cols-[1.2fr_1fr_1fr_90px_170px] gap-2 px-3 py-2 items-center text-sm" data-dn="<?= htmlspecialchars($row['ldap_dn'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="min-w-0">
                    <div class="hidden_cn font-bold truncate"><?= htmlspecialchars($row['cn'] ?: 'Unnamed') ?></div>
                    <div class="text-xs text-slate-500 truncate"><?= htmlspecialchars($row['uid']) ?></div>
                </div>
                <div class="min-w-0">
                    <div class="hidden_phone truncate"><?= htmlspecialchars(format_extension_with_line($row['telephone_number'], $row['line_codes'] ?? '')) ?></div>
                    <div class="hidden_mail text-xs text-slate-500 truncate"><?= htmlspecialchars($row['mail']) ?></div>
                </div>
                <div class="min-w-0">
                    <div class="hidden_department truncate"><?= htmlspecialchars($row['department']) ?></div>
                    <div class="hidden_title text-xs text-slate-500 truncate"><?= htmlspecialchars($row['title']) ?></div>
                </div>
                <div class="contact_hidden_label">
                    <?php if ($is_hidden): ?>
                    <span class="rounded-full bg-amber-50 text-amber-700 px-2 py-1 text-xs">隱藏</span>
                    <?php else: ?>
                    <span class="rounded-full bg-green-50 text-green-700 px-2 py-1 text-xs">顯示</span>
                    <?php endif; ?>
                </div>
                <div class="text-right flex justify-end gap-2">
                    <button class="edit_contact_btn px-3 py-1.5 rounded-xl text-sm bg-white border border-sky-100 text-slate-700 hover:bg-sky-50" data-dn="<?= htmlspecialchars($row['ldap_dn'], ENT_QUOTES, 'UTF-8') ?>">
                        修改
                    </button>
                    <button class="toggle_hidden_contact_btn px-3 py-1.5 rounded-xl text-sm <?= $is_hidden ? 'bg-green-600 text-white' : 'bg-amber-500 text-white' ?>" data-hidden="<?= $is_hidden ? 0 : 1 ?>">
                        <?= $is_hidden ? '改顯示' : '改隱藏' ?>
                    </button>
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
function show_hidden_contact_status(type, msg) {
    let box = $('#hidden_contact_status');
    box.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200 bg-sky-50 text-sky-700 border-sky-100');
    if (type === 'success') box.addClass('bg-green-50 text-green-700 border-green-200');
    else if (type === 'loading') box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    else box.addClass('bg-red-50 text-red-700 border-red-200');
    box.text(msg).removeClass('hidden').show();
}
$('#search_hidden_contact_btn').on('click', function(){
    $('#page_hidden_contacts').load('pages/05_hidden/hidden_contacts.php?q=' + encodeURIComponent($('#hidden_contact_q').val())).hide().fadeIn(500);
});
$('#hidden_contact_q').on('keydown', function(e){
    if (e.key === 'Enter') {
        e.preventDefault();
        $('#search_hidden_contact_btn').trigger('click');
    }
});
$('.toggle_hidden_contact_btn').on('click', function(){
    let btn = $(this);
    let row = btn.closest('.hidden_contact_row');
    let ldap_dn = row.data('dn');
    let is_hidden = btn.data('hidden');
    btn.prop('disabled', true).addClass('opacity-50');
    show_hidden_contact_status('loading', 'Processing...');
    $.post('pages/05_hidden/set_contact_hidden.php', { ldap_dn: ldap_dn, is_hidden: is_hidden }, function(res){
        if (!res.ok) {
            show_hidden_contact_status('error', res.message || 'Operation failed');
            return;
        }
        show_hidden_contact_status('success', res.message || '已更新');
        if (Number(is_hidden) === 1) {
            row.find('.contact_hidden_label').html('<span class="rounded-full bg-amber-50 text-amber-700 px-2 py-1 text-xs">隱藏</span>');
            btn.data('hidden', 0).removeClass('bg-amber-500').addClass('bg-green-600').text('改顯示');
        } else {
            row.find('.contact_hidden_label').html('<span class="rounded-full bg-green-50 text-green-700 px-2 py-1 text-xs">顯示</span>');
            btn.data('hidden', 1).removeClass('bg-green-600').addClass('bg-amber-500').text('改隱藏');
        }
    }, 'json').fail(function(xhr){
        show_hidden_contact_status('error', xhr.responseText || 'Operation failed');
    }).always(function(){
        btn.prop('disabled', false).removeClass('opacity-50');
    });
});
</script>
