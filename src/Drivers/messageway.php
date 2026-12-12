<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\Driver;

class messageway extends Driver
{
    protected function sendTemplate()
    {
        $result = $this->jsonResponse($this->postJson('urlPattern', [
            'method' => 'sms',
            'templateID' => $this->numericTemplate(),
            'mobile' => $this->oneRecipient(),
            'params' => array_map('strval', array_values($this->data)),
        ], ['apiKey: '.$this->requireSetting('apiKey')]));
        if (($result['status'] ?? null) === 'error' || empty($result['referenceID'])) {
            throw new \RuntimeException('MessageWay rejected the message.');
        }
        return $result;
    }
}
