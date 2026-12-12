<?php

namespace Jaby\Sms;

class SmsService
{
    protected $driver;
    private $config;
    private $resolveConfig;

    public function __construct(array $config = [], $resolveConfig = null)
    {
        $defaults = require __DIR__.'/config/sms.php';
        $this->config = array_replace_recursive($defaults, $config);
        $this->resolveConfig = $resolveConfig;
    }

    public function driver($key)
    {
        // The facade caches the service, so a selection belongs to this chain only.
        $selected = clone $this;
        $selected->driver = $key;
        return $selected;
    }

    public function text($text)
    {
        return $this->drive('text', [$text]);
    }

    public function pattern($code = null)
    {
        return $this->drive('pattern', [$code]);
    }

    public function drive($key, $params = [])
    {
        return call_user_func_array([$this->makeDriver(), $key], $params);
    }

    private function makeDriver()
    {
        $config = $this->config;
        if ($this->resolveConfig) {
            $config = array_replace_recursive($config, ($this->resolveConfig)());
        }
        $name = $this->driver ?? $config['default'];
        $settings = $config['drivers'][$name] ?? [];
        $class = $config['map'][$name] ?? null;
        if (!is_string($class) || !is_subclass_of($class, SmsInterface::class)) {
            throw new \InvalidArgumentException("Unknown or invalid SMS driver: $name");
        }

        return is_subclass_of($class, Driver::class)
            ? new $class($settings)
            : new $class();
    }
}
