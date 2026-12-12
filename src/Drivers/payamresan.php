<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class payamresan extends Driver
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'text' => $text,
            'sender' => (int) $this->sender(),
            'recipients' => array_map(static fn($number) => ['destination' => (int) $number], $this->numbers),
        ]);
    }

    protected function sendTemplate()
    {
        if (count($this->data) > 10) {
            throw new \InvalidArgumentException('Payam Resan supports at most ten template parameters.');
        }

        $payload = [
            'templateKey' => $this->pattern_code,
            'destination' => (int) $this->oneRecipient(),
        ];
        foreach (array_values($this->data) as $i => $value) {
            $payload['p'.($i + 1)] = (string) $value;
        }
        return $this->post('urlPattern', $payload);
    }

    protected function post($endpoint, array $payload)
    {
        $payload['apiKey'] = $this->requireSetting('apiKey');
        $result = $this->jsonResponse($this->postJson($endpoint, $payload));
        if (($result['success'] ?? null) !== true) {
            throw new \RuntimeException('Payam Resan rejected the message.');
        }
        return $result;
    }
}
