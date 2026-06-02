<?php
require_once __DIR__ . '/../../config.php';
require_admin(); init_schema();
$keys = ['ldap_host','ldap_port','bind_dn','bind_password','base_dn','search_filter','uid_attr','name_attr','email_attr','phone_attr','department_attr','title_attr'];
foreach ($keys as $key) save_setting($key, post($key));
save_setting('use_ldaps', isset($_POST['use_ldaps']) ? '1' : '0');
save_setting('use_starttls', isset($_POST['use_starttls']) ? '1' : '0');
json_out(['ok'=>true,'message'=>'已Save Settings']);
