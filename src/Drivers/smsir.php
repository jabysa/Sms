<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\TemplateDriver;

class smsir extends TemplateDriver
{
    protected function sendTemplate()
    {
        $parameters = $this->parameters();
        return $this->post('urlPattern', [
            'mobile' => $this->numbers[0],
            'templateId' => (int) $this->templateId,
            'parameters' => $parameters,
        ]);
    }

    protected function sendText($text)
    {
        return json_decode($this->post('urlNormal', [
            'lineNumber' => (int) $this->sender(),
            'messageText' => (string) $text,
            'mobiles' => $this->numbers,
            'sendDateTime' => null,
        ]));
    }

    protected function post($endpoint, array $body)
    {
        $apiKey = $this->requireSetting('apiKey');
        $response = $this->postJson($endpoint, $body, [
            'X-API-KEY: '.$apiKey,
        ]);
        $result = json_decode($response);
        if (!isset($result->status) || !in_array($result->status, [1, '1'], true)) {
            throw new \RuntimeException('SMS.ir rejected the message or returned an invalid response.');
        }
        return $response;
    }
}
