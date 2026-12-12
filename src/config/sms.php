<?php

// Laravel loads .env before reading configuration. Plain PHP uses the process environment.
$env = function_exists('env') ? 'env' : static function ($key, $default) {
    $value = getenv($key);
    return $value === false ? $default : $value;
};

return [
    /*
    |--------------------------------------------------------------------------
    | Default Driver
    |--------------------------------------------------------------------------
    |
    | This value determines which of the following Sms Company to use.
    | You can switch to a different driver at runtime.
    |
    */
    'default' => $env('SMS_DRIVER', 'farazsms'),

    // Use the same driver key here and in 'map' below.
    'drivers' => [
        'ippanel' => [
            'apiKey'      => $env('IPPANEL_API_KEY', ''),
            'edgeUrl'     => $env('IPPANEL_EDGE_URL', 'https://edge.ippanel.com/v1/api/send'),
            'username'    => $env('IPPANEL_USERNAME', ''),
            'password'    => $env('IPPANEL_PASSWORD', ''),
            'urlPattern'  => $env('IPPANEL_URL_PATTERN', 'https://ippanel.com/patterns/pattern'),
            'urlNormal'   => $env('IPPANEL_URL_NORMAL', 'https://ippanel.com/services.jspd'),
            'from'        => $env('IPPANEL_FROM', '+983000505'),
        ],
        'farazsms' => [
            'apiKey'      => $env('FARAZSMS_API_KEY', ''),
            'urlPattern'  => $env('FARAZSMS_URL_PATTERN', 'https://api.iranpayamak.com/ws/v1/sms/pattern'),
            'urlNormal'   => $env('FARAZSMS_URL_NORMAL', 'https://api.iranpayamak.com/ws/v1/sms/simple'),
            'from'        => $env('FARAZSMS_FROM', '90008361'),
        ],
        'kavenegar' => [
            'username'    => $env('KAVENEGAR_USERNAME', ''),
            'password'    => $env('KAVENEGAR_PASSWORD', ''),
            'token'       => $env('KAVENEGAR_TOKEN', ''),
            'urlPattern'  => $env('KAVENEGAR_URL_PATTERN', 'https://api.kavenegar.com/v1'),
            'urlNormal'   => $env('KAVENEGAR_URL_NORMAL', 'https://api.kavenegar.com/v1'),
            'from'        => $env('KAVENEGAR_FROM', '2000500666'),
        ],
        'smsir' => [
            'apiKey'      => $env('SMSIR_API_KEY', ''),
            'urlPattern'  => $env('SMSIR_URL_PATTERN', 'https://api.sms.ir/v1/send/verify'),
            'urlNormal'   => $env('SMSIR_URL_NORMAL', 'https://api.sms.ir/v1/send/bulk'),
            'from'        => $env('SMSIR_FROM', '+983000505'),
        ],
        'melipayamak' => [
            'username'    => $env('MELIPAYAMAK_USERNAME', ''),
            'password'    => $env('MELIPAYAMAK_PASSWORD', ''),
            'urlPattern'  => $env('MELIPAYAMAK_URL_PATTERN', 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber'),
            'urlNormal'   => $env('MELIPAYAMAK_URL_NORMAL', 'https://rest.payamak-panel.com/api/SendSMS/SendSMS'),
            'from'        => $env('MELIPAYAMAK_FROM', ''),
        ],
        'ghasedak' => [
            'apiKey'      => $env('GHASEDAK_API_KEY', ''),
            'urlPattern'  => $env('GHASEDAK_URL_PATTERN', 'https://gateway.ghasedak.me/rest/api/v1/WebService/SendOtpSMS'),
            'urlNormal'   => $env('GHASEDAK_URL_NORMAL', 'https://gateway.ghasedak.me/rest/api/v1/WebService/SendBulkSMS'),
            'from'        => $env('GHASEDAK_FROM', ''),
        ],
        'mediana' => [
            'apiKey'      => $env('MEDIANA_API_KEY', ''),
            'urlPattern'  => $env('MEDIANA_URL_PATTERN', 'https://api.mediana.ir/sms/v1/send/pattern'),
            'urlNormal'   => $env('MEDIANA_URL_NORMAL', 'https://api.mediana.ir/sms/v1/send/sms'),
            'from'        => $env('MEDIANA_FROM', ''),
        ],
        'payamresan' => [
            'apiKey'      => $env('PAYAMRESAN_API_KEY', ''),
            'urlPattern'  => $env('PAYAMRESAN_URL_PATTERN', 'https://www.payam-resan.com/uapi/v4/SendTokenSingle'),
            'urlNormal'   => $env('PAYAMRESAN_URL_NORMAL', 'https://www.payam-resan.com/uapi/v4/SendBulk'),
            'from'        => $env('PAYAMRESAN_FROM', ''),
        ],
        'messageway' => [
            'apiKey'      => $env('MESSAGEWAY_API_KEY', ''),
            'urlPattern'  => $env('MESSAGEWAY_URL_PATTERN', 'https://api.msgway.com/send'),
        ],
        'ariaservice' => [
            'apiKey'      => $env('ARIASERVICE_API_KEY', ''),
            'urlPattern'  => $env('ARIASERVICE_URL_PATTERN', 'https://api.ariaservice.net/sms/v1/verify/lookup'),
            'from'        => $env('ARIASERVICE_FROM', ''),
        ],
        'asanak' => [
            'username'    => $env('ASANAK_USERNAME', ''),
            'password'    => $env('ASANAK_PASSWORD', ''),
            'urlPattern'  => $env('ASANAK_URL_PATTERN', 'https://sms.asanak.ir/webservice/v2rest/template'),
            'urlNormal'   => $env('ASANAK_URL_NORMAL', 'https://sms.asanak.ir/webservice/v2rest/sendsms'),
            'from'        => $env('ASANAK_FROM', ''),
        ],
        'limosms' => [
            'apiKey'      => $env('LIMOSMS_API_KEY', ''),
            'urlPattern'  => $env('LIMOSMS_URL_PATTERN', 'https://api.limosms.com/api/sendpatternmessage'),
            'urlNormal'   => $env('LIMOSMS_URL_NORMAL', 'https://api.limosms.com/api/SendSms'),
            'from'        => $env('LIMOSMS_FROM', ''),
        ],
        'niksms' => [
            'username'    => $env('NIKSMS_USERNAME', ''),
            'password'    => $env('NIKSMS_PASSWORD', ''),
            'urlNormal'   => $env('NIKSMS_URL_NORMAL', 'https://niksms.com/api/v2/send/one'),
            'from'        => $env('NIKSMS_FROM', ''),
        ],
        'farapayamak' => [
            'username'    => $env('FARAPAYAMAK_USERNAME', ''),
            'password'    => $env('FARAPAYAMAK_PASSWORD', ''),
            'urlPattern'  => $env('FARAPAYAMAK_URL_PATTERN', 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber'),
            'urlNormal'   => $env('FARAPAYAMAK_URL_NORMAL', 'https://rest.payamak-panel.com/api/SendSMS/SendSMS'),
            'from'        => $env('FARAPAYAMAK_FROM', ''),
        ],
        'payamoon' => [
            'username'    => $env('PAYAMOON_USERNAME', ''),
            'password'    => $env('PAYAMOON_PASSWORD', ''),
            'urlPattern'  => $env('PAYAMOON_URL_PATTERN', 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber2'),
        ],
        'twilio' => [
            'accountSid'  => $env('TWILIO_ACCOUNT_SID', ''),
            'authToken'   => $env('TWILIO_AUTH_TOKEN', ''),
            'apiKey'      => $env('TWILIO_API_KEY', ''),
            'apiSecret'   => $env('TWILIO_API_SECRET', ''),
            'messagingServiceSid' => $env('TWILIO_MESSAGING_SERVICE_SID', ''),
            'urlPattern'  => $env('TWILIO_URL_PATTERN', 'https://api.twilio.com/2010-04-01/Accounts'),
            'urlNormal'   => $env('TWILIO_URL_NORMAL', 'https://api.twilio.com/2010-04-01/Accounts'),
            'from'        => $env('TWILIO_FROM', ''),
        ],
        'vonage' => [
            'apiKey'      => $env('VONAGE_API_KEY', ''),
            'apiSecret'   => $env('VONAGE_API_SECRET', ''),
            'brand'       => $env('VONAGE_BRAND', ''),
            'urlPattern'  => $env('VONAGE_URL_PATTERN', 'https://api.nexmo.com/v2/verify'),
            'urlNormal'   => $env('VONAGE_URL_NORMAL', 'https://rest.nexmo.com/sms/json'),
            'from'        => $env('VONAGE_FROM', ''),
        ],
        'plivo' => [
            'authId'      => $env('PLIVO_AUTH_ID', ''),
            'authToken'   => $env('PLIVO_AUTH_TOKEN', ''),
            'urlPattern'  => $env('PLIVO_URL_PATTERN', 'https://api.plivo.com/v1/Account'),
            'urlNormal'   => $env('PLIVO_URL_NORMAL', 'https://api.plivo.com/v1/Account'),
            'from'        => $env('PLIVO_FROM', ''),
        ],
        'telnyx' => [
            'apiKey'              => $env('TELNYX_API_KEY', ''),
            'messagingProfileId'  => $env('TELNYX_MESSAGING_PROFILE_ID', ''),
            'urlPattern'          => $env('TELNYX_URL_PATTERN', 'https://api.telnyx.com/v2/verifications/sms'),
            'urlNormal'           => $env('TELNYX_URL_NORMAL', 'https://api.telnyx.com/v2/messages'),
            'from'                => $env('TELNYX_FROM', ''),
        ],
        'messagebird' => [
            'accessKey'   => $env('MESSAGEBIRD_ACCESS_KEY', ''),
            'urlPattern'  => $env('MESSAGEBIRD_URL_PATTERN', 'https://rest.messagebird.com/verify'),
            'urlNormal'   => $env('MESSAGEBIRD_URL_NORMAL', 'https://rest.messagebird.com/messages'),
            'from'        => $env('MESSAGEBIRD_FROM', ''),
        ],
    ],

    // Map driver keys to their classes.
    'map' => [
        'ippanel'       => Jaby\Sms\Drivers\ippanel::class,
        'farazsms'      => Jaby\Sms\Drivers\farazsms::class,
        'kavenegar'     => Jaby\Sms\Drivers\kavenegar::class,
        'smsir'         => Jaby\Sms\Drivers\smsir::class,
        'melipayamak'   => Jaby\Sms\Drivers\melipayamak::class,
        'ghasedak'      => Jaby\Sms\Drivers\ghasedak::class,
        'mediana'       => Jaby\Sms\Drivers\mediana::class,
        'payamresan'    => Jaby\Sms\Drivers\payamresan::class,
        'messageway'    => Jaby\Sms\Drivers\messageway::class,
        'ariaservice'   => Jaby\Sms\Drivers\ariaservice::class,
        'asanak'        => Jaby\Sms\Drivers\asanak::class,
        'limosms'       => Jaby\Sms\Drivers\limosms::class,
        'niksms'        => Jaby\Sms\Drivers\niksms::class,
        'farapayamak'   => Jaby\Sms\Drivers\farapayamak::class,
        'payamoon'      => Jaby\Sms\Drivers\payamoon::class,
        'twilio'        => Jaby\Sms\Drivers\twilio::class,
        'vonage'        => Jaby\Sms\Drivers\vonage::class,
        'plivo'         => Jaby\Sms\Drivers\plivo::class,
        'telnyx'        => Jaby\Sms\Drivers\telnyx::class,
        'messagebird'   => Jaby\Sms\Drivers\messagebird::class,
    ],
];
