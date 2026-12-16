<?php

declare(strict_types=1);

namespace CV\System\Error\Context;

use Throwable;

final class ErrorContext
{
    /** @return array<string, mixed> */
    public static function from(Throwable $exception): array
    {
        $request = null;

        if (isset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'])) {
            $request = [
                'method' => (string) $_SERVER['REQUEST_METHOD'],
                'uri' => (string) (parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'),
                'ip' => isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : null,
            ];
        }

        return [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'request' => $request,
            'timestamp' => date(DATE_ATOM),
        ];
    }
}
