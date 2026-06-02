<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();

try {
    $conn = ldap_connect_by_settings();
    $base_dn = get_setting('base_dn');
    $filter = get_setting('search_filter', '(objectClass=person)');

    $attrs = [
        get_setting('uid_attr','uid'),
        get_setting('name_attr','cn'),
        get_setting('email_attr','mail'),
        get_setting('phone_attr','telephoneNumber'),
        get_setting('department_attr','department'),
        get_setting('title_attr','title')
    ];

    $result = ldap_search($conn, $base_dn, $filter, array_values(array_unique($attrs)));
    if (!$result) throw new Exception('LDAP Search失敗：' . ldap_error($conn));

    $entries = ldap_get_entries($conn, $result);
    $count = 0;
    $active_dns = [];

    $stmt = db()->prepare('INSERT INTO ldap_contacts(ldap_dn, uid, cn, mail, telephone_number, department, title, is_hidden, updated_at) VALUES(?,?,?,?,?,?,?,0,datetime("now")) ON CONFLICT(ldap_dn) DO UPDATE SET uid=excluded.uid, cn=excluded.cn, mail=excluded.mail, telephone_number=excluded.telephone_number, department=excluded.department, title=excluded.title, updated_at=datetime("now")');

    for ($i=0; $i<$entries['count']; $i++) {
        $e = $entries[$i];
        $get = function($attr) use ($e) {
            $k = strtolower($attr);
            return isset($e[$k][0]) ? $e[$k][0] : '';
        };
        $dn = $e['dn'];
        $active_dns[] = $dn;
        $stmt->execute([$dn, $get($attrs[0]), $get($attrs[1]), $get($attrs[2]), $get($attrs[3]), $get($attrs[4]), $get($attrs[5])]);
        $count++;
    }

    if (!empty($active_dns)) {
        $placeholders = implode(',', array_fill(0, count($active_dns), '?'));
        $del = db()->prepare("DELETE FROM ldap_contacts WHERE ldap_dn NOT IN ($placeholders)");
        $del->execute($active_dns);
    } else {
        db()->exec('DELETE FROM ldap_contacts');
    }

    ldap_unbind($conn);
    json_out(['ok'=>true,'message'=>'同步Done：' . $count . ' 筆。LDAP 不存在資料已自 SQLite 快取移除。']);
} catch (Throwable $e) {
    json_out(['ok'=>false,'message'=>$e->getMessage()]);
}
