<?php
require_once __DIR__ . '/../../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'message' => 'Please upload by POST']);
}

if (empty($_FILES['restore_db']) || !is_uploaded_file($_FILES['restore_db']['tmp_name'])) {
    json_out(['ok' => false, 'message' => 'Please select a .db backup file']);
}

$file = $_FILES['restore_db'];

if ((int)$file['error'] !== UPLOAD_ERR_OK) {
    json_out(['ok' => false, 'message' => 'Upload failed, error code: ' . (int)$file['error']]);
}

$original_name = (string)($file['name'] ?? '');
$ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
if ($ext !== 'db') {
    json_out(['ok' => false, 'message' => 'Only .db files are allowed']);
}

$tmp_path = $file['tmp_name'];

/* 簡單檢查是否為 SQLite */
try {
    $test_pdo = new PDO('sqlite:' . $tmp_path);
    $test_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $test_pdo->query('SELECT name FROM sqlite_master LIMIT 1')->fetchColumn();
    $test_pdo = null;
} catch (Throwable $e) {
    json_out(['ok' => false, 'message' => 'This is not a readable SQLite database']);
}

$data_dir = dirname(DB_PATH);
if (!is_dir($data_dir)) {
    mkdir($data_dir, 0777, true);
}

$backup_dir = $data_dir . '/backup_before_restore';
if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

/* 還原前先備份目前資料庫 */
if (is_file(DB_PATH)) {
    $backup_path = $backup_dir . '/ldap_seat_directory_before_restore_' . date('Ymd_His') . '.db';
    if (!copy(DB_PATH, $backup_path)) {
        json_out(['ok' => false, 'message' => 'Failed to backup current database before restore']);
    }
}

$new_path = $data_dir . '/ldap_seat_directory_restore_upload_' . date('Ymd_His') . '.db';
if (!move_uploaded_file($tmp_path, $new_path)) {
    json_out(['ok' => false, 'message' => 'Failed to save uploaded file']);
}

if (is_file(DB_PATH)) {
    @unlink(DB_PATH);
}

if (!rename($new_path, DB_PATH)) {
    json_out(['ok' => false, 'message' => 'Failed to overwrite database']);
}

json_out([
    'ok' => true,
    'message' => 'SQLite restored. Please refresh the page.',
    'data' => [
        'need_reload' => 1
    ]
]);
