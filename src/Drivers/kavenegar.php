<?php

namespace Jaby\Sms\Drivers;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Jaby\Sms\Driver;

class kavenegar extends Driver
{
    public $token;

    public function __construct(array $settings = [])
    {
        parent::__construct($settings);
        $this->token = $this->setting('token');
    }

    protected function sendTemplate()
    {
        if (!isset($this->data['token']) || trim((string) $this->data['token']) === '') {
            throw new \InvalidArgumentException('Kavenegar lookup requires token.');
        }
        return $this->post($this->setting('urlPattern'), 'verify/lookup', [
            'receptor' => $this->oneRecipient(),
            'template' => $this->pattern_code,
        ] + $this->data);
    }

    protected function sendText($text)
    {
        return $this->post($this->setting('urlNormal', $this->setting('urlPattern')), 'sms/send', [
            'receptor' => implode(',', $this->numbers),
            'sender' => $this->sender(),
            'message' => $text,
        ]);
    }

    protected function post($base, $path, array $params)
    {
        $token = $this->requireSetting('token', $this->token ?: $this->setting('password'));
        $url = rtrim((string) $base, '/').'/'.rawurlencode($token).'/'.$path.'.json';
        // Older Laravel installations may have the facade but no Guzzle client.
        if (!class_exists(Http::class) || !Http::getFacadeApplication() || !class_exists(\GuzzleHttp\Client::class)) {
            $response = $this->request($url, http_build_query($params, '', '&', PHP_QUERY_RFC3986), [
                'Content-Type: application/x-www-form-urlencoded',
            ]);
            return $this->checkResult($response);
        }

        $this->validateUrl($url);
        try {
            $response = Http::timeout(20)->asForm()->post($url, $params);
        } catch (ConnectionException $error) {
            // The provider URL contains the token and message.
            throw new \RuntimeException('Kavenegar connection failed.');
        }
        return $this->checkResult($this->checkedResponse($response->status(), $response->body()));
    }

    protected function checkResult($response)
    {
        $result = json_decode($response, true);
        if (isset($result['return']['status']) && (int) $result['return']['status'] !== 200) {
            throw new \RuntimeException('Kavenegar rejected the message.');
        }
        return $response;
    }
}
