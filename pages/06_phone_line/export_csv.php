<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();

$filename = 'phone_lines_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['Phone Card', 'Line Code', 'Extension', 'Has Phone', 'Phone Location', 'Name', 'Note', 'Note 2', 'Note 3']);

$sql = 'SELECT pcl.*, person.contact_names
FROM phone_card_lines pcl
LEFT JOIN (
    SELECT telephone_number, group_concat(cn, " / ") AS contact_names
    FROM ldap_contacts
    WHERE IFNULL(telephone_number, "") <> "" AND IFNULL(is_hidden, 0) = 0
    GROUP BY telephone_number
) person ON person.telephone_number = pcl.extension_no
ORDER BY pcl.phone_card_name, pcl.line_code, pcl.id';

$stmt = db()->query($sql);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        $row['phone_card_name'] ?? '',
        $row['line_code'] ?? '',
        $row['extension_no'] ?? '',
        $row['has_phone'] ?? '',
        $row['phone_location'] ?? '',
        $row['contact_names'] ?? '',
        $row['note'] ?? '',
        $row['note2'] ?? '',
        $row['note3'] ?? '',
    ]);
}

fclose($out);
exit;
