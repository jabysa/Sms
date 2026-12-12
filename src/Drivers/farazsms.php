<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class farazsms extends Driver
{
    protected function sendTemplate()
    {
        $responses = [];
        foreach ($this->numbers as $recipient) {
            $responses[] = $this->post('urlPattern', [
                'code' => (string) $this->pattern_code,
                'recipient' => $recipient,
                'attributes' => (object) $this->data,
            ]);
        }

        return count($responses) === 1 ? $responses[0] : $responses;
    }

    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'text' => (string) $text,
            'recipients' => $this->numbers,
        ]);
    }

    protected function post($endpoint, array $payload)
    {
        $payload += [
            'line_number' => (string) $this->sender(),
            'number_format' => 'english',
        ];
        $url = $this->setting($endpoint);
        if ($url && preg_match('/(^|\.)ippanel\.com\.?$/i', (string) parse_url($url, PHP_URL_HOST))) {
            throw new \RuntimeException('Legacy Faraz configuration: select ippanel or set the Faraz apiKey and IranPayamak URLs.');
        }
        $response = $this->postJson($endpoint, $payload, [
            'Api-Key: ' . $this->requireSetting('apiKey'),
            'Accept: application/json',
        ]);
        $result = json_decode($response, true);
        if (($result['status'] ?? null) !== 'success') {
            $message = $result['message'] ?? 'Invalid or unsuccessful response';
            throw new \RuntimeException("Faraz SMS: " . (is_string($message) ? $message : json_encode($message)));
        }

        return $result;
    }
}
