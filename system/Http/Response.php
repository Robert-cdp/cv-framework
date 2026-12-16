<?php declare(strict_types=1);

namespace CV\System\Http;

final class Response
{
    public function __construct(
        private string $content = '',
        private int $status = 200,
        private array $headers = ['Content-Type' => 'text/html; charset=UTF-8']
    ) {}

    public static function html(string $b, int $s = 200): self
    {
        return new self($b, $s);
    }

    public static function json(array|object $d, int $s = 200): self
    {
        return new self(json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $s, ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public static function redirect(string $u, int $s = 302): self
    {
        return new self('', $s, ['Location' => $u]);
    }

    public function content(): string
    {
        return $this->content;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);

            foreach ($this->headers as $key => $value) {
                header($key . ': ' . $value);
            }
        }
        echo $this->content;
    }
}
