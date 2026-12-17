<?php
session_start();
$configFile = __DIR__ . '/data_mikrotik.json';

if (!file_exists($configFile)) {
    $default = [
        'admin_pass' => password_hash('ganti-password-admin', PASSWORD_DEFAULT),
        'host'       => 'IP_MIKROTIK_ANDA',
        'port'       => 8728,
        'user'       => 'USER_API_ANDA',
        'pass'       => 'PASSWORD_API_ANDA'
    ];
    file_put_contents($configFile, json_encode($default, JSON_PRETTY_PRINT));
}

$config = json_decode(file_get_contents($configFile), true);

function saveConfig($newConfig) {
    global $configFile;
    file_put_contents($configFile, json_encode($newConfig, JSON_PRETTY_PRINT));
}
?>
