<?php

declare(strict_types=1);

namespace CV\System\Http;

/** Immutable representation of the current HTTP request. */
final class Request
{
    /** @param array<string,mixed> $query @param array<string,mixed> $body @param array<string,mixed> $headers */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query = [],
        private readonly array $body = [],
        private readonly array $headers = [],
        private readonly string $rawBody = '',
        private readonly array $cookies = [],
        private readonly array $files = [],
        private readonly array $server = [],
    ) {}

    public static function capture(): self
    {
        $server = $_SERVER;
        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] ??= $value;
            }
        }
        if (isset($server['CONTENT_TYPE'])) $headers['Content-Type'] ??= $server['CONTENT_TYPE'];
        if (isset($server['CONTENT_LENGTH'])) $headers['Content-Length'] ??= $server['CONTENT_LENGTH'];

        $raw = file_get_contents('php://input') ?: '';
        $body = $_POST;
        $contentType = strtolower((string)($headers['Content-Type'] ?? ''));
        if (str_contains($contentType, 'application/json') || str_contains($contentType, '+json')) {
            $decoded = json_decode($raw, true);
            $body = is_array($decoded) ? $decoded : [];
        } elseif (str_contains($contentType, 'application/x-www-form-urlencoded') && $body === []) {
            parse_str($raw, $body);
        }

        $method = strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST' && isset($body['_method'])) {
            $override = strtoupper((string)$body['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) $method = $override;
        }

        $uri = (string)($server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        return new self($method, is_string($path) && $path !== '' ? $path : '/', $_GET, $body, $headers, $raw, $_COOKIE, $_FILES, $server);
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
        $all = array_replace($this->query, $this->body);
        return $key === null ? $all : ($all[$key] ?? $default);
    }
    public function all(): array
    {
        return $this->input();
    }
    public function only(array $keys): array
    {
        return array_intersect_key($this->input(), array_flip($keys));
    }
    public function except(array $keys): array
    {
        return array_diff_key($this->input(), array_flip($keys));
    }
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body) || array_key_exists($key, $this->query);
    }
    public function filled(string $key): bool
    {
        $value = $this->input($key);
        return $value !== null && $value !== '';
    }
    public function header(string $key, mixed $default = null): mixed
    {
        foreach ($this->headers as $name => $value) if (strcasecmp((string)$name, $key) === 0) return $value;
        return $default;
    }
    public function headers(): array
    {
        return $this->headers;
    }
    public function cookie(string $key, mixed $default = null): mixed
    {
        return $this->cookies[$key] ?? $default;
    }
    public function file(?string $key = null): mixed
    {
        return $key === null ? $this->files : ($this->files[$key] ?? null);
    }
    public function bearerToken(): ?string
    {
        $authorization = (string)$this->header('Authorization', '');
        return preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) ? trim($matches[1]) : null;
    }
    public function ip(): ?string
    {
        return $this->server['REMOTE_ADDR'] ?? null;
    }
    public function userAgent(): ?string
    {
        $value = $this->header('User-Agent');
        return is_string($value) ? $value : null;
    }
    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }
    public function expectsJson(): bool
    {
        return str_contains(strtolower((string)$this->header('Accept', '')), 'application/json')
            || str_contains(strtolower((string)$this->header('Content-Type', '')), 'application/json');
    }
}
