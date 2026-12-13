<?php

use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Filesystem\Filesystem as LaravelFilesystem;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Jaby\Sms\Drivers\farazsms;
use Jaby\Sms\Drivers\ippanel;
use Jaby\Sms\Sms;
use Jaby\Sms\SmsService;
use Jaby\Sms\SmsServiceProvider;

require __DIR__.'/transport.php';
$autoload = $argv[1] ?? __DIR__.'/../vendor/autoload.php';
require $autoload;

if (isset($argv[1])) {
    $path = tempnam(sys_get_temp_dir(), 'sms-packages-');
    try {
        $manifest = new PackageManifest(new LaravelFilesystem(), dirname($autoload, 2), $path);
        $manifest->build();
        if (!in_array(SmsServiceProvider::class, $manifest->providers(), true)
            || ($manifest->aliases()['Sms'] ?? null) !== Sms::class) {
            throw new RuntimeException('Package discovery failed.');
        }
    } finally {
        unlink($path);
    }
}

$app = new Application(__DIR__.'/..');
$app->instance('config', new Repository(['sms' => ['default' => 'farazsms']]));
Facade::setFacadeApplication($app);
$provider = $app->register(SmsServiceProvider::class);
if (!($provider instanceof SmsServiceProvider)) {
    throw new RuntimeException('Unexpected SMS provider returned by Laravel.');
}
$provider->boot();

if (!(Sms::driver('ippanel')->text('test') instanceof ippanel)
    || !(Sms::pattern('test') instanceof farazsms)
    || !$app['config']->has('sms.drivers.smsir.urlPattern')
    || !SmsServiceProvider::pathsToPublish(SmsServiceProvider::class)) {
    throw new RuntimeException('SMS service registration failed.');
}

if ($app->make(SmsService::class) !== Sms::getFacadeRoot()) {
    throw new RuntimeException('Facade and dependency injection resolved different services.');
}

$app['config']->set('sms.default', 'ippanel');
$app['config']->set('sms.drivers.farazsms', ['apiKey' => 'laravel-key', 'from' => '2000']);
$requests = [];
$httpCode = 200;
$reply = '{"status":"success","data":123}';
$result = Sms::driver('farazsms')->text('hello')->to(['09120000000'])->send();
if ($result['data'] !== 123 || !(Sms::text('test') instanceof ippanel)
    || !in_array('Api-Key: laravel-key', $requests[0]->options[CURLOPT_HTTPHEADER], true)
    || json_decode($requests[0]->options[CURLOPT_POSTFIELDS], true)['line_number'] !== '2000') {
    throw new RuntimeException('Laravel config overrides or facade dispatch failed.');
}

require __DIR__.'/ExampleDriver.php';
$app['config']->set('sms.map.example', Tests\ExampleDriver::class);
$app['config']->set('sms.drivers.example', [
    'urlPattern' => 'https://example.test/templates',
    'from' => '4000',
    'apiKey' => 'example-key',
    'urlNormal' => 'https://example.test/messages',
]);
Sms::driver('example')->text('hello')->to(['09120000000'])->send();
if (count($requests) !== 2 || $requests[1]->url !== 'https://example.test/messages') {
    throw new RuntimeException('Custom driver registration failed.');
}

Sms::driver('example')->pattern('otp')->data(['code' => '123'])->to(['09120000000'])->send();
if (json_decode($requests[1]->options[CURLOPT_POSTFIELDS], true)['message'] !== 'hello'
    || $requests[2]->url !== 'https://example.test/templates'
    || json_decode($requests[2]->options[CURLOPT_POSTFIELDS], true)['code'] !== 'otp') {
    throw new RuntimeException('Overridden text or inherited pattern failed.');
}

if (class_exists(Http::class) && class_exists(\GuzzleHttp\Client::class)) {
    $app['config']->set('sms.drivers.kavenegar.token', 'fake-token');
    $app['config']->set('sms.drivers.kavenegar.urlNormal', 'https://example.test');
    Http::fake(['*' => Http::response('accepted', 200)]);
    $result = Sms::driver('kavenegar')->text('A+B')->to(['09120000000'])->send();
    if ($result !== 'accepted') {
        throw new RuntimeException('Laravel HTTP fake was bypassed.');
    }
} else {
    $app['config']->set('sms.drivers.kavenegar.token', 'test-key');
    Sms::driver('kavenegar')->text('test')->to(['09120000000'])->send();
    if (strpos(end($requests)->url, '/test-key/sms/send.json') === false) {
        throw new RuntimeException('Missing cURL fallback');
    }
}

// Laravel's config cache stores exported PHP arrays and skips provider merges.
$cache = tempnam(sys_get_temp_dir(), 'sms-config-');
try {
    file_put_contents($cache, '<?php return '.var_export($app['config']->all(), true).';');
    $cached = new class(__DIR__.'/..') extends Application {
        public function configurationIsCached(): bool
        {
            return true;
        }
    };
    $cached->instance('config', new Repository(require $cache));
    $cached->register(SmsServiceProvider::class);
    if (!($cached->make('sms')->driver('example')->text('test') instanceof Tests\ExampleDriver)) {
        throw new RuntimeException('Cached driver mapping lost.');
    }
} finally {
    unlink($cache);
}

$app['config']->set('sms.drivers.telnyx.apiKey', 'test-key');
$app['config']->set('sms.drivers.telnyx.from', '+12025550100');
$reply = '{"data":{"id":"test-id"}}';
$result = Sms::driver('telnyx')->text('hello')->to(['+12025550123'])->send();
if ($result['data']['id'] !== 'test-id' || end($requests)->url !== 'https://api.telnyx.com/v2/messages') {
    throw new RuntimeException('International Laravel driver failed.');
}

$result = Sms::driver('telnyx')->pattern('verify-profile')->to(['+12025550123'])->send();
if ($result['data']['id'] !== 'test-id' || end($requests)->url !== 'https://api.telnyx.com/v2/verifications/sms') {
    throw new RuntimeException('International Laravel verification failed.');
}

if (isset($argv[2])) {
    $app['config']->set('sms', require $argv[2]);
    $before = count($requests);
    try {
        $app->make('sms')->text('hello')->to(['09120000000'])->send();
        throw new LogicException('Old Faraz config was accepted');
    } catch (RuntimeException $error) {
        if (strpos($error->getMessage(), 'Legacy Faraz') === false || count($requests) !== $before) {
            throw $error;
        }
    }
    $reply = '[0,[123]]';
    if ($app->make('sms')->driver('ippanel')->text('hello')->to(['09120000000'])->send() !== [123]) {
        throw new RuntimeException('Legacy IPPanel call failed.');
    }
}

echo 'Laravel '.Application::VERSION." integration passed\n";
