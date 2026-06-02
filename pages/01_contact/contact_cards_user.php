<?php require_once __DIR__ . '/../../config.php'; init_schema();
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = 'SELECT * FROM ldap_contacts WHERE is_hidden = 0 AND (cn LIKE ? OR mail LIKE ? OR telephone_number LIKE ? OR department LIKE ? OR title LIKE ?) ORDER BY department, cn';
$key = '%' . $q . '%';
$stmt = db()->prepare($sql);
$stmt->execute([$key, $key, $key, $key, $key]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="space-y-3">
    <div class="bg-white rounded-2xl p-3 shadow-sm flex items-center gap-2">
        <input id="contact_q" value="<?= htmlspecialchars($q) ?>" class="flex-1 border rounded-xl px-3 py-2" placeholder="SearchName / Extension / Department">
        <button id="search_contact_btn" class="px-3 py-2 rounded-xl bg-slate-900 text-white">Search</button>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
        <?php foreach ($rows as $row): ?>
        <div class="contact_card bg-white rounded-2xl p-3 shadow-sm border border-slate-100" data-dn="<?= htmlspecialchars($row['ldap_dn'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="min-w-0">
                <div class="contact_cn text-lg font-bold truncate"><?= htmlspecialchars($row['cn'] ?: 'Unnamed') ?></div>
                <div class="text-sm text-slate-500 truncate"><span class="contact_department"><?= htmlspecialchars($row['department']) ?></span> <span class="contact_title"><?= htmlspecialchars($row['title']) ?></span></div>
            </div>
            <div class="mt-3 text-sm space-y-1">
                <div>Extension：<span class="contact_phone"><?= htmlspecialchars($row['telephone_number']) ?></span></div>
                <div>Email：<span class="contact_mail"><?= htmlspecialchars($row['mail']) ?></span></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<script>
$('#search_contact_btn').on('click', function(){
    $('#page_contact_cards').load('pages/01_contact/contact_cards_user.php?q=' + encodeURIComponent($('#contact_q').val())).hide().fadeIn(500);
});
</script>
