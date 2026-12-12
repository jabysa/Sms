<?php

namespace Jaby\Sms;

use InvalidArgumentException;

abstract class VerifyDriver extends InternationalDriver
{
    protected function validatePattern()
    {
        parent::validatePattern();
        if (!empty($this->data)) {
            throw new InvalidArgumentException("{$this->drive} Verify generates the code and does not accept data().");
        }
    }

    protected function acceptedVerification(array $response, $id)
    {
        $status = $response['data']['status'] ?? $response['status'] ?? null;
        if (!empty($response['errors']) || !empty($response['error']) || in_array($status, ['failed', 'rejected', 'expired', 'invalid', 'error'], true)) {
            throw new \RuntimeException("{$this->drive} rejected the verification request.");
        }
        if (!is_string($id) || trim($id) === '') {
            throw new \RuntimeException("{$this->drive} did not return a verification ID.");
        }
        return $response;
    }
}
