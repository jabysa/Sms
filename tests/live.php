<?php

// This script is deliberately excluded from composer test and CI.
use Jaby\Sms\SmsService;

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--send-one-sms') {
    fwrite(STDERR, "No SMS sent. Live testing requires --send-one-sms. See PROVIDERS.md.\n");
    exit(2);
}

require __DIR__.'/autoload.php';
$driver = getenv('SMS_TEST_DRIVER');
$recipient = getenv('SMS_TEST_RECIPIENT');
$text = getenv('SMS_TEST_TEXT');
$pattern = getenv('SMS_TEST_PATTERN');
if (!$driver || !$recipient || (bool) $text === (bool) $pattern) {
    throw new InvalidArgumentException('Set SMS_TEST_DRIVER, SMS_TEST_RECIPIENT and either SMS_TEST_TEXT or SMS_TEST_PATTERN.');
}

$service = (new SmsService())->driver($driver);
if ($pattern) {
    $data = json_decode(getenv('SMS_TEST_DATA') ?: '{}', true, 512, JSON_THROW_ON_ERROR);
    $message = $service->pattern($pattern);
    if (method_exists($message, 'templateId')) {
        $message->pattern()->templateId($pattern);
    }
    $message->data($data);
} else {
    $message = $service->text($text);
}

$message->to([$recipient])->send();
echo "Request completed. Check the provider panel for acceptance and delivery.\n";
