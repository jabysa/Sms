<?php

namespace Jaby\Sms\Drivers;

require_once __DIR__ . '/bootstrap.php';

function expectFailure($driver)
{
    try {
        $driver->send();
    } catch (\RuntimeException $error) {
        return;
    }
    throw new \Exception('Expected a failed send');
}

$settings = [
    'from' => '90008361',
    'urlNormal' => 'https://ippanel.com/services.jspd',
];
$requests = [];
$httpCode = 200;
$reply = '{"status":"success","data":123,"warnings":[{"code":"example"}]}';
$numbers = ['09120000000', '09120000001'];
expectFailure((new farazsms($settings))->text('test')->to($numbers));
check(empty($requests), 'Old configuration must fail before sending');

$settings['apiKey'] = 'test-key';
expectFailure((new farazsms($settings))->text('test')->to($numbers));
check(empty($requests), 'Never send the API key to a legacy IPPanel URL');

$config = require __DIR__ . '/../src/config/sms.php';
$settings = $config['drivers']['farazsms'];
$settings['apiKey'] = 'test-key';
$driver = (new farazsms($settings))->text('سلام')->to($numbers);
check($driver->send() === json_decode($reply, true), 'Preserve warnings');
check(count($requests) === 1, 'One simple request');
$request = $requests[0];
check($request->url === 'https://api.iranpayamak.com/ws/v1/sms/simple', 'Simple URL');
check($request->options[CURLOPT_POST], 'POST');
check(in_array('Api-Key: test-key', $request->options[CURLOPT_HTTPHEADER], true), 'API key');
check(in_array('Content-Type: application/json', $request->options[CURLOPT_HTTPHEADER], true), 'JSON');
check(json_decode($request->options[CURLOPT_POSTFIELDS], true) == [
    'text' => 'سلام', 'recipients' => $numbers, 'line_number' => '90008361', 'number_format' => 'english',
], 'Simple body');

$requests = [];
$driver->pattern('abc')->data(['otp' => '0012'])->from('3000505');
check(count($driver->send()) === 2 && count($requests) === 2, 'One pattern per recipient');
foreach ($requests as $index => $request) {
    check($request->url === 'https://api.iranpayamak.com/ws/v1/sms/pattern', 'Pattern URL');
    check(json_decode($request->options[CURLOPT_POSTFIELDS], true) == [
        'code' => 'abc', 'recipient' => $numbers[$index], 'attributes' => ['otp' => '0012'],
        'line_number' => '3000505', 'number_format' => 'english',
    ], 'Pattern body');
}
check($driver->to([$numbers[0]])->send() === json_decode($reply, true), 'Single pattern result');
$driver->to($numbers);
foreach ([[401, $reply], [200, '{"status":"error"}'], [200, 'invalid'], [0, false]] as $case) {
    [$GLOBALS['httpCode'], $GLOBALS['reply']] = $case;
    $requests = [];
    expectFailure($driver);
    check(count($requests) === 1, 'Stop after failure');
}
echo "Faraz SMS tests passed\n";
