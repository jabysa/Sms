<?php

runTest('driver selection stays local to the chain', function ($sms) {
    $selected = $sms->driver('ippanel');
    check($sms->text('x') instanceof Jaby\Sms\Drivers\farazsms, 'Default leaked');
    check($selected->text('x') instanceof Jaby\Sms\Drivers\ippanel, 'Selection lost');
});

runTest('unknown driver', function ($sms) {
    try {
        $sms->driver('missing')->text('x');
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('Unknown driver accepted');
});

runTest('IPPanel query preserves sender and username', function ($sms, $numbers) {
    $sms->driver('ippanel')->pattern('login')->from('+98123')->to($numbers)->data(['code' => '123'])->send();
    parse_str(parse_url(singleRequest()->url, PHP_URL_QUERY), $query);
    check($query['from'] === '+98123' && $query['username'] === 'user+a&b', 'Query corrupted');
});

runTest('cURL initialization failure stops before sending', function ($sms, $numbers) {
    $GLOBALS['failCurlInit'] = true;
    try {
        rejects($sms->driver('ippanel')->text('test')->to($numbers), 'Cannot initialize');
    } finally {
        unset($GLOBALS['failCurlInit']);
    }
});

runTest('IPPanel malformed response', function ($sms, $numbers) {
    $GLOBALS['reply'] = 'not JSON';
    try {
        $sms->driver('ippanel')->text('test')->to($numbers)->send();
    } catch (RuntimeException $e) {
        return;
    }
    throw new RuntimeException('Malformed response accepted');
});

runTest('MeliPayamak verifies TLS', function ($sms, $numbers) {
    $sms->driver('melipayamak')->text('test')->to($numbers)->send();
    $options = singleRequest()->options;
    check(($options[CURLOPT_SSL_VERIFYHOST] ?? 2) === 2 && ($options[CURLOPT_SSL_VERIFYPEER] ?? true), 'TLS disabled');
});

foreach (['farazsms', 'ippanel', 'smsir', 'kavenegar', 'melipayamak'] as $name) {
    runTest("$name rejects blank recipients and empty messages", function ($sms, $numbers) use ($name) {
        $selected = $sms->driver($name);
        rejects($selected->text('test')->to([' ']), 'recipient');
        rejects($selected->text(' ')->to($numbers), 'text');
    });

    runTest("$name requires its sender for text", function ($sms, $numbers) use ($name) {
        rejects($sms->driver($name)->text('test')->from('')->to($numbers), 'from');
    });

    runTest("$name switches from pattern to text", function ($sms, $numbers) use ($name) {
        $GLOBALS['reply'] = $name === 'ippanel' ? '[0,[123]]' : ($name === 'farazsms' ? '{"status":"success"}' : '{"status":1}');
        $sms->driver($name)->pattern('x')->text('hello')->to($numbers)->send();
        check(strpos(singleRequest()->url, $GLOBALS['config']['drivers'][$name]['urlNormal']) === 0, 'Wrong endpoint');
    });

    runTest("$name rejects transport and HTTP failures", function ($sms, $numbers) use ($name) {
        foreach ([[0, false], [503, '{"status":"success"}']] as $case) {
            $GLOBALS['requests'] = [];
            list($GLOBALS['httpCode'], $GLOBALS['reply']) = $case;
            try {
                $sms->driver($name)->text('test')->to($numbers)->send();
            } catch (RuntimeException $e) {
                check(!empty(singleRequest()->options[CURLOPT_TIMEOUT]), 'Missing timeout');
                continue;
            }
            throw new RuntimeException('Failed request accepted');
        }
    });
}
