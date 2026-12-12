# Upgrading from 1.1 to 2.x

## Before changing dependencies

1. Keep `jaby/sms` at `^1.1` and commit your existing lock file if you need
   to stay on version 1. Review open constraints such as `*` and any applications
   tracking `dev-main`. An unconstrained update can select a new major.
2. Back up your published configuration and record which provider actually
   receives each message. Check scheduled jobs and queue workers too.
3. Version 2 needs PHP 7.4 or 8.x with cURL and JSON. Laravel is optional.
   If your app depended on this package to pull in Laravel, require Laravel
   directly before upgrading.
4. After release, preview the update with `composer require 'jaby/sms:^2.0' --dry-run`.
   Test the migration in staging before running the command without `--dry-run`.

## Choose the account before sending

The v1 default `farazsms` sent through IPPanel. The new driver refuses the old
IPPanel URLs before making a request. There is no automatic provider switch.

- For IPPanel, copy the prior username, password and sender to `drivers.ippanel`.
  Change the default and explicit driver calls to `ippanel`. Leave `IPPANEL_API_KEY`
  unset for the legacy path. Set it only when switching to Edge.
- For Faraz SMS, replace the published Faraz entry with the one in
  [the package configuration](src/config/sms.php). Set `FARAZSMS_API_KEY` and
  `FARAZSMS_FROM`. Remove the two old IPPanel URLs. Update templates to the
  codes and field names approved by Faraz.
- Review the published MeliPayamak URL. The exact v1.1.0 `ttps://` typo is
  corrected at request time. Replace it with `https://` in your copy too.

Merge changes into your existing config. Publishing with `--force` can overwrite
credentials and custom drivers. Refresh cached config and restart long-lived workers.

## Changes to check in application code

- Keep the result of `$selected = Sms::driver('ippanel')` or chain the send.
  Later calls to the facade use the default again.
- Faraz returns decoded responses. A pattern with multiple recipients yields
  a list and may stop after partial delivery. Avoid blind retries.
- Check [provider results and inputs](PROVIDERS.md). Kavenegar now submits
  form data by POST. Its lookup requires `data(['token' => $code])`. SMS.ir
  sends JSON and includes the API key for both bulk and verification.
- Invalid input and unsupported operations throw exceptions. Transport failures,
  non-2xx status codes and detected provider rejections throw RuntimeException.
  Custom endpoints must use HTTPS.
- Existing SmsInterface implementations and map keys remain supported.
  Use SmsService to resolve drivers with their configuration. If you instantiate
  a built-in class directly, pass its settings array to the constructor.

## Rollback

Restore the previous composer.json, composer.lock and published configuration
together, then run `composer install` and refresh Laravel's config cache.
Reconcile previously accepted messages before restarting paused jobs.
