<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\InternationalDriver;

class twilio extends InternationalDriver
{
    protected function deliver($to, $text)
    {
        $account = $this->requireSetting('accountSid');
        $auth = $this->setting('apiKey') || $this->setting('apiSecret')
            ? $this->basicAuth('apiKey', 'apiSecret')
            : $this->basicAuth('accountSid', 'authToken');
        $url = rtrim($this->requireSetting('urlNormal'), '/').'/'.rawurlencode($account).'/Messages.json';
        $result = $this->form($url, ['From' => $this->sender(), 'To' => $to, 'Body' => $text], $auth);
        if (in_array($result['status'] ?? null, ['failed', 'undelivered', 'canceled'], true)) {
            throw new \RuntimeException('Twilio rejected the message.');
        }
        return $this->accepted($result, $result['sid'] ?? null);
    }
}
