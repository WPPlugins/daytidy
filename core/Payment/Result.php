<?php

namespace DayTidy\Payment;

use DayTidy\Assets;

class Result
{
    private bool $success;

    private string $message;

    /**
     * @var mixed[]
     */
    private array $data;

    /**
     * @param mixed[] $data
     */
    private function __construct(bool $success, string $message = '', array $data = [])
    {
        $this->success = $success;
        $this->message = $message;
        $this->data = $data;
    }

    /**
     * @param mixed[] $data
     */
    public static function success(string $message = '', array $data = []): self
    {
        return new self(true, $message, $data);
    }

    /**
     * @param mixed[] $data
     */
    public static function failure(string $message = '', array $data = []): self
    {
        return new self(false, $message, $data);
    }

    /**
     * @param mixed $result
     */
    public static function from($result): self
    {
        if ($result instanceof self) return $result;

        if (is_array($result))
        {
            $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : [];

            foreach (['id', 'url', 'html'] as $key)
            {
                if (isset($result[$key]) && !array_key_exists($key, $data)) $data[$key] = $result[$key];
            }

            return new self((bool) ($result['success'] ?? false), (string) ($result['message'] ?? ''), $data);
        }

        return self::failure();
    }

    public function successful(): bool
    {
        return $this->success;
    }

    public function message(): string
    {
        return $this->message;
    }

    /**
     * @return mixed[]
     */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function value(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function response(): array
    {
        $response = [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->data,
        ];
        $assets = Assets::frontendManifest();
        if ($assets) $response['assets'] = $assets;
        return $response;
    }
}
