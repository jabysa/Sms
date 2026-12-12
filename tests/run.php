<?php

use Jaby\Sms\SmsInterface;
use Jaby\Sms\SmsService;

require __DIR__ . '/bootstrap.php';

set_error_handler(function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});

require __DIR__ . '/config.php';
require __DIR__ . '/farazsms.php';

function runTest($label, callable $test)
{
    global $config, $overrides, $requests, $reply, $httpCode, $failures;
    $overrides = [
        'MELIPAYAMAK_USERNAME' => 'user',
        'MELIPAYAMAK_PASSWORD' => 'pass',
        'MELIPAYAMAK_FROM' => '50001',
        'SMSIR_API_KEY' => 'fake-key',
        'FARAZSMS_API_KEY' => 'fake-key',
        'IPPANEL_USERNAME' => 'user+a&b',
        'KAVENEGAR_TOKEN' => 'fake-token',
        'KAVENEGAR_URL_NORMAL' => 'https://normal.test',
        'KAVENEGAR_URL_PATTERN' => 'https://pattern.test',
        'IPPANEL_PASSWORD' => 'p&ss',
    ];
    $config = require __DIR__ . '/../src/config/sms.php';
    $requests = [];
    $reply = '{"status":1}';
    $httpCode = 200;
    try {
        $test(new SmsService(), ['09120000000', '09120000001']);
        echo "PASS $label\n";
    } catch (Throwable $e) {
        $failures++;
        fwrite(STDERR, "FAIL $label: " . $e->getMessage() . " at " . $e->getFile() . ':' . $e->getLine() . "\n");
    }
}

function singleRequest()
{
    global $requests;
    check(count($requests) === 1, 'Expected one request');
    return $requests[0];
}

function rejects($driver, $reason)
{
    try {
        $driver->send();
    } catch (Exception $e) {
        check(strpos($e->getMessage(), $reason) !== false, $e->getMessage());
        check(!$GLOBALS['requests'], 'Invalid input reached transport');
        return;
    }
    throw new RuntimeException('Expected rejection for ' . $reason);
}

$failures = 0;
runTest('default, driver map and fresh instances', function ($sms) {
    check($sms->text('test') instanceof Jaby\Sms\Drivers\farazsms, 'Wrong default');
    foreach (['farazsms', 'ippanel', 'kavenegar', 'smsir', 'melipayamak'] as $name) {
        $driver = $sms->driver($name)->pattern('otp');
        check($driver instanceof SmsInterface && get_class($driver) === 'Jaby\\Sms\\Drivers\\'.$name, $name);
        check($driver !== $sms->text('test'), 'Shared state for ' . $name);
    }
});

runTest('Legacy IPPanel sends form fields, including a JSON recipient list', function ($sms, $numbers) {
    $GLOBALS['reply'] = '[0,[12,13]]';
    $text = 'سلام + & = 100%';
    $result = $sms->driver('ippanel')->text($text)->from('+983000505')->to($numbers)->send();
    check($result === [12, 13], 'Message IDs');
    $request = singleRequest();
    check($request->url === $GLOBALS['config']['drivers']['ippanel']['urlNormal'], 'Normal URL');
    check($request->options[CURLOPT_POST], 'Expected POST');
    check(in_array('Content-Type: application/x-www-form-urlencoded', $request->options[CURLOPT_HTTPHEADER], true), 'Expected URL-encoded IPPanel form');
    parse_str($request->options[CURLOPT_POSTFIELDS], $body);
    check($body['uname'] === 'user+a&b' && $body['pass'] === 'p&ss', 'Form credentials');
    check($body['message'] === $text && $body['from'] === '+983000505' && $body['op'] === 'send', 'Text payload');
    check(json_decode($body['to'], true) === $numbers, 'Recipients');
});

runTest('Legacy IPPanel rejects error 961 without retrying', function ($sms, $numbers) {
    $GLOBALS['reply'] = '[961,"the username or password is empty"]';
    try {
        $sms->driver('ippanel')->text('test')->to($numbers)->send();
    } catch (RuntimeException $error) {
        singleRequest();
        check($error->getCode() === 961, 'Expected provider error code 961');
        return;
    }
    throw new RuntimeException('IPPanel failure accepted');
});

runTest('IPPanel pattern', function ($sms, $numbers) {
    $sms->driver('ippanel')->pattern('login')->data(['code' => '0123'])->to($numbers)->send();
    $url = singleRequest()->url;
    check(explode('?', $url)[0] === $GLOBALS['config']['drivers']['ippanel']['urlPattern'], 'Pattern URL');
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    check($query['password'] === 'p&ss' && $query['pattern_code'] === 'login', 'Pattern credentials and code');
    check(json_decode($query['input_data'], true) === ['code' => '0123'], 'Pattern data');
});

runTest('Kavenegar text', function ($sms, $numbers) {
    $result = $sms->driver('kavenegar')->text('سلام & hello+')->from('2000')->to($numbers)->send();
    $url = singleRequest()->url;
    check($result === $GLOBALS['reply'] && explode('?', $url)[0] === 'https://normal.test/fake-token/sms/send.json', 'Text route');
    parse_str(singleRequest()->options[CURLOPT_POSTFIELDS], $query);
    check($query['message'] === 'سلام & hello+' && $query['sender'] === '2000' && $query['receptor'] === implode(',', $numbers), 'Text query');
});

runTest('Kavenegar pattern', function ($sms, $numbers) {
    $sms->driver('kavenegar')->pattern('login')->data(['token' => 'a+b'])->to([$numbers[0]])->send();
    $url = singleRequest()->url;
    check(explode('?', $url)[0] === 'https://pattern.test/fake-token/verify/lookup.json', 'Pattern route');
    parse_str(singleRequest()->options[CURLOPT_POSTFIELDS], $query);
    check($query['token'] === 'a+b' && $query['template'] === 'login' && $query['receptor'] === $numbers[0], 'Pattern query');
});

runTest('MeliPayamak text', function ($sms, $numbers) {
    $sms->driver('melipayamak')->text('A & B')->to($numbers)->from('3000')->send();
    $request = singleRequest();
    check($request->url === $GLOBALS['config']['drivers']['melipayamak']['urlNormal'], 'Normal URL');
    parse_str($request->options[CURLOPT_POSTFIELDS], $body);
    check($body['to'] === implode(',', $numbers) && $body['text'] === 'A & B' && $body['from'] === '3000', 'Form data');
});

runTest('SMS.ir text', function ($sms, $numbers) {
    $result = $sms->driver('smsir')->text('test')->to($numbers)->send();
    $request = singleRequest();
    check($result->status === 1 && $request->url === $GLOBALS['config']['drivers']['smsir']['urlNormal'], 'Bulk response and URL');
    check(in_array('X-API-KEY: fake-key', $request->options[CURLOPT_HTTPHEADER], true), 'API key');
    $body = json_decode($request->options[CURLOPT_POSTFIELDS], true);
    check($body['mobiles'] === $numbers && $body['messageText'] === 'test' && is_int($body['lineNumber']), 'Bulk payload');
});

runTest('SMS.ir missing credentials', function ($sms, $numbers) {
    $sms = new SmsService(['drivers' => ['smsir' => ['apiKey' => '']]]);
    $sms = $sms->driver('smsir');
    rejects($sms->text('test')->to($numbers), 'apiKey');
    rejects($sms->pattern('1234')->templateId(1)->data([['name' => 'otp', 'value' => null]])->to([$numbers[0]]), 'apiKey');
});

runTest('Faraz invalid inputs', function ($sms, $numbers) {
    rejects($sms->text(' ')->to($numbers), 'text');
    rejects($sms->text('test')->to([]), 'recipient');
    rejects($sms->pattern()->to($numbers), 'pattern code');
    rejects($sms->pattern('abc')->to([]), 'recipients');
});

foreach (['smsir', 'melipayamak'] as $name) {
    runTest("$name generated OTP", function ($sms, $numbers) use ($name) {
        $sms->driver($name)->pattern()->templateId(12)->to([$numbers[0]])
            ->data([['name' => 'code', 'value' => null]])->send();
        $payload = singleRequest()->options[CURLOPT_POSTFIELDS];
        if ($name === 'melipayamak') {
            parse_str($payload, $body);
            $code = $body['text'];
        } else {
            $code = json_decode($payload, true)['parameters'][0]['value'];
        }
        check(preg_match('/^[0-9]{6}$/', (string) $code), 'Expected six digits');
    });

    runTest("$name pattern", function ($sms, $numbers) use ($name) {
        $data = [['name' => 'code', 'value' => 'old']];
        if ($name === 'melipayamak') {
            $data[] = ['name' => 'name', 'value' => 'Ali'];
        }
        $sms->driver($name)->pattern('0123')->templateId(12)->to([$numbers[0]])->data($data)->send();
        $request = singleRequest();
        check($request->url === $GLOBALS['config']['drivers'][$name]['urlPattern'], 'Pattern URL');
        if ($name === 'melipayamak') {
            parse_str($request->options[CURLOPT_POSTFIELDS], $body);
            check($body['text'] === '0123;Ali' && $body['bodyId'] === '12' && $body['to'] === $numbers[0], 'Template values');
        } else {
            check(in_array('X-API-KEY: fake-key', $request->options[CURLOPT_HTTPHEADER], true), 'OTP API key');
            $body = json_decode($request->options[CURLOPT_POSTFIELDS], true);
            check($body['parameters'] === [['name' => 'code', 'value' => '0123']] && $body['templateId'] === 12 && $body['mobile'] === $numbers[0], 'OTP body');
        }
    });

    runTest("$name invalid inputs", function ($sms, $numbers) use ($name) {
        $sms = $sms->driver($name);
        $data = [['name' => 'code', 'value' => '123']];
        rejects($sms->text('test')->to([]), 'recipient');
        rejects($sms->pattern()->data($data)->to($numbers), 'one');
        rejects($sms->pattern()->data($data)->to([$numbers[0]]), 'templateId');
        rejects($sms->pattern()->templateId(1)->data([])->to([$numbers[0]]), 'data');
        rejects($sms->pattern()->templateId(1)->data(['bad'])->to([$numbers[0]]), 'name');
        rejects($sms->pattern()->templateId(1)->data([['name' => ' ', 'value' => 1]])->to([$numbers[0]]), 'name');
        rejects($sms->pattern()->templateId(1)->data([['name' => 'code', 'value' => []]])->to([$numbers[0]]), 'value');
        rejects($sms->pattern()->templateId(1)->data([['name' => 'code']])->to([$numbers[0]]), 'value');
    });
}

require __DIR__.'/regressions.php';
require __DIR__.'/providers.php';
require __DIR__.'/international.php';
require __DIR__.'/upgrade.php';
exit($failures ? 1 : 0);
