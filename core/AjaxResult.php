<?php
namespace DayTidy;

use DayTidy\Assets;

class AjaxResult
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
            return new self(
                (bool) ($result[0] ?? false),
                (string) ($result[1] ?? ''),
                (array) ($result[2] ?? [])
            );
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
     * @return mixed[]
     */
    public function response(): array
    {
        $response = [
            'success' => (int) $this->success,
            'message' => $this->message,
            'data' => $this->data,
        ];
        $assets = Assets::frontendManifest();
        if ($assets) $response['assets'] = $assets;
        return $response;
    }
}
