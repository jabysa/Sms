<?php

spl_autoload_register(static function ($class) {
    $prefix = 'Jaby\\Sms\\';
    if (strpos($class, $prefix) === 0) {
        require __DIR__.'/../src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    }
});
