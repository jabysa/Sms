<p align="center">
  <img src="https://raw.githubusercontent.com/jabysa/Sms/main/resources/images/icon.png" alt="Jaby SMS logo" width="128">
</p>

# Jaby SMS — SMS and OTP for PHP and Laravel

[![Packagist version][ico-version]][link-packagist]
[![Scrutinizer Code Quality][ico-quality]][link-scrutinizer]
[![Total downloads][ico-download]][link-packagist]
[![MIT license][ico-license]](LICENSE)

Send text messages and one-time passwords (OTP) from standalone PHP or a
Laravel application. Choose from **20 SMS gateways** with one API for recipients,
senders and approved templates. Use the Laravel facade or create a PHP service
with a configuration array.

[Installation](#install) · [Providers](#providers) · [Standalone PHP](#standalone-php) · [Laravel](#laravel) · [Upgrade from 1.x](UPGRADE.md)

## Install

Install the stable package from [Packagist](https://packagist.org/packages/jaby/sms).
For existing 1.x applications, read [the upgrade guide](UPGRADE.md) first.

```bash
composer require jaby/sms
```

Version 2 supports PHP 7.4 and 8.0–8.6 with cURL and JSON. Composer selects
a compatible release using the PHP platform and dependency constraints.
Laravel is optional. An existing Laravel application discovers the service
provider and facade through the package metadata. No installer plugin is required.

| Laravel | PHP versions in the compatibility suite |
| --- | --- |
| Standalone | 7.4, 8.0–8.6 |
| 6.2+ within 6.x, 7.x | 7.4, 8.0 |
| 8.x | 7.4, 8.0, 8.1 |
| 9.x | 8.0–8.2 |
| 10.x | 8.1–8.3 |
| 11.x | 8.2–8.4 |
| 12.x | 8.2–8.5 |
| 13.x | 8.3–8.6 |

Tests use compatible patch releases. Compatibility with older runtimes
does not extend their upstream security support.

## Providers

Pass the driver key to `$sms->driver('kavenegar')` in standalone PHP or
`Sms::driver('kavenegar')` in Laravel.

### Iranian SMS gateways

| Provider | Driver key | Text messages | Templates |
| --- | --- | --- | --- |
| Faraz SMS | `farazsms` | Yes | Yes |
| IPPanel | `ippanel` | Yes | Yes |
| Kavenegar | `kavenegar` | Yes | Yes |
| SMS.ir | `smsir` | Yes | Yes |
| MeliPayamak | `melipayamak` | Yes | Yes |
| Ghasedak | `ghasedak` | Yes | Yes |
| Mediana | `mediana` | Yes | Yes |
| Payam Resan | `payamresan` | Yes | Yes |
| MessageWay | `messageway` | No | Yes |
| AriaService | `ariaservice` | No | Yes |
| Asanak | `asanak` | Yes | Yes |
| LimoSMS | `limosms` | Yes | Yes |
| NikSMS | `niksms` | Yes | No |
| FaraPayamak | `farapayamak` | Yes | Yes |
| Payamoon | `payamoon` | No | Yes |

### International SMS gateways

| Provider | Driver key | Text messages | Templates |
| --- | --- | --- | --- |
| Twilio | `twilio` | Yes | Content templates |
| Vonage | `vonage` | Yes | Verify OTP |
| Plivo | `plivo` | Yes | Verify OTP |
| Telnyx | `telnyx` | Yes | Verify OTP |
| MessageBird | `messagebird` | Yes | Verify OTP |

The [provider reference](PROVIDERS.md) lists credentials, supported operations,
template formats and response types for each driver. The default is `farazsms`.
For IPPanel accounts select `ippanel`.

### International SMS example

With `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN` and `TWILIO_FROM` configured,
send to a number including its country code. Replace the example recipient
with an authorized test number.

```php
require __DIR__.'/vendor/autoload.php';

$sms = new Jaby\Sms\SmsService();
$result = $sms->driver('twilio')->text('Order 123 is ready.')
    ->to(['+12025550123'])->send();
```

### International templates and OTP

Since 2.1, use `pattern()` with one international number. For Twilio, set
`TWILIO_MESSAGING_SERVICE_SID` and pass a Content SID with numbered variables.

```php
$sms->driver('twilio')->pattern($contentSid)
    ->data([1 => 'Anna', 2 => '123'])->to([$phone])->send();
```

Vonage, Plivo, Telnyx and MessageBird generate the OTP through Verify.
See the [five examples and setup instructions](PROVIDERS.md#international-templates-and-otp)
for the expected pattern values and response IDs.

## Standalone PHP

Composer installs the package without Laravel. Pass partial settings to `SmsService`.
Each instance keeps its own configuration. Explicit settings override process
environment variables, which override package defaults. PHP does not load a
`.env` file automatically.

```php
require __DIR__.'/vendor/autoload.php';

use Jaby\Sms\SmsService;

$sms = new SmsService([
    'default' => 'farazsms',
    'drivers' => [
        'farazsms' => [
            'apiKey' => getenv('FARAZSMS_API_KEY'),
            'from' => '90008361',
        ],
    ],
]);

$sms->text('Hello')->to(['09120000000'])->send();
$sms->driver('farazsms')->pattern('login')
    ->data(['code' => '0123'])->to(['09120000000'])->send();
```

With environment variables already configured, use `new SmsService()`.
For a separate PHP configuration file, pass its returned array with
`new SmsService(require __DIR__.'/sms.php')`.

## Laravel

Use `Jaby\Sms\Sms` as the facade or inject `Jaby\Sms\SmsService` into a constructor.
Laravel discovers the provider and facade automatically. Publish the package configuration with

```bash
php artisan vendor:publish --provider='Jaby\Sms\SmsServiceProvider'
```

Keep driver settings in `config/sms.php`. Each `env()` call uses its second argument
when the environment variable is unset. Replace sample credentials before sending.
Use `SMS_DRIVER` to select the default or call `Sms::driver()` at runtime.

```php
'default' => env('SMS_DRIVER', 'farazsms'),

'drivers' => [
    'farazsms' => [
        'apiKey'      => env('FARAZSMS_API_KEY', ''),
        'urlPattern'  => env('FARAZSMS_URL_PATTERN', 'https://api.iranpayamak.com/ws/v1/sms/pattern'),
        'urlNormal'   => env('FARAZSMS_URL_NORMAL', 'https://api.iranpayamak.com/ws/v1/sms/simple'),
        'from'        => env('FARAZSMS_FROM', '90008361'),
    ],
    // ...
],
```

Environment keys start with the uppercase driver name followed by an underscore.
For example, use `IPPANEL_USERNAME`, `KAVENEGAR_TOKEN`, `SMSIR_API_KEY` or `MELIPAYAMAK_FROM`.

### Upgrading Faraz SMS

If you published `config/sms.php`, replace its `drivers.farazsms` entry with the example above.
Set `FARAZSMS_API_KEY` and `FARAZSMS_FROM` in `.env` using your Faraz key and authorized line.
Refresh cached configuration with `php artisan config:clear`.
Remove the old username and password and replace both IPPanel URLs with the Faraz URLs above.
To keep using IPPanel, move your previous credentials and sender to `drivers.ippanel`
and change the default and any explicit driver calls to `ippanel`.

Use recipient strings like `09120000000`. A text message sends one request for all recipients.
Patterns send one request per recipient in order. A single request returns the decoded
response as an associative array, including any warnings. Multiple pattern requests
return a list of responses. A failed request throws `RuntimeException` and stops the batch.
Earlier recipients may already have received the message, so check before retrying.

## How to use


Each call to `driver()` returns a separate selection. Chain it with `text()` or
`pattern()`, or keep the returned service to reuse that selection. Calling
`Sms::text()` directly always uses the configured default.

```php
Sms::text('Hello')->to(['09120000000'])->send();

Sms::driver('ippanel')->text('Hello')->from('+983000505')->to(['09120000000'])->send();

Sms::driver('farazsms')->pattern('your-pattern-code')
    ->data(['name' => $name, 'code' => $code])
    ->to(['09120000000'])->send();

Sms::driver('kavenegar')->pattern('login')->data(['token' => $code])
    ->to(['09120000000'])->send();

Sms::driver('smsir')->pattern()->templateId(123)
    ->data([['name' => 'CODE', 'value' => $code]])
    ->to(['09120000000'])->send();
```

SMS.ir and MeliPayamak use a numeric template ID and a list of name/value pairs.
Passing a code to `pattern($code)` overrides the first value. MeliPayamak uses
the order of the values. These two drivers and Kavenegar accept one recipient
per template request. Use HTTPS endpoints and an authorized sender.

Invalid inputs throw `InvalidArgumentException`. Missing credentials, connection
failures and unsuccessful HTTP responses throw `RuntimeException`. A timeout
can occur after the provider has accepted a message. Check delivery before retrying.

## Add a driver

### 1. Create a class

Choose the existing driver that matches your provider's API. For example, if
only the text payload differs from Faraz SMS, create
`app/Packages/Sms/MyDriver.php` in your application.

```php
<?php

namespace App\Packages\Sms;

use Jaby\Sms\Drivers\farazsms;

class MyDriver extends farazsms
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'to' => $this->numbers,
            'message' => $text,
        ]);
    }
}
```

This example keeps the parent's constructor, chaining, validation, authentication,
response handling and pattern delivery. If the entire API matches, an empty
`class MyDriver extends farazsms {}` inherits both delivery methods.
Override `sendTemplate()` to change patterns or `post()` to change how this
provider sends both requests.

### 2. Configure the driver

Add the class under `map` and its settings under `drivers` using the same key.
Keep the other entries in your published Laravel `config/sms.php`. In standalone
PHP, pass the same configuration array to `new SmsService($config)`.

```php
'map' => [
    // Existing entries...
    'my_driver' => App\Packages\Sms\MyDriver::class,
],
'drivers' => [
    // Existing entries...
    'my_driver' => [
        'apiKey' => env('MY_DRIVER_API_KEY', ''),
        'from' => env('MY_DRIVER_FROM', '4000'),
        'urlNormal' => env('MY_DRIVER_URL_NORMAL', 'https://example.test/messages'),
        'urlPattern' => env('MY_DRIVER_URL_PATTERN', 'https://example.test/templates'),
    ],
],
```

Replace the example URLs with your provider's endpoints. In plain PHP use
`getenv()` or explicit values in place of Laravel's `env()`. Each driver reads
its own settings, including credentials and URLs, even when it inherits behavior.

```php
Sms::driver('my_driver')->text('Hello')->to(['09120000000'])->send();
Sms::driver('my_driver')->pattern('login')->data(['code' => '0123'])
    ->to(['09120000000'])->send();
```

For standalone PHP, replace `Sms::driver(...)` with `$sms->driver(...)`.

For a completely different API, extend `Jaby\Sms\Driver` and implement the
operations your provider supports. See [QueryDriver](tests/QueryDriver.php)
for GET and PUT examples with custom fields. The generic base class provides
chaining and validation. Only a concrete provider supplies default delivery
behavior. [ExampleDriver](tests/ExampleDriver.php) demonstrates a single override.

## Tests

In a source checkout, run `composer install` with development dependencies.
Use `composer lint` for PHP_CodeSniffer and `composer test` for the driver suite
and standalone PHP test. Run `composer audit` to check installed dependencies.
The suite checks all 20 drivers, configuration, message formatting, authentication and error handling.
It uses fake credentials and intercepts cURL calls locally, including the Laravel 6 fallback for Kavenegar.
It does not boot Laravel or send SMS messages.

To test Composer installations, run these scripts from the package checkout.
The first project should require only `jaby/sms`. The second should also require
`laravel/framework`. Use a Composer path repository to test a local checkout.

```bash
php tests/standalone.php /path/to/plain/vendor/autoload.php
php tests/laravel.php /path/to/laravel/vendor/autoload.php
```

If Laravel is installed in this checkout, `composer test:laravel` runs the same
integration test using the local autoloader.

Run the same isolated Composer fixtures as CI for compatible Laravel majors.

```bash
sh tests/fixtures/install.sh plain 11 12 13
sh tests/fixtures/upgrade.sh
```

The first example assumes PHP 8.4. The upgrade test requires the V1.1.0 Git
tag. Docker users can run `sh tests/fixtures/docker.sh 7.4 8.0 8.1 8.2 8.3 8.4 8.5 8.6`.
The [workflow](.github/workflows/tests.yml) defines the combinations.

## Security

If you discover any security related issues, please email jaber_sabzali@yahoo.com instead of using the issue tracker.

## Credits

- [jaber_sabzali][link-author]

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.

[ico-version]: https://img.shields.io/packagist/v/jaby/sms.svg?style=flat-square
[ico-quality]: https://scrutinizer-ci.com/g/jabysa/Sms/badges/quality-score.png?b=main
[ico-download]: https://img.shields.io/packagist/dt/jaby/sms.svg?color=%23F18&style=flat-square
[ico-license]: https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square

[link-packagist]: https://packagist.org/packages/jaby/sms
[link-scrutinizer]: https://scrutinizer-ci.com/g/jabysa/Sms/?branch=main
[link-author]: https://github.com/jabysa
[link-contributors]: ../../contributors
