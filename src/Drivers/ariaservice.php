<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class ariaservice extends Driver
{
    protected function sendTemplate()
    {
        $payload = [
            'receptor' => $this->oneRecipient(),
            'template' => $this->pattern_code,
            'tokens' => (object) array_map('strval', $this->data),
        ];
        if ($this->from) {
            $payload['from'] = (string) $this->sender();
        }
        $result = $this->jsonResponse($this->postJson('urlPattern', $payload, [
            'Authorization: Bearer '.$this->requireSetting('apiKey'),
        ]));
        if (!isset($result['message_id'])) {
            throw new \RuntimeException('AriaService did not return a message ID.');
        }
        return $result;
    }
}
