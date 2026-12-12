<?php


namespace Jaby\Sms;

use Illuminate\Support\Facades\Facade;

/**
 * @method static SmsService driver(string $driver)
 * @method static SmsInterface pattern($code = null)
 * @method static SmsInterface text(string $message)
 */
class Sms extends Facade
{
    public static function getFacadeAccessor()
    {
        return 'sms';
    }
}
