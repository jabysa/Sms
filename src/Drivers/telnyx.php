<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\VerifyDriver;

class telnyx extends VerifyDriver
{
    protected function sendTemplate()
    {
        $result = $this->jsonResponse($this->postJson('urlPattern', [
            'phone_number' => $this->patternRecipient(),
            'verify_profile_id' => (string) $this->pattern_code,
        ], ['Authorization: Bearer '.$this->requireSetting('apiKey')]));
        return $this->acceptedVerification($result, $result['data']['id'] ?? null);
    }

    protected function deliver($to, $text)
    {
        $payload = ['from' => $this->sender(), 'to' => $to, 'text' => $text, 'type' => 'SMS'];
        if ($this->setting('messagingProfileId')) {
            $payload['messaging_profile_id'] = $this->setting('messagingProfileId');
        }
        $result = $this->jsonResponse($this->postJson('urlNormal', $payload, [
            'Authorization: Bearer '.$this->requireSetting('apiKey'),
        ]));
        if (!empty($result['errors']) || ($result['data']['to'][0]['status'] ?? null) === 'sending_failed') {
            throw new \RuntimeException('Telnyx rejected the message.');
        }
        return $this->accepted($result, $result['data']['id'] ?? null);
    }
}
