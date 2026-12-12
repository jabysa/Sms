<?php

namespace {
    function env($key, $default)
    {
        return $GLOBALS['overrides'][$key] ?? $default;
    }

    function check($condition, $label)
    {
        if (!$condition) {
            throw new RuntimeException($label);
        }
    }

    require __DIR__ . '/transport.php';
    require __DIR__.'/autoload.php';
}
