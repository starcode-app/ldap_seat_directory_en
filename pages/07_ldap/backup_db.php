<?php
require_once __DIR__ . '/../../config.php';
require_admin();
init_schema();

if (!is_file(DB_PATH)) {
    http_response_code(404);
    echo 'SQLite database not found';
    exit;
}

$filename = 'ldap_seat_directory_backup_' . date('Ymd_His') . '.db';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize(DB_PATH));
readfile(DB_PATH);
exit;
