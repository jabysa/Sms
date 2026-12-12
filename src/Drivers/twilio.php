<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\InternationalDriver;

class twilio extends InternationalDriver
{
    protected function deliver($to, $text)
    {
        return $this->sendMessage('urlNormal', ['From' => $this->sender(), 'To' => $to, 'Body' => $text]);
    }

    protected function sendTemplate()
    {
        $fields = [
            'MessagingServiceSid' => $this->requireSetting('messagingServiceSid'),
            'To' => $this->patternRecipient(),
            'ContentSid' => (string) $this->pattern_code,
        ];
        if ($this->from) {
            $fields['From'] = $this->sender();
        }
        if (!empty($this->data)) {
            $variables = [];
            foreach ($this->data as $key => $value) {
                if (!is_scalar($value) || !preg_match('/^[1-9][0-9]*$/D', (string) $key)) {
                    throw new \InvalidArgumentException('Use positive numbered Twilio variables with scalar values.');
                }
                $variables[$key] = (string) $value;
            }
            $fields['ContentVariables'] = $this->json((object) $variables);
        }
        return $this->sendMessage('urlPattern', $fields);
    }

    private function sendMessage($endpoint, array $fields)
    {
        $account = $this->requireSetting('accountSid');
        $auth = $this->setting('apiKey') || $this->setting('apiSecret')
            ? $this->basicAuth('apiKey', 'apiSecret')
            : $this->basicAuth('accountSid', 'authToken');
        $url = rtrim($this->requireSetting($endpoint), '/').'/'.rawurlencode($account).'/Messages.json';
        $result = $this->form($url, $fields, $auth);
        if (in_array($result['status'] ?? null, ['failed', 'undelivered', 'canceled'], true)) {
            throw new \RuntimeException('Twilio rejected the message.');
        }
        return $this->accepted($result, $result['sid'] ?? null);
    }
}
