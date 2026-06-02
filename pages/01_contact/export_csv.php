<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();

$filename = 'contacts_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['Name', 'Department', 'Title', 'Extension', '線位', 'Email', 'UID', 'LDAP DN']);

$sql = 'SELECT lc.*, pcl.line_codes
FROM ldap_contacts lc
LEFT JOIN (
    SELECT extension_no, group_concat(line_code, "/") AS line_codes
    FROM phone_card_lines
    WHERE IFNULL(line_code, "") <> ""
    GROUP BY extension_no
) pcl ON pcl.extension_no = lc.telephone_number
WHERE IFNULL(lc.is_hidden, 0) = 0
ORDER BY lc.department, lc.cn';

$stmt = db()->query($sql);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        $row['cn'] ?? '',
        $row['department'] ?? '',
        $row['title'] ?? '',
        $row['telephone_number'] ?? '',
        $row['line_codes'] ?? '',
        $row['mail'] ?? '',
        $row['uid'] ?? '',
        $row['ldap_dn'] ?? '',
    ]);
}

fclose($out);
exit;
