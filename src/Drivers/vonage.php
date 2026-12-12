<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\VerifyDriver;

class vonage extends VerifyDriver
{
    protected function sendTemplate()
    {
        $result = $this->jsonResponse($this->postJson('urlPattern', [
            'brand' => $this->requireSetting('brand'),
            'template_id' => (string) $this->pattern_code,
            'workflow' => [['channel' => 'sms', 'to' => substr($this->patternRecipient(), 1)]],
        ], [$this->basicAuth('apiKey', 'apiSecret')]));
        return $this->acceptedVerification($result, $result['request_id'] ?? null);
    }

    protected function deliver($to, $text)
    {
        $result = $this->form($this->requireSetting('urlNormal'), [
            'from' => $this->sender(),
            'to' => substr($to, 1),
            'text' => $text,
            'type' => preg_match('/[^\x00-\x7F]/', $text) ? 'unicode' : 'text',
        ], $this->basicAuth('apiKey', 'apiSecret'));
        $message = $result['messages'][0] ?? [];
        if (!in_array($message['status'] ?? null, ['0', 0], true)) {
            throw new \RuntimeException('Vonage rejected the message.');
        }
        return $this->accepted($result, $message['message-id'] ?? null);
    }
}
