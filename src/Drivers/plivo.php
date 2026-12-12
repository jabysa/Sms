<?php

namespace Jaby\Sms\Drivers;

use Jaby\Sms\InternationalDriver;

class plivo extends InternationalDriver
{
    protected function deliver($to, $text)
    {
        $url = rtrim($this->requireSetting('urlNormal'), '/').'/'.rawurlencode($this->requireSetting('authId')).'/Message/';
        $body = $this->json(['src' => $this->sender(), 'dst' => substr($to, 1), 'text' => $text]);
        $result = $this->jsonResponse($this->request($url, $body, [
            'Content-Type: application/json',
            $this->basicAuth('authId', 'authToken'),
        ]));
        return $this->accepted($result, $result['message_uuid'][0] ?? null);
    }
}
