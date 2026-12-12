<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class niksms extends Driver
{
    protected function sendText($text)
    {
        $fields = [
            'username' => $this->requireSetting('username'),
            'password' => $this->requireSetting('password'),
            'senderNumber' => $this->sender(),
            'message' => $text,
            'recipient' => $this->oneRecipient(),
            'localId' => random_int(1, 2147483647),
        ];
        return $this->request($this->requireSetting('urlNormal'), http_build_query($fields, '', '&'), [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
    }
}
