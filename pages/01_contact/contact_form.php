<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();

$ldap_dn = post('ldap_dn');
$stmt = db()->prepare('SELECT * FROM ldap_contacts WHERE ldap_dn = ? LIMIT 1');
$stmt->execute([$ldap_dn]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo '<div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">找不到資料</div>';
    exit;
}
?>
<form class="ajax_form space-y-2" action="pages/01_contact/update_contact.php" method="post" data-stay-page="1">
    <input type="hidden" name="ldap_dn" value="<?= htmlspecialchars($row['ldap_dn'], ENT_QUOTES, 'UTF-8') ?>">

    <label class="block text-sm">Name
        <input name="cn" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/30 focus:outline-none focus:ring-2 focus:ring-sky-200" value="<?= htmlspecialchars($row['cn'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </label>

    <label class="block text-sm">Email
        <input name="mail" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/30 focus:outline-none focus:ring-2 focus:ring-sky-200" value="<?= htmlspecialchars($row['mail'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </label>

    <label class="block text-sm">電話 / Extension
        <input name="telephone_number" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/30 focus:outline-none focus:ring-2 focus:ring-sky-200" value="<?= htmlspecialchars($row['telephone_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </label>

    <label class="block text-sm">Department
        <input name="department" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/30 focus:outline-none focus:ring-2 focus:ring-sky-200" value="<?= htmlspecialchars($row['department'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </label>

    <label class="block text-sm">Title
        <input name="title" class="mt-1 w-full border border-sky-100 rounded-xl px-3 py-2 bg-sky-50/30 focus:outline-none focus:ring-2 focus:ring-sky-200" value="<?= htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    </label>

    <div class="form_status hidden rounded-xl border px-4 py-3 text-sm"></div>

    <div class="flex justify-end gap-2 pt-2">
        <button type="button" id="modal_close_btn" class="px-4 py-2 rounded-xl border bg-white text-slate-700">Cancel</button>
        <button type="submit" class="submit_btn px-4 py-2 rounded-xl bg-sky-600 text-white shadow-sm">Save並回寫 LDAP</button>
    </div>
</form>
