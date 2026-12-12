<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\TemplateDriver;

class melipayamak extends TemplateDriver
{
    protected function sendTemplate()
    {
        $values = array_column($this->parameters(), 'value');
        return $this->post('urlPattern', [
            'to' => $this->numbers[0],
            'bodyId' => $this->templateId,
            'text' => implode(';', $values),
        ]);
    }

    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'from' => $this->sender(),
            'to' => implode(',', $this->numbers),
            'text' => $text,
            'isflash' => false,
        ]);
    }

    protected function post($endpoint, array $data)
    {
        $data['username'] = $this->requireSetting('username');
        $data['password'] = $this->requireSetting('password');
        $url = $this->requireSetting($endpoint);
        // Correct only the exact typo published in v1.1.0.
        if ($url === 'ttps://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber') {
            $url = 'h'.$url;
        }
        $response = $this->request($url, http_build_query($data, '', '&'), [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        $result = json_decode($response, true);
        if (isset($result['RetStatus']) && (int) $result['RetStatus'] !== 1) {
            throw new \RuntimeException("{$this->drive} rejected the message.");
        }
        return $response;
    }
}
