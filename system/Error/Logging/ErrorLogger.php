<?php

declare(strict_types=1);

namespace CV\System\Error\Logging;

use CV\System\Error\Contracts\ErrorLoggerInterface;
use Throwable;

final class ErrorLogger implements ErrorLoggerInterface
{
    public function __construct(
        private readonly string $directory,
        private readonly string $filenamePrefix = 'cv-framework'
    ) {
    }

    /** @param array<string, mixed> $context */
    public function log(Throwable $exception, array $context = []): string
    {
        $reference = $this->createReference();
        $record = [
            'reference' => $reference,
            'level' => 'error',
            'message' => $exception->getMessage(),
            'exception' => $exception::class,
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'context' => $context,
            'logged_at' => date(DATE_ATOM),
        ];

        $json = json_encode(
            $record,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json === false) {
            error_log('[CV Framework][' . $reference . '] Unable to encode exception log.');
            return $reference;
        }

        try {
            if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
                throw new \RuntimeException('Unable to create error log directory.');
            }

            $file = rtrim($this->directory, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . $this->filenamePrefix . '-' . date('Y-m-d') . '.log';

            if (file_put_contents($file, $json . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
                throw new \RuntimeException('Unable to write error log.');
            }
        } catch (Throwable $loggingFailure) {
            error_log('[CV Framework][' . $reference . '] ' . $exception::class . ': ' . $exception->getMessage());
            error_log('[CV Framework] Logging failure: ' . $loggingFailure->getMessage());
        }

        return $reference;
    }

    private function createReference(): string
    {
        try {
            return strtoupper(bin2hex(random_bytes(6)));
        } catch (Throwable) {
            return strtoupper(dechex((int) (microtime(true) * 1000000)));
        }
    }
}
