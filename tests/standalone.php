<?php

use Jaby\Sms\SmsService;
use Jaby\Sms\Drivers\farazsms;
use Jaby\Sms\Drivers\ippanel;

require __DIR__.'/transport.php';
if (isset($argv[1])) {
    require $argv[1];
} else {
    // Run even without vendor/ when developing the package.
    require __DIR__.'/autoload.php';
}

function verify($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

verify(!function_exists('config') && !function_exists('env'), 'Run without Laravel helpers');
verify(!class_exists('Illuminate\\Support\\Facades\\Facade'), 'Unexpected Illuminate dependency');

putenv('SMS_DRIVER=ippanel');
putenv('FARAZSMS_API_KEY=env-key');
putenv('FARAZSMS_FROM=1000');
putenv('FARAZSMS_URL_NORMAL');
putenv('FARAZSMS_URL_PATTERN');
$requests = [];
$reply = '{"status":"success","data":123}';
$httpCode = 200;
$numbers = ['09120000000'];

$first = new SmsService();
$second = new SmsService([
    'default' => 'farazsms',
    'drivers' => ['farazsms' => ['apiKey' => 'array-key', 'from' => '2000']],
]);

verify($first->text('hello') instanceof ippanel, 'Process environment default');
verify($second->text('hello') instanceof farazsms, 'Explicit default');
$result = $second->text('سلام')->to($numbers)->send();
verify($result['data'] === 123, 'Response');
$first->driver('farazsms')->pattern('login')->data(['code' => '0123'])->to($numbers)->send();
verify(count($requests) === 2, 'Request count');
foreach ([['simple', 'array-key', '2000'], ['pattern', 'env-key', '1000']] as $i => $expected) {
    list($path, $key, $line) = $expected;
    $request = $requests[$i];
    verify($request->url === 'https://api.iranpayamak.com/ws/v1/sms/'.$path, 'Default URL');
    verify(in_array('Api-Key: '.$key, $request->options[CURLOPT_HTTPHEADER], true), 'Isolated key');
    verify(json_decode($request->options[CURLOPT_POSTFIELDS], true)['line_number'] === $line, 'Isolated line');
}

require __DIR__.'/ExampleDriver.php';

class UnchangedDriver extends farazsms {}

$settings = [
    'apiKey' => 'example-key',
    'from' => '4000',
    'urlNormal' => 'https://example.test/messages',
    'urlPattern' => 'https://example.test/templates',
];
$custom = new SmsService([
    'map' => ['unchanged' => UnchangedDriver::class, 'example' => Tests\ExampleDriver::class],
    'drivers' => ['unchanged' => $settings, 'example' => $settings],
]);

foreach (['unchanged', 'example'] as $name) {
    $selected = $custom->driver($name);
    $result = $selected->text('hello')->from('5000')->to([' 09120000000 '])->send();
    $request = end($requests);
    $body = json_decode($request->options[CURLOPT_POSTFIELDS], true);
    verify($result['data'] === 123, 'Inherited response handling');
    verify($request->url === $settings['urlNormal'], 'Mapped endpoint');
    verify(in_array('Api-Key: example-key', $request->options[CURLOPT_HTTPHEADER], true), 'Inherited authentication');
    verify($body['line_number'] === '5000', 'Sender override');
    if ($name === 'unchanged') {
        verify($body['text'] === 'hello' && $body['recipients'] === $numbers, 'Inherited text');
    } else {
        verify($body['message'] === 'hello' && $body['to'] === $numbers && !isset($body['text']), 'Overridden text');
    }

    $selected->pattern('login')->data(['code' => '0123'])->to($numbers)->send();
    $request = end($requests);
    $body = json_decode($request->options[CURLOPT_POSTFIELDS], true);
    verify($request->url === $settings['urlPattern'], 'Inherited pattern endpoint');
    verify($body['attributes'] === ['code' => '0123'] && $body['code'] === 'login'
        && $body['recipient'] === $numbers[0] && $body['line_number'] === '4000', 'Inherited pattern');

    $count = count($requests);
    try {
        $selected->text('hello')->to([])->send();
        throw new RuntimeException('Invalid recipients reached custom driver');
    } catch (InvalidArgumentException $error) {
        verify(count($requests) === $count, 'Missing recipient reached transport');
    }
}

require __DIR__.'/QueryDriver.php';

$queryService = new SmsService([
    'map' => ['query' => Tests\QueryDriver::class],
    'drivers' => ['query' => [
        'baseUrl' => 'https://example.test/v2',
        'account' => 'a/b',
        'accessToken' => 'fake-token',
    ]],
]);
$queryService->driver('query')->text('سلام + A&B')->to($numbers)->send();
$request = end($requests);
verify(!isset($request->options[CURLOPT_POST]) && !isset($request->options[CURLOPT_POSTFIELDS]), 'GET without a body');
verify(explode('?', $request->url)[0] === 'https://example.test/v2/accounts/a%2Fb/send', 'Dynamic URL');
parse_str(parse_url($request->url, PHP_URL_QUERY), $query);
verify($query === ['destinations' => $numbers[0], 'content' => 'سلام + A&B'], 'Provider query fields');
verify($request->options[CURLOPT_HTTPHEADER] === ['Authorization: Bearer fake-token'], 'Provider authentication');

$queryService->driver('query')->pattern('welcome')->data(['name' => 'A&B'])->to($numbers)->send();
$request = end($requests);
verify($request->options[CURLOPT_CUSTOMREQUEST] === 'PUT', 'Custom method');
verify($request->url === 'https://example.test/v2/templates/welcome', 'Pattern URL');
parse_str($request->options[CURLOPT_POSTFIELDS], $fields);
verify($fields === ['phones' => $numbers, 'variables' => ['name' => 'A&B']], 'Form parameters');

$international = new SmsService(['drivers' => ['twilio' => [
    'messagingServiceSid' => 'MG123', 'accountSid' => 'AC123', 'authToken' => 'test', 'from' => '+12025550100',
]]]);
$reply = '{"sid":"SM123"}';
$result = $international->driver('twilio')->text('hello')->to(['+12025550123'])->send();
verify($result['sid'] === 'SM123', 'International Composer driver');

$international->driver('twilio')->pattern('HX123')->to(['+12025550123'])->send();
parse_str(end($requests)->options[CURLOPT_POSTFIELDS], $fields);
verify($fields === ['MessagingServiceSid' => 'MG123', 'To' => '+12025550123',
    'ContentSid' => 'HX123', 'From' => '+12025550100'], 'Static Twilio template');

echo "Standalone PHP integration passed\n";
