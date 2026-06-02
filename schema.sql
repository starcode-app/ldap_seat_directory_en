CREATE TABLE IF NOT EXISTS app_settings (
    setting_key TEXT PRIMARY KEY,
    setting_value TEXT
);

CREATE TABLE IF NOT EXISTS ldap_contacts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ldap_dn TEXT UNIQUE,
    uid TEXT,
    cn TEXT,
    mail TEXT,
    telephone_number TEXT,
    department TEXT,
    title TEXT,
    is_hidden INTEGER DEFAULT 0,
    hidden_at TEXT,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS floors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    floor_name TEXT NOT NULL,
    canvas_width INTEGER DEFAULT 1200,
    canvas_height INTEGER DEFAULT 780,
    bg_color TEXT DEFAULT '#eff6ff',
    grid_size INTEGER DEFAULT 15,
    sort_order INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS floor_cells (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    floor_id INTEGER NOT NULL,
    grid_x INTEGER NOT NULL,
    grid_y INTEGER NOT NULL,
    cell_style TEXT NOT NULL DEFAULT 'blue',
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(floor_id, grid_x, grid_y),
    FOREIGN KEY(floor_id) REFERENCES floors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS floor_layers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    floor_id INTEGER NOT NULL,
    layer_type TEXT NOT NULL,
    x INTEGER DEFAULT 0,
    y INTEGER DEFAULT 0,
    width INTEGER DEFAULT 120,
    height INTEGER DEFAULT 60,
    text TEXT,
    bg_color TEXT DEFAULT '#f1f5f9',
    layer_rotate INTEGER DEFAULT 0,
    text_rotate INTEGER DEFAULT 0,
    approx_width TEXT,
    approx_depth TEXT,
    layer_note TEXT,
    sort_order INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(floor_id) REFERENCES floors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS floor_objects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    floor_id INTEGER NOT NULL,
    object_type TEXT NOT NULL,
    x INTEGER DEFAULT 0,
    y INTEGER DEFAULT 0,
    width INTEGER DEFAULT 120,
    height INTEGER DEFAULT 60,
    text TEXT,
    bg_color TEXT DEFAULT '#ffffff',
    border_color TEXT DEFAULT '#111827',
    font_size INTEGER DEFAULT 16,
    text_align TEXT DEFAULT 'center',
    text_rotate INTEGER DEFAULT 0,
    font_weight TEXT DEFAULT 'normal',
    text_padding INTEGER DEFAULT 4,
    ldap_dn TEXT,
    sort_order INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(floor_id) REFERENCES floors(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS phone_card_lines (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    phone_card_name TEXT,
    line_code TEXT,
    extension_no TEXT,
    has_phone TEXT,
    phone_location TEXT,
    note TEXT,
    note2 TEXT,
    note3 TEXT,
    updated_at TEXT
);

INSERT OR IGNORE INTO app_settings(setting_key, setting_value) VALUES
('ldap_host', ''),
('ldap_port', '389'),
('use_ldaps', '0'),
('use_starttls', '0'),
('bind_dn', ''),
('bind_password', ''),
('base_dn', ''),
('search_filter', '(objectClass=person)'),
('uid_attr', 'uid'),
('name_attr', 'cn'),
('email_attr', 'mail'),
('phone_attr', 'telephoneNumber'),
('department_attr', 'department'),
('title_attr', 'title');

INSERT OR IGNORE INTO floors(id, floor_name, canvas_width, canvas_height, bg_color, grid_size, sort_order)
VALUES (1, 'Floor 1', 1200, 780, '#eff6ff', 15, 1);


CREATE TABLE IF NOT EXISTS room_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room_layer_id INTEGER NOT NULL,
    item_type TEXT NOT NULL,
    x INTEGER DEFAULT 0,
    y INTEGER DEFAULT 0,
    width INTEGER DEFAULT 60,
    height INTEGER DEFAULT 30,
    text TEXT,
    rotate INTEGER DEFAULT 0,
    bg_color TEXT DEFAULT '#ffffff',
    border_color TEXT DEFAULT '#334155',
    sort_order INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(room_layer_id) REFERENCES floor_layers(id) ON DELETE CASCADE
);
