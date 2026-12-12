<?php

namespace Jaby\Sms;

use InvalidArgumentException;
use Jaby\Sms\Drivers\Requests;
use BadMethodCallException;
use RuntimeException;

abstract class Driver implements SmsInterface
{
    use Requests;

    protected $drive;
    private array $settings;
    protected $from;
    protected $method;
    protected $text;
    protected $pattern_code;
    protected $numbers = [];
    protected $data = [];

    public function __construct(array $settings = [])
    {
        $this->drive = $this->drive ?? basename(str_replace('\\', '/', static::class));
        $this->settings = $settings;
        $this->from = $this->setting('from');
    }

    protected function setting($key, $default = null)
    {
        return $this->settings[$key] ?? $default;
    }

    public function text($text)
    {
        $this->method = 'text';
        $this->text = $text;
        return $this;
    }

    public function pattern($pattern_code = null)
    {
        $this->method = 'pattern';
        $this->pattern_code = $pattern_code;
        return $this;
    }

    public function data(array $data)
    {
        $this->data = $data;
        return $this;
    }

    public function from($from)
    {
        $this->from = $from;
        return $this;
    }

    public function to(array $numbers)
    {
        $this->numbers = array_values($numbers);
        return $this;
    }

    public function send()
    {
        return $this->method === 'pattern' ? $this->sendPattern() : $this->message($this->text);
    }

    public function message($text)
    {
        $this->validateMessage($text);
        return $this->sendText($text);
    }

    public function sendPattern()
    {
        $this->validateRecipients();
        $this->validatePattern();
        return $this->sendTemplate();
    }

    protected function sendText($text)
    {
        throw new BadMethodCallException("{$this->drive} does not support text messages.");
    }

    protected function sendTemplate()
    {
        throw new BadMethodCallException("{$this->drive} does not support patterns.");
    }

    protected function validatePattern()
    {
        if (!is_scalar($this->pattern_code) || trim((string) $this->pattern_code) === '') {
            throw new InvalidArgumentException("{$this->drive} requires a pattern code.");
        }
    }

    protected function validateRecipients()
    {
        if (empty($this->numbers)) {
            throw new InvalidArgumentException('Set recipients before sending.');
        }
        foreach ($this->numbers as $index => $number) {
            if ((!is_int($number) && !is_string($number)) || !preg_match('/^\+?[0-9]+$/D', trim((string) $number))) {
                throw new InvalidArgumentException('Invalid recipient at index '.$index);
            }
            $this->numbers[$index] = trim((string) $number);
        }
    }

    protected function validateMessage($text)
    {
        $this->validateRecipients();
        if (!is_scalar($text) || trim((string) $text) === '') {
            throw new InvalidArgumentException('Message text is required.');
        }
    }

    protected function oneRecipient()
    {
        if (count($this->numbers) !== 1) {
            throw new InvalidArgumentException("{$this->drive} requires one recipient.");
        }
        return $this->numbers[0];
    }

    protected function numericTemplate()
    {
        if (!filter_var($this->pattern_code, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            throw new InvalidArgumentException('A positive numeric template ID is required.');
        }
        return (int) $this->pattern_code;
    }

    protected function sender()
    {
        return $this->requireSetting('from', $this->from);
    }

    protected function requireSetting($key, $value = null)
    {
        if (func_num_args() === 1) {
            $value = $this->setting($key);
        }
        if (!is_scalar($value) || trim((string) $value) === '' || preg_match('/[\r\n]/', (string) $value)) {
            throw new RuntimeException("Configure sms.drivers.{$this->drive}.$key before sending.");
        }
        return $value;
    }

    protected function json($value)
    {
        $encoded = json_encode($value);
        if ($encoded === false) {
            throw new InvalidArgumentException(json_last_error_msg());
        }
        return $encoded;
    }
}
