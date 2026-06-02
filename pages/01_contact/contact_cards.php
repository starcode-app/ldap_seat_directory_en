<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema();
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = 'SELECT lc.*, pcl.line_codes FROM ldap_contacts lc LEFT JOIN (SELECT extension_no, group_concat(line_code, "/") AS line_codes FROM phone_card_lines WHERE IFNULL(line_code, "") <> "" GROUP BY extension_no) pcl ON pcl.extension_no = lc.telephone_number WHERE lc.is_hidden = 0 AND (lc.cn LIKE ? OR lc.mail LIKE ? OR lc.telephone_number LIKE ? OR lc.department LIKE ? OR lc.title LIKE ?) ORDER BY lc.department, lc.cn';
$key = '%' . $q . '%';
$stmt = db()->prepare($sql);
$stmt->execute([$key, $key, $key, $key, $key]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="space-y-3">
    <div class="bg-white rounded-2xl p-3 shadow-sm flex items-center gap-2">
        <input id="contact_q" value="<?= htmlspecialchars($q) ?>" class="flex-1 border rounded-xl px-3 py-2" placeholder="SearchName / Extension / Department">
        <button id="search_contact_btn" class="px-3 py-2 rounded-xl bg-slate-900 text-white">Search</button>
        <button id="sync_ldap_btn" class="px-3 py-2 rounded-xl bg-blue-600 text-white">Sync LDAP</button>
        <a href="pages/01_contact/export_csv.php" class="px-3 py-2 rounded-xl bg-emerald-600 text-white">Export CSV</a>
    </div>
    <div id="contact_page_status" class="hidden rounded-xl border px-3 py-2 text-sm"></div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
        <?php foreach ($rows as $row): ?>
        <div class="contact_card bg-white rounded-2xl p-3 shadow-sm border border-slate-100" data-dn="<?= htmlspecialchars($row['ldap_dn'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="flex justify-between gap-2">
                <div class="min-w-0">
                    <div class="contact_cn text-lg font-bold truncate"><?= htmlspecialchars($row['cn'] ?: 'Unnamed') ?></div>
                    <div class="text-sm text-slate-500 truncate"><span class="contact_department"><?= htmlspecialchars($row['department']) ?></span> <span class="contact_title"><?= htmlspecialchars($row['title']) ?></span></div>
                </div>
                <div class="flex gap-1 shrink-0">
                    <button class="edit_contact_btn text-sm px-3 py-2 rounded-xl bg-slate-900 text-white" data-dn="<?= htmlspecialchars($row['ldap_dn']) ?>">修改</button>
                </div>
            </div>
            <div class="mt-3 text-sm space-y-1">
                <div>Extension：<span class="contact_phone"><?= htmlspecialchars(format_extension_with_line($row['telephone_number'], $row['line_codes'] ?? '')) ?></span></div>
                <div>Email：<span class="contact_mail"><?= htmlspecialchars($row['mail']) ?></span></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
$('#search_contact_btn').on('click', function(){
    $('#page_contact_cards').load('pages/01_contact/contact_cards.php?q=' + encodeURIComponent($('#contact_q').val())).hide().fadeIn(500);
});
$('#sync_ldap_btn').on('click', function(){
    let btn = $(this);
    btn.prop('disabled', true).addClass('opacity-50').text('同步中...');
    $.post('pages/07_ldap/sync_ldap.php', {}, function(res){
        $('#page_contact_cards').load('pages/01_contact/contact_cards.php').hide().fadeIn(500);
    }, 'json').always(function(){
        btn.prop('disabled', false).removeClass('opacity-50').text('Sync LDAP');
    });
});
</script>
