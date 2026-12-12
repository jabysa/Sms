# Changelog

## 2.1.3 (2026-12-12)

- [#7](https://github.com/jabysa/Sms/issues/7) separated HTTP options, template validation and IPPanel response parsing from delivery logic.
- Added tests for cURL initialization failures and malformed template inputs. Scrutinizer now loads optional Laravel dependencies during analysis.

## 2.1.2 (2026-12-12)

- Fixed [#6](https://github.com/jabysa/Sms/issues/6) by running the project's PHP_CodeSniffer 3.13.6 or later in the 3.x series instead of the vulnerable Scrutinizer fallback.
- Added development dependency audits and shared PHP checks to Scrutinizer and GitHub Actions. Consumer dependencies and SMS behavior are unchanged.

## 2.1.1 (2026-12-12)

- Fixed [#5](https://github.com/jabysa/Sms/issues/5). Legacy IPPanel text requests now use URL-encoded form fields so the gateway can read the credentials. The recipient list remains JSON inside the form.
- Numeric provider errors are available via `RuntimeException::getCode()`. Existing configuration, pattern sends and IPPanel Edge requests are unchanged.

## 2.1.0 (2026-12-12)

- Added single-recipient Twilio Content templates and Verify SMS initiation for Vonage, Plivo, Telnyx and MessageBird.
- Kept existing text calls and credentials compatible. See [pattern settings and examples](PROVIDERS.md#international-templates-and-otp).

## 2.0.0 (2026-12-12)

- Added standalone PHP support and optional Laravel discovery with the existing Sms facade.
- Added the PHP 7.4–8.6 and Laravel 6–13 test matrix, isolated consumer tests and a v1.1 upgrade fixture.
- Added ten Iranian drivers and five international drivers (Twilio, Vonage, Plivo, Telnyx and MessageBird) and documented their [supported operations](PROVIDERS.md).
- Updated Faraz SMS to its independent API, added IPPanel Edge and retained explicit legacy IPPanel configuration.
- Updated Kavenegar, SMS.ir and MeliPayamak requests, sender handling, validation and network error reporting.
- Shared driver behavior through inheritance. Keep custom class mappings in `map` and options in `drivers`.
- Review [migration requirements](UPGRADE.md) before switching an existing application.

## V1.1.0 (2025-05-17)

- Added MeliPayamak support.
