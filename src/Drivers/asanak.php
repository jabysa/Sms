<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class asanak extends Driver
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'source' => (string) $this->sender(),
            'destination' => implode(',', $this->numbers),
            'message' => $text,
        ]);
    }

    protected function sendTemplate()
    {
        return $this->post('urlPattern', [
            'destination' => $this->oneRecipient(),
            'template_id' => $this->pattern_code,
            'parameters' => (object) $this->data,
        ]);
    }

    protected function post($endpoint, array $payload)
    {
        $result = $this->jsonResponse($this->postJson($endpoint, $payload + [
            'username' => $this->requireSetting('username'),
            'password' => $this->requireSetting('password'),
        ]));
        if ((int) ($result['meta']['status'] ?? 0) !== 200) {
            throw new \RuntimeException('Asanak rejected the message.');
        }
        return $result;
    }
}
