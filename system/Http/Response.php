<?php

declare(strict_types=1);

namespace CV\System\Http;

use JsonException;

/** HTTP response value object. */
final class Response
{
    /** @param array<string,string|list<string>> $headers */
    public function __construct(
        private readonly string $content = '',
        private readonly int $status = 200,
        private readonly array $headers = ['Content-Type' => 'text/html; charset=UTF-8']
    ) {
        if ($status < 100 || $status > 599) throw new \InvalidArgumentException('Invalid HTTP status code.');
    }

    public static function make(string $content = '', int $status = 200, array $headers = []): self
    {
        return new self($content, $status, $headers ?: ['Content-Type' => 'text/html; charset=UTF-8']);
    }
    public static function html(string $content, int $status = 200, array $headers = []): self
    {
        return new self($content, $status, array_merge(['Content-Type' => 'text/html; charset=UTF-8'], $headers));
    }
    public static function text(string $content, int $status = 200, array $headers = []): self
    {
        return new self($content, $status, array_merge(['Content-Type' => 'text/plain; charset=UTF-8'], $headers));
    }
    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        $content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return new self($content, $status, array_merge(['Content-Type' => 'application/json; charset=UTF-8'], $headers));
    }
    public static function redirect(string $url, int $status = 302): self
    {
        if (!in_array($status, [301, 302, 303, 307, 308], true)) throw new \InvalidArgumentException('Invalid redirect status.');
        return new self('', $status, ['Location' => $url]);
    }
    public static function noContent(): self
    {
        return new self('', 204, []);
    }
    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;
        return new self($this->content, $this->status, $headers);
    }
    public function withStatus(int $status): self
    {
        return new self($this->content, $status, $this->headers);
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
            foreach ($this->headers as $name => $values) {
                foreach ((array)$values as $value) header($name . ': ' . $value, $name !== 'Set-Cookie');
            }
        }
        if ($this->status !== 204 && $this->status !== 304) echo $this->content;
    }
}
