<?php

use Jaby\Sms\SmsService;

runTest('v1.1 published configuration and explicit IPPanel migration', function ($unused, $numbers) {
    $legacy = [
        'username' => 'account', 'password' => 'pass', 'from' => '+983000505',
        'urlPattern' => 'https://ippanel.com/patterns/pattern',
        'urlNormal' => 'https://ippanel.com/services.jspd',
    ];
    $config = [
        'default' => 'farazsms',
        'drivers' => ['farazsms' => $legacy, 'ippanel' => $legacy],
        'map' => ['farazsms' => Jaby\Sms\Drivers\farazsms::class, 'ippanel' => Jaby\Sms\Drivers\ippanel::class],
    ];
    $sms = new SmsService($config);
    rejects($sms->text('test')->to($numbers), 'Legacy Faraz');
    rejects($sms->pattern('login')->to($numbers), 'Legacy Faraz');
    $GLOBALS['reply'] = '[0,[123]]';
    check($sms->driver('ippanel')->text('test')->to($numbers)->send() === [123], 'v1 IPPanel output');
    check(singleRequest()->url === $legacy['urlNormal'], 'Legacy endpoint');
    check($sms->driver('mediana')->text('test') instanceof Jaby\Sms\Drivers\mediana, 'New driver missing');
    check((new SmsService($config))->text('x') instanceof Jaby\Sms\Drivers\farazsms, 'Original config mutated');
});

runTest('v1.1 MeliPayamak URL typo', function ($unused, $numbers) {
    $sms = new SmsService(['drivers' => ['melipayamak' => [
        'urlPattern' => 'ttps://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
    ]]]);
    $sms->driver('melipayamak')->pattern()->templateId(123)
        ->data([['name' => 'otp', 'value' => '0123']])->to([$numbers[0]])->send();
    check(singleRequest()->url === 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber', 'Old endpoint');
});
