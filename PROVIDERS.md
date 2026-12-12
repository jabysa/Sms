# SMS provider reference

The key in the first column selects a driver in `$sms->driver($key)` or
`Sms::driver($key)`. The links point to provider documentation or SDKs.
Use the exact account and authorized line for the selected provider.
A dash means this driver does not implement the operation.

| Driver | Credentials | Text | Pattern input | Result |
| --- | --- | --- | --- | --- |
| [farazsms](https://panel.iranpayamak.com/web-service-llms.txt) | apiKey, from | Multiple | Code and named fields, one request per recipient | Decoded array or list of arrays |
| [ippanel](https://github.com/ippanelcom/Edge-Document/blob/main/docs/send/webservice.md) | apiKey, from for Edge | Multiple | [Pattern code](https://github.com/ippanelcom/Edge-Document/blob/main/docs/send/pattern.md) and named fields, one recipient | Decoded array for Edge |
| [kavenegar](https://github.com/kavenegar/kavenegar-php/blob/master/src/KavenegarApi.php) | token, from for text | Multiple | Template name, required token, optional token2, token3, token10, token20 and type | Raw response |
| [smsir](https://api.sms.ir/swagger/index.html) | apiKey, from for text | Multiple | Numeric templateId and name/value pairs | Object for text, raw response for verify |
| [melipayamak](https://github.com/Melipayamak/melipayamak-php/blob/master/src/SmsRest.php) | username, password, from for text | Multiple | Numeric templateId and ordered name/value pairs | Raw response |
| [ghasedak](https://ghasedak.me/docs) | apiKey, from for text | Multiple | Template name and named fields, multiple recipients | Decoded array |
| [mediana](https://apidoc.mediana.ir/) | apiKey, from | Multiple | Pattern code and named fields | Decoded array |
| [payamresan](https://github.com/Mojeshahr/sms-webservice-spec/blob/main/specs/v4/openapi.yaml) | apiKey, numeric from for text | Multiple | Template key, up to ten values in order | Decoded array |
| [messageway](https://github.com/MessageWay/MessageWayPHP/blob/main/src/MessageWayAPI.php) | apiKey | — | Numeric template code and ordered values | Decoded array with referenceID |
| [ariaservice](https://api.ariaservice.net/sms/v1/openapi.json) | apiKey, optional from | — | Approved template ID or name and named tokens | Decoded array with message_id |
| [asanak](https://asanak.com/api-docs/sms/multiple) | username, password, from for text | Multiple | [Template ID and named parameters](https://asanak.com/api-docs/sms/template-send) | Decoded array |
| [limosms](https://api.limosms.com/swagger/v1/swagger.json) | apiKey, from for text | Multiple | Numeric OTP ID and ordered values | Decoded array |
| [niksms](https://niksms.com/fa/api-sms/471/sendone) | username, password, from | Single | — | Raw response |
| [farapayamak](https://docs.farapayamak.ir/webservice-rest/rest-sending/rest-send-sms) | username, password, from for text | Multiple | [Numeric templateId](https://docs.farapayamak.ir/webservice-rest/rest-shared-number/rest-base-service-number) and ordered name/value pairs | Raw response |
| [payamoon](https://www.payamoon.ir/api-webservice) | username, password | — | Numeric templateId and ordered name/value pairs via BaseServiceNumber2 | Raw response |
| [twilio](https://www.twilio.com/docs/messaging/api/message-resource) | accountSid, authToken or API key pair | Per recipient | Content SID, messagingServiceSid and optional numbered variables | sid |
| [vonage](https://developer.vonage.com/en/api/sms) | apiKey, apiSecret | Per recipient | Verify template ID and brand | messages (text) or request_id (OTP) |
| [plivo](https://www.plivo.com/docs/messaging/api/message/send-a-message/) | authId, authToken | Per recipient | Verify application UUID | message_uuid (text) or session_uuid (OTP) |
| [telnyx](https://developers.telnyx.com/api-reference/messages/send-a-message) | apiKey | Per recipient | Verify profile ID | data.id |
| [messagebird](https://developers.messagebird.com/api/sms-messaging/) | accessKey | Per recipient | Verify template containing %token | id |

Patterns use a single recipient unless stated otherwise. The table describes
implemented operations. Unsupported operations throw `BadMethodCallException`.
A successful HTTP response alone does not prove delivery. Check provider-specific
statuses, particularly for raw responses. The automated suite uses simulated
responses and never contacts an SMS provider.

## International SMS

For text messages, set `from` to a provider-approved sender and use
international numbers such as `+12025550123`. All recipients are checked before
sending. A single recipient returns one decoded response. Multiple recipients
produce one request per number and an ordered list of responses. A failure
stops the remaining sends. Check provider logs before retrying a partial batch.

| Driver | Environment settings |
| --- | --- |
| Twilio | `TWILIO_ACCOUNT_SID`, `TWILIO_FROM` and either `TWILIO_AUTH_TOKEN` or both `TWILIO_API_KEY` (key SID) and `TWILIO_API_SECRET` |
| Vonage | `VONAGE_API_KEY`, `VONAGE_API_SECRET`, `VONAGE_FROM` |
| Plivo | `PLIVO_AUTH_ID`, `PLIVO_AUTH_TOKEN`, `PLIVO_FROM` |
| Telnyx | `TELNYX_API_KEY`, `TELNYX_FROM`, optionally `TELNYX_MESSAGING_PROFILE_ID` |
| MessageBird | `MESSAGEBIRD_ACCESS_KEY`, `MESSAGEBIRD_FROM` |

Twilio prefers the API key pair when supplied. Its URL setting ends at
`/Accounts`. Plivo's ends at `/Account`. Their drivers append the account ID
and message path. Verify country coverage and sender registration with the
provider before switching production traffic.

### International templates and OTP

Use one international number per call. Keep template choices in your application
and never accept a raw message template from a public request. The same calls
work with `Sms::driver()` in Laravel. If you published a 2.0 configuration,
merge the new settings from [sms.php](src/config/sms.php) and refresh cached config.

**[Twilio Content](https://www.twilio.com/docs/content/send-templates-created-with-the-content-template-builder)**
requires `messagingServiceSid` (`TWILIO_MESSAGING_SERVICE_SID`). Use an SMS-compatible
Content SID. Number variables from 1 and omit `data()` for static content.
If configured, `from` selects a specific sender. The response includes `sid`.

```php
$result = $sms->driver('twilio')->pattern($contentSid)
    ->data([1 => 'Anna', 2 => '0123'])->to([$phone])->send();
```

**Verify** generates the code for the four examples below. Choose the example
for your account. Omit `data()` and keep the returned ID for the provider's
code verification API. This package initiates the SMS only. An accepted request
does not confirm delivery or prove that the user entered the code.

| Driver | Setup | Response ID |
| --- | --- | --- |
| [Vonage](https://developer.vonage.com/en/verify/guides/custom-templates) | Set `brand` (`VONAGE_BRAND`) and configure a Verify v2 SMS template for the account locale. Vonage may use its default if the localized template is missing. | `request_id` |
| [Plivo](https://docs.plivo.com/docs/programmable-api/verify/sessions) | Enable Verify and configure the template on the Verify application. | `session_uuid` |
| [Telnyx](https://telnyx.com/release-notes/self-serve-custom-templates-verify) | Assign the approved template to a Verify profile. Pass the profile ID, distinct from the messaging profile ID. | `data.id` |
| [MessageBird](https://developers.messagebird.com/api/verify/) | Include the literal `%token` placeholder. The optional `from` sets the originator. | `id` |

```php
$vonage = $sms->driver('vonage')->pattern($templateId)->to([$phone])->send();
$plivo = $sms->driver('plivo')->pattern($appUuid)->to([$phone])->send();
$telnyx = $sms->driver('telnyx')->pattern($verifyProfileId)->to([$phone])->send();
$bird = $sms->driver('messagebird')->pattern('Your login code is %token')->to([$phone])->send();
```

Verify or custom templates may require account activation. On HTTP errors the
driver throws `RuntimeException` with the HTTP status as its code. Check provider
logs and account permissions before retrying. No driver retries as free text.

## Configuration

Use the keys in [sms.php](src/config/sms.php). For example, `drivers.mediana.apiKey`
uses `MEDIANA_API_KEY` and `drivers.mediana.from` uses `MEDIANA_FROM`. URL overrides
use `URL_NORMAL` and `URL_PATTERN`. Only set these to trusted HTTPS endpoints.
Payam Resan v4 accepts a sandbox base URL ending in `/uapi/v4/sandbox`.
Override both endpoints, retaining `/SendBulk` and `/SendTokenSingle`.

For IPPanel Edge, set `IPPANEL_API_KEY` and an international sender such as
`+983000505`. Local Iranian mobile recipients are converted to international format.
Without an API key the driver uses legacy username/password endpoints and returns
the text response's data field or the raw pattern result. Legacy pattern URLs
include credentials. Do not log request URLs.

## Examples

Keep phone numbers and verification codes as strings, including leading zeros.
Use the parameter format required by your approved template.

```php
$sms->driver('asanak')->text('Hello')->to(['09120000000'])->send();

$sms->driver('mediana')->pattern('login')
    ->data(['code' => '0123'])->to(['09120000000'])->send();

$sms->driver('limosms')->pattern(123)
    ->data(['0123', 'Ali'])->to(['09120000000'])->send();

$sms->driver('farapayamak')->pattern()->templateId(123)
    ->data([['name' => 'CODE', 'value' => '0123']])
    ->to(['09120000000'])->send();
```

For numeric `templateId()` drivers, passing `pattern($code)` replaces the first
parameter. Passing `pattern()` preserves it, or generates a six-digit code when
the first value is explicitly null. Use your own code when your application
must store and verify it.

## Optional live check

This check can incur a charge. Use a test account and a recipient you control.
Export the provider credentials and sender as process environment variables.
Set `SMS_TEST_DRIVER`, `SMS_TEST_RECIPIENT` and exactly one of `SMS_TEST_TEXT` or
`SMS_TEST_PATTERN`. Patterns take `SMS_TEST_DATA` as JSON in the format above.
For drivers that use `templateId()`, put the numeric ID in `SMS_TEST_PATTERN`.
Run `php tests/live.php --send-one-sms` from the checkout to make one request.
Check delivery in the provider panel before retrying. CI never runs this script.
