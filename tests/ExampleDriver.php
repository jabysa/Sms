<?php

namespace Tests;

use Jaby\Sms\Drivers\farazsms;

class ExampleDriver extends farazsms
{
    protected function sendText($text)
    {
        return $this->post('urlNormal', [
            'to' => $this->numbers,
            'message' => $text,
        ]);
    }
}
