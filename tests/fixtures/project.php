<?php

// Print an isolated consumer manifest. Run Composer outside the package tree.
$framework = $argv[1] ?? 'plain';
$require = ['jaby/sms' => '^2.0'];
if ($framework !== 'plain') {
    $require['laravel/framework'] = $framework === '6' ? '^6.2' : '^'.$framework.'.0';
}
echo json_encode([
    'repositories' => [[
        'type' => 'path',
        'url' => dirname(__DIR__, 2),
        'options' => ['versions' => ['jaby/sms' => '2.1.3'], 'symlink' => true],
    ]],
    'require' => $require,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
