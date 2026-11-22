<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use JsonException;
use stdClass;

/** Canonical JSON with a separate native-integer mode for booking selections and server data. */
final class Canonical
{
    /** @param mixed $value */
    public static function idempotencyKey($value): string
    {
        if (!is_string($value) || !preg_match('/^[A-Za-z0-9_-]{16,128}$/D', $value))
            throw new ServiceError(ServiceError::INVALID_ARGUMENT);
        return $value;
    }

    private string $source;
    private int $offset = 0;
    private string $integerLimit;
    private bool $wireNumbers;

    private function __construct(string $source, bool $nativeIntegers, bool $wireNumbers)
    {
        $this->source = $source;
        $this->wireNumbers = $wireNumbers;
        $this->integerLimit = $nativeIntegers ? (string) PHP_INT_MAX : '9007199254740991';
    }

    public static function parse(string $source, bool $nativeIntegers = false, bool $wireNumbers = false): stdClass
    {
        if (strlen($source) > 262144 || PHP_INT_SIZE < 8) self::invalid();
        $parser = new self($source, $nativeIntegers, $wireNumbers);
        try { $value = $parser->value(0); }
        catch (JsonException $error) { self::invalid(); }

        $parser->space();
        if (!($value instanceof stdClass) || $parser->offset !== strlen($source)) self::invalid();
        return $value;
    }

    /** @param mixed $value */
    public static function encode($value, bool $nativeIntegers = false): string
    {
        if ($value instanceof stdClass)
        {
            $properties = get_object_vars($value);
            uksort($properties, static function ($left, $right): int
            {
                return strcmp(self::utf16((string) $left), self::utf16((string) $right));
            });
            $parts = [];
            foreach ($properties as $key => $property)
                $parts[] = self::encode((string) $key) . ':' . self::encode($property, $nativeIntegers);
            return '{' . implode(',', $parts) . '}';
        }

        if (is_array($value))
        {
            if (array_values($value) !== $value) self::invalid();
            return '[' . implode(',', array_map(static fn($item): string => self::encode($item, $nativeIntegers), $value)) . ']';
        }

        if (!$nativeIntegers && is_int($value) && ($value > 9007199254740991 || $value < -9007199254740991)) self::invalid();
        if (!is_null($value) && !is_bool($value) && !is_int($value) && !is_string($value)) self::invalid();
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_LINE_TERMINATORS);
    }

    public static function hash(stdClass $value, bool $nativeIntegers = false): string
    {
        return hash('sha256', self::encode($value, $nativeIntegers));
    }

    private static function utf16(string $value): string
    {
        if (extension_loaded('mbstring') && function_exists('mb_convert_encoding'))
            return mb_convert_encoding($value, 'UTF-16BE', 'UTF-8');
        if (function_exists('iconv'))
        {
            $result = iconv('UTF-8', 'UTF-16BE', $value);
            if (is_string($result)) return $result;
        }

        throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
    }

    /** @return stdClass|list<mixed>|string|int|float|bool|null */
    private function value(int $depth)
    {
        if ($depth > 32) self::invalid();
        $this->space();
        $char = $this->source[$this->offset] ?? '';
        if ($char === '{') return $this->collection(true, $depth);
        if ($char === '[') return $this->collection(false, $depth);
        if ($char === '"') return $this->string();
        if (!preg_match('/\G(?:true|false|null|-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?(?:[eE][+-]?[0-9]+)?)/',
            $this->source, $matches, 0, $this->offset)) self::invalid();
        $token = $matches[0];
        $this->offset += strlen($token);
        if ($token === 'true') return true;
        if ($token === 'false') return false;
        if ($token === 'null') return null;
        try { return $this->integer($token); }
        catch (ServiceError $error)
        {
            // A2A envelope metadata may contain fractional numbers. Command validators
            // still require native exact integers and the shared canonical value types.
            if (!$this->wireNumbers) throw $error;
            $number = (float) $token;
            if (!is_finite($number)) throw $error;
            return $number;
        }
    }

    private function integer(string $token): int
    {
        // Check the decimal lexeme before any conversion. JSON Schema integers include 1.0 and 1e0.
        if (!preg_match('/^(-?)([0-9]+)(?:\.([0-9]+))?(?:[eE]([+-]?[0-9]+))?$/D', $token, $parts))
            self::invalid();
        $fraction = $parts[3] ?? '';
        $digits = ltrim($parts[2] . $fraction, '0');
        if ($digits === '') return 0;
        $exponent = $parts[4] ?? '0';
        $magnitude = ltrim($exponent, '+-0');
        if (strlen($magnitude) > 6) self::invalid();
        $shift = (int) $exponent - strlen($fraction);
        if ($shift < 0)
        {
            if (-$shift >= strlen($digits) || trim(substr($digits, $shift), '0') !== '') self::invalid();
            $digits = substr($digits, 0, $shift);
        }

        $limitLength = strlen($this->integerLimit);
        if (strlen($digits) + max(0, $shift) > $limitLength) self::invalid();
        if ($shift > 0) $digits .= str_repeat('0', $shift);
        if (strlen($digits) === $limitLength && strcmp($digits, $this->integerLimit) > 0) self::invalid();
        return ($parts[1] === '-' ? -1 : 1) * (int) $digits;
    }

    /** @return stdClass|list<mixed> */
    private function collection(bool $object, int $depth)
    {
        $this->offset++;
        $end = $object ? '}' : ']';
        $result = $object ? new stdClass() : [];
        if ($this->take($end)) return $result;
        do
        {
            if ($object)
            {
                $this->space();
                $key = $this->string();
                if ($key === '' || $key[0] === "\0" || property_exists($result, $key) || !$this->take(':')) self::invalid();
                $result->{$key} = $this->value($depth + 1);
            }
            else $result[] = $this->value($depth + 1);
        }
        while ($this->take(','));
        if (!$this->take($end)) self::invalid();
        return $result;
    }

    private function string(): string
    {
        if (($this->source[$this->offset] ?? '') !== '"') self::invalid();
        $start = $this->offset++;
        $length = strlen($this->source);
        while ($this->offset < $length)
        {
            $char = $this->source[$this->offset++];
            if ($char === '\\') $this->offset++;
            else if ($char === '"')
                return json_decode(substr($this->source, $start, $this->offset - $start), false, 2, JSON_THROW_ON_ERROR);
        }

        self::invalid();
    }

    private function take(string $char): bool
    {
        $this->space();
        if (($this->source[$this->offset] ?? '') !== $char) return false;
        $this->offset++;
        return true;
    }

    private function space(): void
    {
        $this->offset += strspn($this->source, " \t\r\n", $this->offset);
    }

    /** @return never */
    private static function invalid(): void
    {
        throw new ServiceError(ServiceError::INVALID_ARGUMENT);
    }
}
