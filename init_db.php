<?php
require_once __DIR__ . '/config.php';

if (file_exists(DB_PATH)) {
    unlink(DB_PATH);
}

init_schema();

echo 'SQLite database has been initialized: data/ldap_seat_directory.db';
