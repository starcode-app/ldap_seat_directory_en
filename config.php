<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

define('APP_ROOT', __DIR__);
define('DB_PATH', APP_ROOT . '/data/ldap_seat_directory.db');

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        if (!is_dir(dirname(DB_PATH))) {
            mkdir(dirname(DB_PATH), 0777, true);
        }
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

function json_out($data)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function post($key, $default = '')
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function get_setting($key, $default = '')
{
    $stmt = db()->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val === false ? $default : $val;
}

function save_setting($key, $value)
{
    $stmt = db()->prepare('INSERT INTO app_settings(setting_key, setting_value) VALUES(?, ?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value');
    $stmt->execute([$key, $value]);
}


function is_admin()
{
    return !empty($_SESSION['is_admin']);
}

function phone_line_label($extension_no)
{
    $extension_no = trim((string)$extension_no);
    if ($extension_no === '') {
        return '';
    }
    $stmt = db()->prepare('SELECT line_code FROM phone_card_lines WHERE extension_no = ? AND IFNULL(line_code, "") <> "" ORDER BY id');
    $stmt->execute([$extension_no]);
    $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return implode('/', array_unique(array_filter($rows, function ($v) { return trim((string)$v) !== ''; })));
}

function format_extension_with_line($extension_no, $line_code = '')
{
    $extension_no = trim((string)$extension_no);
    $line_code = trim((string)$line_code);
    if ($extension_no === '') {
        return '';
    }
    return $line_code === '' ? $extension_no : $extension_no . ' (' . $line_code . ')';
}

function seed_phone_card_lines()
{
    // GitHub clean version: no preset phone line data.
    return;
}

function ldap_connect_by_settings()
{
    if (!extension_loaded('ldap')) {
        throw new Exception('PHP LDAP extension is not enabled');
    }

    $host = get_setting('ldap_host');
    $port = (int)get_setting('ldap_port', '389');
    $use_ldaps = get_setting('use_ldaps', '0') === '1';
    $use_starttls = get_setting('use_starttls', '0') === '1';
    $bind_dn = get_setting('bind_dn');
    $bind_password = get_setting('bind_password');

    if ($host === '') {
        throw new Exception('LDAP Host is not configured');
    }

    $server = ($use_ldaps ? 'ldaps://' : 'ldap://') . $host;
    $conn = ldap_connect($server, $port);
    if (!$conn) {
        throw new Exception('Failed to create LDAP connection');
    }

    ldap_set_option($conn, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($conn, LDAP_OPT_REFERRALS, 0);

    if ($use_starttls) {
        if (!ldap_start_tls($conn)) {
            throw new Exception('Failed to enable StartTLS');
        }
    }

    if (!@ldap_bind($conn, $bind_dn, $bind_password)) {
        throw new Exception('LDAP bind failed: ' . ldap_error($conn));
    }

    return $conn;
}

function ensure_column($table, $column, $ddl)
{
    $stmt = db()->query('PRAGMA table_info(' . $table . ')');
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        if ($col['name'] === $column) {
            return;
        }
    }
    db()->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $ddl);
}

function init_schema()
{
    $sql = file_get_contents(APP_ROOT . '/schema.sql');
    db()->exec($sql);
    ensure_column('ldap_contacts', 'is_hidden', 'is_hidden INTEGER DEFAULT 0');
    ensure_column('ldap_contacts', 'hidden_at', 'hidden_at TEXT');
    ensure_column('floor_objects', 'text_align', "text_align TEXT DEFAULT 'center'");
    ensure_column('floor_objects', 'text_rotate', 'text_rotate INTEGER DEFAULT 0');
    ensure_column('floor_objects', 'font_weight', "font_weight TEXT DEFAULT 'normal'");
    ensure_column('floor_objects', 'text_padding', 'text_padding INTEGER DEFAULT 4');
    ensure_column('floor_layers', 'layer_rotate', 'layer_rotate INTEGER DEFAULT 0');
    ensure_column('floor_layers', 'text_rotate', 'text_rotate INTEGER DEFAULT 0');
    ensure_column('floor_layers', 'approx_width', 'approx_width TEXT');
    ensure_column('floor_layers', 'approx_depth', 'approx_depth TEXT');
    ensure_column('floor_layers', 'layer_note', 'layer_note TEXT');
    db()->exec('CREATE TABLE IF NOT EXISTS phone_card_lines (id INTEGER PRIMARY KEY AUTOINCREMENT, phone_card_name TEXT, line_code TEXT, extension_no TEXT, has_phone TEXT, phone_location TEXT, note TEXT, note2 TEXT, note3 TEXT, updated_at TEXT)');
    db()->exec('CREATE TABLE IF NOT EXISTS room_items (id INTEGER PRIMARY KEY AUTOINCREMENT, room_layer_id INTEGER NOT NULL, item_type TEXT NOT NULL, x INTEGER DEFAULT 0, y INTEGER DEFAULT 0, width INTEGER DEFAULT 60, height INTEGER DEFAULT 30, text TEXT, rotate INTEGER DEFAULT 0, bg_color TEXT DEFAULT "#ffffff", border_color TEXT DEFAULT "#334155", sort_order INTEGER DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)');
    seed_phone_card_lines();
}


function ensure_room_default_walls($room_layer_id)
{
    $room_layer_id = (int)$room_layer_id;
    if ($room_layer_id <= 0) {
        return;
    }

    $stmt = db()->prepare('SELECT id, width, height FROM floor_layers WHERE id = ? AND layer_type = "room"');
    $stmt->execute([$room_layer_id]);
    $room = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$room) {
        return;
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM room_items WHERE room_layer_id = ? AND item_type = "wall"');
    $stmt->execute([$room_layer_id]);
    if ((int)$stmt->fetchColumn() > 0) {
        return;
    }

    $grid = 15;
    $w = max(90, (int)$room['width']);
    $h = max(90, (int)$room['height']);

    $walls = [
        ['x' => 0,        'y' => 0,        'width' => $w,     'height' => $grid],
        ['x' => 0,        'y' => $h-$grid, 'width' => $w,     'height' => $grid],
        ['x' => 0,        'y' => 0,        'width' => $grid,  'height' => $h],
        ['x' => $w-$grid, 'y' => 0,        'width' => $grid,  'height' => $h],
    ];

    $stmt = db()->prepare('INSERT INTO room_items(room_layer_id,item_type,x,y,width,height,text,bg_color,border_color,sort_order,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,datetime("now"))');
    foreach ($walls as $wall) {
        $stmt->execute([
            $room_layer_id,
            'wall',
            $wall['x'],
            $wall['y'],
            $wall['width'],
            $wall['height'],
            '',
            '#334155',
            'none',
            0
        ]);
    }
}

function card_item_style($row)
{
    $align = in_array(($row['text_align'] ?? 'center'), ['left','center','right'], true) ? $row['text_align'] : 'center';
    $rotate = (int)($row['text_rotate'] ?? 0);
    if (!in_array($rotate, [0,90,180,270], true)) $rotate = 0;
    $weight = (($row['font_weight'] ?? 'normal') === 'bold') ? 'bold' : 'normal';
    $padding = (int)($row['text_padding'] ?? 4);
    if (!in_array($padding, [0,1,2,3,4,6,8], true)) $padding = 4;
    return 'text-align:' . htmlspecialchars($align) . ';font-weight:' . htmlspecialchars($weight) . ';padding:' . $padding . 'px;--text-rotate:' . $rotate . 'deg;';
}

function require_admin()
{
    if (empty($_SESSION['is_admin'])) {
        http_response_code(403);
        echo 'Admin permission required. Please log in again.';
        exit;
    }
}

function admin_txt_path()
{
    return APP_ROOT . '/admin.txt';
}

function check_admin_login($account, $password)
{
    $account = trim((string)$account);
    $password = trim((string)$password);

    if ($account === '' || $password === '') {
        return false;
    }

    $path = admin_txt_path();
    if (!is_file($path)) {
        return false;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '|') === false) {
            continue;
        }

        [$user, $pass] = array_map('trim', explode('|', $line, 2));
        if ($account === $user && $password === $pass) {
            return true;
        }
    }

    return false;
}
