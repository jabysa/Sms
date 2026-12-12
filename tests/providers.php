<?php

use Jaby\Sms\SmsService;

$contracts = [
    'ippanel' => [['meta' => ['status' => true]], 'Authorization: key', 'message', 'params'],
    'ghasedak' => [['IsSuccess' => true], 'ApiKey: key', 'message', 'inputs'],
    'mediana' => [['data' => ['succeed' => true]], 'X-API-KEY: key', 'messageText', 'parameters'],
    'payamresan' => [['success' => true], null, 'text', 'p1'],
    'messageway' => [['status' => 'success', 'referenceID' => '123'], 'apiKey: key', null, 'params'],
    'ariaservice' => [['message_id' => 42], 'Authorization: Bearer key', null, 'tokens'],
    'asanak' => [['meta' => ['status' => 200]], null, 'message', 'parameters'],
    'limosms' => [['success' => true], 'ApiKey: key', 'message', 'replaceToken'],
    'niksms' => [['status' => 1], null, 'message', null],
    'farapayamak' => [['RetStatus' => 1], null, 'text', 'text'],
    'payamoon' => [['RetStatus' => 1], null, null, 'text'],
];

foreach ($contracts as $name => [$response, $header, $textKey, $patternKey]) {
    runTest("$name request contract", function ($unused, $numbers) use ($name, $response, $header, $textKey, $patternKey) {
        global $reply, $requests, $config;
        $reply = json_encode($response);
        $sms = (new SmsService(['drivers' => [$name => [
            'apiKey' => 'key', 'from' => '+983000505', 'username' => 'account', 'password' => 'p&ss',
        ]]]))->driver($name);
        $form = in_array($name, ['niksms', 'farapayamak', 'payamoon'], true);

        foreach (['urlNormal' => $textKey, 'urlPattern' => $patternKey] as $endpoint => $field) {
            $requests = [];
            $normal = $endpoint === 'urlNormal';
            $driver = $normal ? $sms->text('سلام & +') : $sms->pattern('123')->data(['code' => '0123']);
            if (!$normal && method_exists($driver, 'templateId')) {
                $driver->pattern()->templateId(77)->data([['name' => 'code', 'value' => '0123']]);
            }
            $driver->to([$numbers[0]]);
            if ($field === null) {
                try {
                    $driver->send();
                    throw new RuntimeException('Unsupported operation accepted');
                } catch (BadMethodCallException $expected) {
                    check(!$requests, 'Unsupported request reached the network');
                }
                continue;
            }

            $driver->send();
            $request = singleRequest();
            $urlKey = $name === 'ippanel' ? 'edgeUrl' : $endpoint;
            check($request->url === $config['drivers'][$name][$urlKey], 'Endpoint');
            check($request->options[CURLOPT_POST] === true, 'Expected POST');
            if ($header) {
                check(in_array($header, $request->options[CURLOPT_HTTPHEADER], true), 'Authentication');
            }
            $raw = $request->options[CURLOPT_POSTFIELDS];
            if ($form) {
                parse_str($raw, $payload);
            } else {
                $payload = json_decode($raw, true);
            }
            if (!$header) {
                check(($payload['apiKey'] ?? $payload['password'] ?? '') === ($name === 'payamresan' ? 'key' : 'p&ss'), 'Credentials');
            }
            if ($normal) {
                check($payload[$field] === 'سلام & +', 'Message encoding');
            } else {
                check(strpos(json_encode($payload[$field]), '0123') !== false, 'Preserve leading zero');
            }
            if ($name === 'ippanel') {
                check(($normal ? $payload['params']['recipients'] : $payload['recipients']) === ['+989120000000'], 'Edge recipient');
                check($payload['sending_type'] === ($normal ? 'webservice' : 'pattern'), 'Edge mode');
            }
            if ($name === 'ghasedak' && !$normal) {
                check($payload['inputs'] === [['param' => 'code', 'value' => '0123']], 'OTP parameters');
            }
            if ($name === 'payamresan') {
                check(($normal ? $payload['recipients'][0]['destination'] : $payload['destination']) === 9120000000, 'Numeric destination');
            }

            $requests = [];
            $GLOBALS['httpCode'] = 429;
            try {
                $driver->send();
                throw new LogicException('Rate limit ignored');
            } catch (RuntimeException $error) {
                check($error->getCode() === 429 && strpos($error->getMessage(), 'rate limited') !== false, 'Rate limit handling');
                singleRequest();
            }
            $GLOBALS['httpCode'] = 200;
        }
    });
}

runTest('provider-level failures with HTTP 200', function ($unused, $numbers) {
    global $reply, $requests;
    foreach ([
        'ippanel' => ['meta' => ['status' => false]],
        'mediana' => ['data' => ['succeed' => false]],
        'ghasedak' => ['IsSuccess' => false],
        'asanak' => ['meta' => ['status' => 401]],
        'payamresan' => ['success' => false],
        'limosms' => ['success' => false],
        'smsir' => ['status' => 0],
        'kavenegar' => ['return' => ['status' => 401]],
        'melipayamak' => ['RetStatus' => 0],
    ] as $name => $error) {
        $requests = [];
        $reply = json_encode($error);
        $service = new SmsService(['drivers' => [$name => [
            'from' => '+983000505', 'apiKey' => 'fake', 'username' => 'test', 'password' => 'test',
        ]]]);
        try {
            $service->driver($name)->text('test')->to([$numbers[0]])->send();
            throw new LogicException("$name accepted a failure");
        } catch (RuntimeException $expected) {
            singleRequest();
        }
    }
});

runTest('missing credentials stop all providers before transport', function ($unused, $numbers) {
    global $config, $overrides;
    $overrides = [];
    $sms = new SmsService();
    check(count($config['map']) === 20, 'Expected 20 drivers');
    foreach ($config['drivers'] as $name => $settings) {
        $driver = $sms->driver($name);
        if (isset($settings['urlNormal'])) {
            $message = $driver->text('hello')->from('+983000505');
        } elseif ($name === 'payamoon') {
            $message = $driver->pattern()->templateId(1)->data([['name' => 'code', 'value' => '1234']]);
        } else {
            $message = $driver->pattern('123')->data(['code' => '1234']);
        }
        rejects($message->to(['+989120000000']), 'Configure');
    }
});
