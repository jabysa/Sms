<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\VerifyDriver;

class plivo extends VerifyDriver
{
    protected function sendTemplate()
    {
        $result = $this->postToAccount('urlPattern', 'Verify/Session/', [
            'recipient' => substr($this->patternRecipient(), 1),
            'app_uuid' => (string) $this->pattern_code,
            'channel' => 'sms',
        ]);
        return $this->acceptedVerification($result, $result['session_uuid'] ?? null);
    }

    protected function deliver($to, $text)
    {
        $result = $this->postToAccount('urlNormal', 'Message/', ['src' => $this->sender(), 'dst' => substr($to, 1), 'text' => $text]);
        return $this->accepted($result, $result['message_uuid'][0] ?? null);
    }

    private function postToAccount($endpoint, $path, array $payload)
    {
        $url = rtrim($this->requireSetting($endpoint), '/').'/'.rawurlencode($this->requireSetting('authId')).'/'.$path;
        return $this->jsonResponse($this->request($url, $this->json($payload), [
            'Content-Type: application/json',
            $this->basicAuth('authId', 'authToken'),
        ]));
    }
}
