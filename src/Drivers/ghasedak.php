<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class ghasedak extends Driver
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'message' => $text,
            'lineNumber' => $this->sender(),
            'receptors' => $this->numbers,
            'clientReferenceId' => bin2hex(random_bytes(8)),
        ]);
    }

    protected function sendTemplate()
    {
        $inputs = [];
        foreach ($this->data as $name => $value) {
            $inputs[] = ['param' => (string) $name, 'value' => (string) $value];
        }
        return $this->post('urlPattern', [
            'receptors' => array_map(static fn($number) => [
                'mobile' => $number, 'clientReferenceId' => bin2hex(random_bytes(8)),
            ], $this->numbers),
            'templateName' => $this->pattern_code,
            'inputs' => $inputs,
        ]);
    }

    protected function post($endpoint, array $payload)
    {
        $result = $this->jsonResponse($this->postJson($endpoint, $payload, [
            'ApiKey: '.$this->requireSetting('apiKey'),
        ]));
        if (($result['IsSuccess'] ?? $result['isSuccess'] ?? null) !== true) {
            throw new \RuntimeException('Ghasedak rejected the message.');
        }
        return $result;
    }
}
