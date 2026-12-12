<?php

namespace Tests;

use Jaby\Sms\Driver;

class QueryDriver extends Driver
{
    protected function sendText($text)
    {
        $account = rawurlencode($this->requireSetting('account'));
        $url = $this->requireSetting('baseUrl').'/accounts/'.$account.'/send';
        $query = http_build_query([
            'destinations' => implode(',', $this->numbers),
            'content' => $text,
        ], '', '&', PHP_QUERY_RFC3986);

        return $this->http('GET', $url.'?'.$query, null, $this->headers());
    }

    protected function sendTemplate()
    {
        $url = $this->requireSetting('baseUrl').'/templates/'.rawurlencode($this->pattern_code);
        $body = http_build_query([
            'phones' => $this->numbers,
            'variables' => $this->data,
        ], '', '&');

        return $this->http('PUT', $url, $body, array_merge($this->headers(), [
            'Content-Type: application/x-www-form-urlencoded',
        ]));
    }

    private function headers()
    {
        return ['Authorization: Bearer '.$this->requireSetting('accessToken')];
    }
}
