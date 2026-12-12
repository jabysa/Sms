<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class mediana extends Driver
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', ['messageText' => $text]);
    }

    protected function sendTemplate()
    {
        $this->oneRecipient();
        return $this->post('urlPattern', [
            'patternCode' => (string) $this->pattern_code,
            'parameters' => (object) $this->data,
        ]);
    }

    protected function post($endpoint, array $payload)
    {
        $result = $this->jsonResponse($this->postJson($endpoint, $payload + [
            'sendingNumber' => (string) $this->sender(),
            'recipients' => $this->numbers,
        ], ['X-API-KEY: '.$this->requireSetting('apiKey')]));
        if (($result['data']['succeed'] ?? null) !== true) {
            throw new \RuntimeException('Mediana rejected the message.');
        }
        return $result;
    }
}
