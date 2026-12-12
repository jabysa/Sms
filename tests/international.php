<?php

use Jaby\Sms\SmsService;

$to = '+12025550123';
$from = '+12025550100';
$text = 'سلام & Hello +';
$basic = static fn($id) => 'Authorization: Basic '.base64_encode($id.':secret');
$cases = [
    'twilio' => [
        'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json',
        ['accountSid' => 'AC123', 'authToken' => 'secret'], $basic('AC123'),
        ['From' => $from, 'To' => $to, 'Body' => $text],
        ['sid' => 'SM123'], ['sid' => 'SM123', 'status' => 'failed'],
    ],
    'vonage' => [
        'https://rest.nexmo.com/sms/json',
        ['apiKey' => 'key', 'apiSecret' => 'secret'], $basic('key'),
        ['from' => $from, 'to' => '12025550123', 'text' => $text, 'type' => 'unicode'],
        ['messages' => [['status' => '0', 'message-id' => '123']]], ['messages' => [['status' => '3']]],
    ],
    'plivo' => [
        'https://api.plivo.com/v1/Account/MA123/Message/',
        ['authId' => 'MA123', 'authToken' => 'secret'], $basic('MA123'),
        ['src' => $from, 'dst' => '12025550123', 'text' => $text],
        ['message_uuid' => ['uuid']], ['error' => 'invalid'],
    ],
    'telnyx' => [
        'https://api.telnyx.com/v2/messages',
        ['apiKey' => 'key', 'messagingProfileId' => 'profile'], 'Authorization: Bearer key',
        ['from' => $from, 'to' => $to, 'text' => $text, 'type' => 'SMS', 'messaging_profile_id' => 'profile'],
        ['data' => ['id' => 'id']], ['errors' => [['code' => 'invalid']]],
    ],
    'messagebird' => [
        'https://rest.messagebird.com/messages',
        ['accessKey' => 'key'], 'Authorization: AccessKey key',
        ['originator' => $from, 'recipients' => '12025550123', 'body' => $text, 'datacoding' => 'auto'],
        ['id' => 'id'], ['errors' => [['code' => 9]]],
    ],
];

foreach ($cases as $name => [$url, $settings, $auth, $fields, $success, $failure]) {
    runTest("$name international text and failures", function () use ($name, $url, $settings, $auth, $fields, $success, $failure, $to, $from, $text) {
        global $requests, $reply;
        $service = new SmsService(['drivers' => [$name => $settings + ['from' => $from]]]);
        $driver = $service->driver($name)->text($text);
        rejects($driver->to([$to, '09120000000']), 'international');
        $reply = json_encode($success);
        check($driver->to([$to])->send() === $success, 'Single result');
        $request = singleRequest();
        check($request->url === $url && $request->options[CURLOPT_POST], 'POST URL');
        $headers = $request->options[CURLOPT_HTTPHEADER];
        check(in_array($auth, $headers, true), 'Authentication');
        $body = $request->options[CURLOPT_POSTFIELDS];
        if (in_array($name, ['telnyx', 'plivo'], true)) {
            check(in_array('Content-Type: application/json', $headers, true), 'JSON');
            $payload = json_decode($body, true);
        } else {
            check(in_array('Content-Type: application/x-www-form-urlencoded', $headers, true), 'Form');
            parse_str($body, $payload);
        }
        check($payload === $fields, 'Provider payload');
        $requests = [];
        check($driver->to([$to, '12025550124'])->send() === [$success, $success], 'Batch results');
        check(count($requests) === 2 && $requests[0]->options[CURLOPT_POSTFIELDS] !== $requests[1]->options[CURLOPT_POSTFIELDS], 'One request per number');
        foreach ([json_encode($failure), 'invalid JSON'] as $reply) {
            $requests = [];
            try {
                $driver->send();
                throw new LogicException('Provider error accepted');
            } catch (RuntimeException $expected) {
                singleRequest();
            }
        }
    });
}

runTest('Twilio API key credentials', function () use ($basic, $to, $from) {
    $GLOBALS['reply'] = '{"sid":"SM123"}';
    $service = new SmsService(['drivers' => ['twilio' => [
        'accountSid' => 'AC123', 'apiKey' => 'SK123', 'apiSecret' => 'secret', 'from' => $from,
    ]]]);
    $service->driver('twilio')->text('hello')->to([$to])->send();
    check(in_array($basic('SK123'), singleRequest()->options[CURLOPT_HTTPHEADER], true), 'API key credentials');
});
