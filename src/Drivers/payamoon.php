<?php

namespace Jaby\Sms\Drivers;

class payamoon extends melipayamak
{
    protected function sendText($text)
    {
        throw new \BadMethodCallException('Payamoon supports approved templates only in this driver.');
    }
}
