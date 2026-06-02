LDAP Seat Directory / Floor Plan Manager

Overview
- User entry: index.php
- Admin entry: index_a_d_min.php
- No Composer required
- Storage: SQLite
- Optional LDAP integration for contact sync/update

Requirements
- PHP 8+
- pdo_sqlite / sqlite3
- ldap extension only if LDAP sync/update is needed
- Web server such as Apache/XAMPP/Nginx+PHP

Install
1. Copy this folder into your web root.
2. Open init_db.php once to create data/ldap_seat_directory.db.
3. Open index.php for user view.
4. Open index_a_d_min.php for admin view.

Default admin account
- File: admin.txt
- Format: account|password
- Default: admin / 1234
- Change this before using in any real environment.

Clean GitHub Version
- No preset personal contact data.
- No preset phone line data.
- No demo seat data.
- Only a blank Floor 1 is created by schema.sql.

Main Features
- LDAP contact directory
- Floor view
- Seat editor
- Floor design
- Room configuration
- Phone line management
- Hidden contact management
- CSV export
- SQLite backup and restore
- Room components: wall, doors, windows, pillar, stairs, elevator, toilet, fire, camera
- Seat editor equipment icons: meeting tables, round table, TV, printer, plant, cabinet, whiteboard, water dispenser, pantry

Folder Map
01_contact       Contact Directory
02_floor_view    Floor View
03_floor_edit    Seat Editor
04_floor_design  Floor Design
05_hidden        Visibility Manager
06_phone_line    Phone Lines
07_ldap          LDAP Settings

Data ownership
- LDAP: contact source
- SQLite: seats, room/floor layouts, notes, phone line mapping, local visibility settings

Notes
- This is a clean public version for GitHub.
- Do not commit real SQLite databases or credentials.
