<?php

namespace Jaby\Sms\Drivers;

use RuntimeException;

trait Requests
{
    abstract protected function requireSetting($key, $value = null);

    abstract protected function json($value);

    protected function validateUrl($url)
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new RuntimeException("Configure a valid HTTPS URL for {$this->drive}.");
        }
    }

    protected function postJson($endpoint, array $payload, array $headers = [])
    {
        $headers[] = 'Content-Type: application/json';
        return $this->request($this->requireSetting($endpoint), $this->json($payload), $headers);
    }

    protected function jsonResponse($response)
    {
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid JSON response from {$this->drive}.");
        }
        return $decoded;
    }

    protected function request($url, $body = null, array $headers = [])
    {
        return $this->http($body === null ? 'GET' : 'POST', $url, $body, $headers);
    }

    protected function http($method, $url, $body = null, array $headers = [])
    {
        $this->validateUrl($url);
        $options = $this->requestOptions($method, $body, $headers);
        $handler = curl_init($url);
        if ($handler === false || !curl_setopt_array($handler, $options)) {
            throw new RuntimeException("Cannot initialize {$this->drive} request.");
        }
        $response = curl_exec($handler);
        if ($response === false) {
            throw new RuntimeException("{$this->drive} connection failed: ".curl_error($handler));
        }
        $status = curl_getinfo($handler, CURLINFO_HTTP_CODE);
        return $this->checkedResponse($status, $response);
    }

    private function requestOptions($method, $body, array $headers)
    {
        $method = strtoupper($method);
        if (!preg_match('/^[A-Z]+$/D', $method)) {
            throw new \InvalidArgumentException('Invalid HTTP method.');
        }
        $options = [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
        } elseif ($method !== 'GET' || $body !== null) {
            $options[CURLOPT_CUSTOMREQUEST] = $method;
        }
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        return $options;
    }

    protected function checkedResponse($status, $response)
    {
        if ($status < 200 || $status >= 300 || trim($response) === '') {
            $reason = PHP_VERSION_ID >= 80000
                ? require __DIR__.'/http-error.php8'
                : ([401 => 'authentication failed', 403 => 'access denied', 429 => 'rate limited'][$status] ?? 'request failed');
            throw new RuntimeException("{$this->drive} $reason (HTTP $status).", $status);
        }
        return $response;
    }
}
