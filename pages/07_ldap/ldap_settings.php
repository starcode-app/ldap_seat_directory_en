<?php require_once __DIR__ . '/../../config.php'; require_admin(); init_schema(); ?>
<div class="ldap_settings_box bg-white rounded-2xl p-5 shadow-sm">
    <h2 class="text-xl font-bold mb-4">LDAP Connection Settings</h2>
    <form class="ajax_form grid grid-cols-12 gap-4" action="pages/07_ldap/save_settings.php" method="post" data-reload="pages/07_ldap/ldap_settings.php">
        <label class="col-span-8 text-sm">LDAP Host
            <input name="ldap_host" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('ldap_host')) ?>">
        </label>
        <label class="col-span-4 text-sm">Port
            <input name="ldap_port" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('ldap_port','389')) ?>">
        </label>
        <label class="col-span-6 border rounded-xl p-3"><input type="checkbox" name="use_ldaps" value="1" <?= get_setting('use_ldaps')==='1'?'checked':'' ?>> Use LDAPS</label>
        <label class="col-span-6 border rounded-xl p-3"><input type="checkbox" name="use_starttls" value="1" <?= get_setting('use_starttls')==='1'?'checked':'' ?>> Use StartTLS</label>
        <label class="col-span-12 text-sm">Bind DN
            <input name="bind_dn" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('bind_dn')) ?>">
        </label>
        <label class="col-span-12 text-sm">Bind Password
            <input type="password" name="bind_password" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('bind_password')) ?>">
        </label>
        <label class="col-span-12 text-sm">Base DN
            <input name="base_dn" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('base_dn')) ?>">
        </label>
        <label class="col-span-12 text-sm">Search Filter
            <input name="search_filter" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('search_filter','(objectClass=person)')) ?>">
        </label>
        <label class="col-span-2 text-sm">UID Field<input name="uid_attr" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('uid_attr','uid')) ?>"></label>
        <label class="col-span-2 text-sm">Name Field<input name="name_attr" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('name_attr','cn')) ?>"></label>
        <label class="col-span-2 text-sm">Email Field<input name="email_attr" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('email_attr','mail')) ?>"></label>
        <label class="col-span-2 text-sm">Phone Field<input name="phone_attr" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('phone_attr','telephoneNumber')) ?>"></label>
        <label class="col-span-2 text-sm">Department Field<input name="department_attr" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('department_attr','department')) ?>"></label>
        <label class="col-span-2 text-sm">Title Field<input name="title_attr" class="w-full border rounded-xl px-3 py-2" value="<?= htmlspecialchars(get_setting('title_attr','title')) ?>"></label>
        <div class="col-span-12 flex flex-wrap gap-2">
            <button class="px-4 py-2 rounded-xl bg-slate-900 text-white">Save Settings</button>
            <button type="button" id="test_ldap_btn" class="px-4 py-2 rounded-xl border">Test Connection</button>
            <a href="pages/07_ldap/backup_db.php" class="px-4 py-2 rounded-xl bg-emerald-600 text-white">Backup SQLite</a>
            <button type="button" id="open_restore_db_btn" class="px-4 py-2 rounded-xl bg-amber-600 text-white">Restore SQLite</button>
        </div>
        <div class="col-span-12 text-sm text-slate-500">PHP LDAP extension：<?= extension_loaded('ldap') ? 'Enabled' : 'Disabled' ?></div>
    </form>

    <div id="restore_db_panel" class="hidden mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4">
        <div class="font-bold text-amber-900 mb-2">Restore SQLite</div>
        <form id="restore_db_form" action="pages/07_ldap/restore_db.php" method="post" enctype="multipart/form-data" class="space-y-3">
            <div id="restore_db_status" class="hidden rounded-xl border px-4 py-3 text-sm"></div>
            <input type="file" name="restore_db" accept=".db" class="block w-full rounded-xl border bg-white px-3 py-2 text-sm">
            <div class="text-xs text-amber-800 leading-6">
                還原前系統會先自動備份目前的 data/ldap_seat_directory.db。
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-700 text-white">Confirm Restore</button>
                <button type="button" id="cancel_restore_db_btn" class="px-4 py-2 rounded-xl border bg-white">Cancel</button>
            </div>
        </form>
    </div>
</div>
<script>
function ldap_local_status(box, type, msg) {
    box.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200');
    if (type === 'success') box.addClass('bg-green-50 text-green-700 border-green-200');
    else if (type === 'loading') box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    else box.addClass('bg-red-50 text-red-700 border-red-200');
    box.text(msg).hide().fadeIn(200);
}

$('#test_ldap_btn').on('click', function(){
    let form = $('.ldap_settings_box form.ajax_form').first();
    $.post('pages/07_ldap/test_ldap.php', {}, function(res){
        show_form_status(form, res.ok ? 'success' : 'error', res.message || '測試Done');
    }, 'json').fail(function(xhr){
        show_form_status(form, 'error', xhr.responseText || '測試失敗');
    });
});

$('#open_restore_db_btn').on('click', function(){
    $('#restore_db_panel').removeClass('hidden').hide().fadeIn(200);
});

$('#cancel_restore_db_btn').on('click', function(){
    $('#restore_db_panel').fadeOut(150, function(){ $(this).addClass('hidden'); });
});

$('#restore_db_form').on('submit', function(e){
    e.preventDefault();

    let form = $(this);
    let box = $('#restore_db_status');
    let file = form.find('input[type="file"]').val();

    if (!file) {
        ldap_local_status(box, 'error', 'Please select a .db file first');
        return;
    }

    if (!confirm('確定要Restore SQLite？目前資料庫會先備份後再覆蓋。')) {
        return;
    }

    ldap_local_status(box, 'loading', 'Restoring, please wait...');

    $.ajax({
        url: form.attr('action'),
        method: 'POST',
        data: new FormData(form[0]),
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(res) {
            if (!res.ok) {
                ldap_local_status(box, 'error', res.message || 'Restore failed');
                return;
            }
            ldap_local_status(box, 'success', res.message || 'Restore completed');
            setTimeout(function(){
                window.location.reload();
            }, 900);
        },
        error: function(xhr) {
            ldap_local_status(box, 'error', xhr.responseText || 'Restore failed');
        }
    });
});
</script>
