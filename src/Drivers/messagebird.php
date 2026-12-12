<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\VerifyDriver;

class messagebird extends VerifyDriver
{
    protected function sendTemplate()
    {
        if (strpos((string) $this->pattern_code, '%token') === false) {
            throw new \InvalidArgumentException('MessageBird templates must contain %token.');
        }
        $fields = [
            'recipient' => substr($this->patternRecipient(), 1),
            'type' => 'sms',
            'template' => (string) $this->pattern_code,
        ];
        if ($this->from) {
            $fields['originator'] = $this->sender();
        }
        $result = $this->form($this->requireSetting('urlPattern'), $fields,
            'Authorization: AccessKey '.$this->requireSetting('accessKey'));
        return $this->acceptedVerification($result, $result['id'] ?? null);
    }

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
