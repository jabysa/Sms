<?php

namespace Jaby\Sms;

use InvalidArgumentException;

abstract class TemplateDriver extends Driver
{
    protected $templateId;

    public function templateId($templateId = null)
    {
        $this->templateId = $templateId;
        return $this;
    }

    protected function validatePattern()
    {
        if (count($this->numbers) !== 1) {
            throw new InvalidArgumentException('Templates require one recipient.');
        }
        if (!filter_var($this->templateId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            throw new InvalidArgumentException('A positive templateId is required.');
        }
        if (empty($this->data)) {
            throw new InvalidArgumentException('Template data is required.');
        }
    }

    protected function parameters()
    {
        $parameters = array_values($this->data);
        foreach ($parameters as $i => $parameter) {
            $this->validateParameter($parameter);
            $value = $parameter['value'];
            if ($i === 0) {
                $value = $this->pattern_code ?? $value ?? random_int(100000, 999999);
            }
            if (!is_scalar($value) || trim((string) $value) === '') {
                throw new InvalidArgumentException('Invalid parameter value.');
            }
            $parameters[$i]['value'] = (string) $value;
        }
        return $parameters;
    }

    private function validateParameter($parameter)
    {
        $name = is_array($parameter) ? ($parameter['name'] ?? null) : null;
        if (!is_string($name) || trim($name) === '') {
            throw new InvalidArgumentException('Each parameter requires a name.');
        }
        if (!array_key_exists('value', $parameter)) {
            throw new InvalidArgumentException('Each parameter requires a value.');
        }
    }
}
