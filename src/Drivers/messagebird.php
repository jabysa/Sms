<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\InternationalDriver;

class messagebird extends InternationalDriver
{
    protected function deliver($to, $text)
    {
        $result = $this->form($this->requireSetting('urlNormal'), [
            'originator' => $this->sender(),
            'recipients' => substr($to, 1),
            'body' => $text,
            'datacoding' => 'auto',
        ], 'Authorization: AccessKey '.$this->requireSetting('accessKey'));
        if (!empty($result['errors']) || !empty($result['recipients']['totalDeliveryFailedCount'])) {
            throw new \RuntimeException('MessageBird rejected the message.');
        }
        return $this->accepted($result, $result['id'] ?? null);
    }
}
