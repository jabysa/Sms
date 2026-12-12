<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class limosms extends Driver
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'senderNumber' => (string) $this->sender(),
            'message' => $text,
            'mobileNumber' => $this->numbers,
        ]);
    }

    protected function sendTemplate()
    {
        return $this->post('urlPattern', [
            'otpId' => $this->numericTemplate(),
            'replaceToken' => array_map('strval', array_values($this->data)),
            'mobileNumber' => $this->oneRecipient(),
            'send' => true,
        ]);
    }

    protected function post($endpoint, array $payload)
    {
        $result = $this->jsonResponse($this->postJson($endpoint, $payload, [
            'ApiKey: '.$this->requireSetting('apiKey'),
        ]));
        if (($result['success'] ?? $result['Success'] ?? null) === false) {
            throw new \RuntimeException('LimoSMS rejected the message.');
        }
        return $result;
    }
}
