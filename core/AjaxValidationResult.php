<?php
namespace DayTidy;

class AjaxValidationResult
{
    private bool $valid;

    /**
     * @var string[]
     */
    private array $errors;

    /**
     * @param string[] $errors
     */
    private function __construct(bool $valid, array $errors = [])
    {
        $this->valid = $valid;
        $this->errors = array_values($errors);
    }

    public static function valid(): self
    {
        return new self(true);
    }

    /**
     * @param string[] $errors
     */
    public static function fromState(bool $valid, array $errors): self
    {
        return new self($valid, $errors);
    }

    /**
     * @param string[] $errors
     */
    public static function invalid(array $errors): self
    {
        return new self(false, $errors);
    }

    /**
     * @param mixed $result
     */
    public static function from($result): self
    {
        if ($result instanceof self) return $result;

        if (is_array($result))
        {
            return new self((bool) ($result[0] ?? false), (array) ($result[1] ?? []));
        }

        return self::invalid([]);
    }

    public function addError(string $error): self
    {
        if ($error !== '')
        {
            $this->valid = false;
            $this->errors[] = $error;
        }

        return $this;
    }

    public function validRequest(): bool
    {
        return $this->valid;
    }

    /**
     * @return array{bool, string[]}
     */
    public function toArray(): array
    {
        return [$this->valid, $this->errors];
    }

    /**
     * @return string[]
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
