<?php declare(strict_types=1);

namespace CV\System\Http;

final class Request
{
    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $body = [],
        private array $headers = [],
        private string $rawBody = ''
    ) {}

    public static function capture(): self
    {
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        $raw = file_get_contents('php://input') ?: '';
        $body = $_POST;
        if (str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            $json = json_decode($raw, true);
            $body = is_array($json) ? $json : [];
        }
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', $_GET, $body, $headers, $raw);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->query : ($this->query[$key] ?? $default);
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? array_replace($this->query, $this->body) : ($this->body[$key] ?? $this->query[$key] ?? $default);
    }

    public function header(string $key, mixed $default = null): mixed
    {
        foreach ($this->headers as $name => $value)
            if (strcasecmp($name, $key) === 0)
                return $value;
        return $default;
    }
}
