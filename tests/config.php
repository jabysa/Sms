<?php

require_once __DIR__ . '/bootstrap.php';

$overrides = [];
$defaults = require __DIR__ . '/../src/config/sms.php';
if ($defaults['default'] !== 'farazsms') {
    throw new RuntimeException('Unexpected default driver');
}

$overrides['SMS_DRIVER'] = 'ippanel';
foreach ($defaults['drivers'] as $driver => $fields) {
    foreach ($fields as $key => $value) {
        $name = strtoupper($driver . '_' . preg_replace('/[A-Z]/', '_$0', $key));
        $overrides[$name] = $driver . '.' . $key;
        if (strpos($key, 'url') === 0 && strpos($value, 'https://') !== 0) {
            throw new RuntimeException('Invalid default URL for ' . $name);
        }
    }
}

$config = require __DIR__ . '/../src/config/sms.php';
if ($config['default'] !== 'ippanel') {
    throw new RuntimeException('SMS_DRIVER was ignored');
}
foreach ($config['drivers'] as $driver => $fields) {
    foreach ($fields as $key => $value) {
        if ($value !== $driver . '.' . $key) {
            throw new RuntimeException('Incorrect variable for ' . $driver . '.' . $key);
        }
    }
}
$overrides = [];
echo "SMS configuration tests passed\n";
