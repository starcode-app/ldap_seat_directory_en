<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();

ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    $ldap_dn = post('ldap_dn');
    $cn = post('cn');
    $mail = post('mail');
    $telephone_number = post('telephone_number');
    $department = post('department');
    $title = post('title');

    if ($ldap_dn === '') {
        json_out(['ok' => false, 'message' => '缺少 LDAP DN']);
    }

    if ($cn === '') {
        json_out(['ok' => false, 'message' => 'Name不可空白']);
    }

    if (!extension_loaded('ldap')) {
        json_out(['ok' => false, 'message' => 'PHP LDAP extension Disabled，禁止修改人員主檔']);
    }

    if (get_setting('ldap_host') === '') {
        json_out(['ok' => false, 'message' => 'LDAP 尚未設定，禁止修改人員主檔']);
    }

    $stmt = db()->prepare('SELECT * FROM ldap_contacts WHERE ldap_dn = ? LIMIT 1');
    $stmt->execute([$ldap_dn]);
    $old_row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$old_row) {
        json_out(['ok' => false, 'message' => '找不到本機快取資料，請先Sync LDAP']);
    }

    $name_attr = get_setting('name_attr', 'cn');
    $email_attr = get_setting('email_attr', 'mail');
    $phone_attr = get_setting('phone_attr', 'telephoneNumber');
    $department_attr = get_setting('department_attr', 'department');
    $title_attr = get_setting('title_attr', 'title');

    $attr_map = [
        $name_attr => $cn,
        $email_attr => $mail,
        $phone_attr => $telephone_number,
        $department_attr => $department,
        $title_attr => $title
    ];

    $replace_data = [];
    $delete_data = [];

    foreach ($attr_map as $attr_name => $attr_value) {
        $attr_name = trim((string)$attr_name);

        if ($attr_name === '') {
            continue;
        }

        if ($attr_value === '') {
            $delete_data[$attr_name] = [];
        } else {
            $replace_data[$attr_name] = $attr_value;
        }
    }

    $conn = ldap_connect_by_settings();

    if (!empty($replace_data)) {
        $ok = @ldap_mod_replace($conn, $ldap_dn, $replace_data);

        if (!$ok) {
            $err = ldap_error($conn);
            @ldap_unbind($conn);
            json_out(['ok' => false, 'message' => 'LDAP 更新失敗：' . $err]);
        }
    }

    if (!empty($delete_data)) {
        foreach ($delete_data as $attr_name => $empty_value) {
            $ok = @ldap_mod_del($conn, $ldap_dn, [$attr_name => []]);

            if (!$ok) {
                // 有些欄位原本不存在，Delete會失敗；這裡不直接中斷，避免空欄位卡死。
                continue;
            }
        }
    }

    @ldap_unbind($conn);

    $stmt = db()->prepare('
        UPDATE ldap_contacts
        SET
            cn = ?,
            mail = ?,
            telephone_number = ?,
            department = ?,
            title = ?,
            updated_at = datetime("now")
        WHERE ldap_dn = ?
    ');

    $stmt->execute([
        $cn,
        $mail,
        $telephone_number,
        $department,
        $title,
        $ldap_dn
    ]);

    json_out([
        'ok' => true,
        'message' => 'LDAP 已更新，SQLite 快取已同步',
        'data' => [
            'ldap_dn' => $ldap_dn,
            'cn' => $cn,
            'mail' => $mail,
            'telephone_number' => $telephone_number,
            'line_code' => phone_line_label($telephone_number),
            'department' => $department,
            'title' => $title
        ]
    ]);

} catch (Throwable $e) {
    json_out(['ok' => false, 'message' => '系統錯誤：' . $e->getMessage()]);
}
