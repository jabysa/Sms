<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class ippanel extends Driver
{
    protected function sendTemplate()
    {
        if ($this->setting('apiKey')) {
            return $this->edge([
                'sending_type' => 'pattern',
                'recipients' => [$this->international($this->oneRecipient())],
                'code' => (string) $this->pattern_code,
                'params' => (object) $this->data,
            ]);
        }
        $body = $this->json($this->data);
        $query = http_build_query([
            'username' => $this->requireSetting('username'),
            'password' => $this->requireSetting('password'),
            'from' => $this->sender(),
            'to' => $this->json($this->numbers),
            'input_data' => $body,
            'pattern_code' => $this->pattern_code,
        ], '', '&', PHP_QUERY_RFC3986);
        return $this->request($this->setting('urlPattern').'?'.$query, $body, ['Content-Type: application/json']);
    }

    protected function sendText($text)
    {
        if ($this->setting('apiKey')) {
            return $this->edge([
                'sending_type' => 'webservice',
                'message' => $text,
                'params' => ['recipients' => array_map([$this, 'international'], $this->numbers)],
            ]);
        }
        // services.jspd reads form fields. Only the recipient list is JSON.
        $body = http_build_query([
            'uname' => $this->requireSetting('username'),
            'pass' => $this->requireSetting('password'),
            'from' => $this->sender(),
            'message' => $text,
            'to' => $this->json($this->numbers),
            'op' => 'send',
        ], '', '&', PHP_QUERY_RFC3986);
        $response = $this->request($this->requireSetting('urlNormal'), $body, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        return $this->legacyMessageIds($response);
    }

    private function legacyMessageIds($response)
    {
        $result = json_decode($response);
        if (!is_array($result) || !isset($result[0], $result[1])) {
            throw new \RuntimeException('IPPanel returned an invalid response.');
        }
        if (!in_array($result[0], [0, '0'], true)) {
            $code = is_numeric($result[0]) ? (int) $result[0] : 0;
            throw new \RuntimeException('IPPanel rejected the message.', $code);
        }
        return $result[1];
    }

    protected function international($number)
    {
        if (preg_match('/^09[0-9]{9}$/D', $number)) {
            return '+98'.substr($number, 1);
        }
        if (!preg_match('/^\+[1-9][0-9]{6,14}$/D', $number)) {
            throw new \InvalidArgumentException('IPPanel Edge requires international numbers or Iranian mobile numbers.');
        }
        return $number;
    }

    protected function edge(array $payload)
    {
        $payload['from_number'] = $this->international($this->sender());
        $result = $this->jsonResponse($this->postJson('edgeUrl', $payload, [
            'Authorization: '.$this->requireSetting('apiKey'),
        ]));
        if (($result['meta']['status'] ?? null) !== true) {
            throw new \RuntimeException('IPPanel Edge rejected the message.');
        }
        return $result;
    }
}
