<?php

namespace Jaby\Sms;

use InvalidArgumentException;
use RuntimeException;

abstract class InternationalDriver extends Driver
{
    protected function validateRecipients()
    {
        parent::validateRecipients();
        // Validate the entire batch before making the first billable request.
        foreach ($this->numbers as $number) {
            if (!preg_match('/^\+?[1-9][0-9]{1,14}$/D', $number)) {
                throw new InvalidArgumentException('Use an international number including the country code.');
            }
        }
    }

    protected function validatePattern()
    {
        parent::validatePattern();
        $this->oneRecipient();
    }

    protected function patternRecipient()
    {
        return '+'.ltrim($this->oneRecipient(), '+');
    }

    protected function sendText($text)
    {
        $responses = [];
        foreach ($this->numbers as $number) {
            $responses[] = $this->deliver('+'.ltrim($number, '+'), (string) $text);
        }

        return count($responses) === 1 ? $responses[0] : $responses;
    }

    abstract protected function deliver($to, $text);

    protected function basicAuth($id, $secret)
    {
        return 'Authorization: Basic '.base64_encode($this->requireSetting($id).':'.$this->requireSetting($secret));
    }

    protected function form($url, array $fields, $authorization)
    {
        return $this->jsonResponse($this->request($url, http_build_query($fields, '', '&', PHP_QUERY_RFC3986), [
            'Content-Type: application/x-www-form-urlencoded',
            $authorization,
        ]));
    }

    protected function accepted(array $response, $id)
    {
        if (!is_string($id) || trim($id) === '') {
            throw new RuntimeException("{$this->drive} did not return a message ID.");
        }
        return $response;
    }
}
