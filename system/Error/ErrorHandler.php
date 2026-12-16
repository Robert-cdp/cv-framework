<?php

declare(strict_types=1);

namespace CV\System\Error;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    private bool $registered = false;
    private bool $exceptionHandled = false;

    public function __construct(
        private readonly ExceptionHandler $exceptions
    ) {
    }

    public function register(): void
    {
        if ($this->registered) {
            return;
        }

        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        set_error_handler([$this, 'handlePhpError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);

        $this->registered = true;
    }

    public function handlePhpError(
        int $severity,
        string $message,
        string $file,
        int $line
    ): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public function handleException(Throwable $exception): void
    {
        $this->exceptionHandled = true;
        $this->exceptions->handle($exception);
    }

    public function handleShutdown(): void
    {
        if ($this->exceptionHandled) {
            return;
        }

        $error = error_get_last();

        if ($error === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

        if (!in_array($error['type'], $fatalTypes, true)) {
            return;
        }

        $this->exceptions->handle(new ErrorException(
            $error['message'],
            0,
            $error['type'],
            $error['file'],
            $error['line']
        ));
    }
}
