<?php

declare(strict_types=1);

namespace CV\System\Error;

use CV\System\Environment\Env;
use CV\System\Error\Context\ErrorContext;
use CV\System\Error\Contracts\ErrorLoggerInterface;
use CV\System\Error\Logging\ErrorLogger;
use CV\System\Error\Rendering\ErrorRenderer;
use CV\System\Http\Response;
use Throwable;

final class ExceptionHandler
{
    public function __construct(
        private readonly ErrorLoggerInterface $logger,
        private readonly ErrorRenderer $renderer = new ErrorRenderer(),
        private readonly ?bool $debug = null,
        private readonly ?string $version = null
    ) {
    }

    public static function forApplication(string $basePath): self
    {
        return new self(new ErrorLogger(rtrim($basePath, '/\\') . '/var/logs'));
    }

    public function render(Throwable $exception): Response
    {
        $context = ErrorContext::from($exception);
        $reference = $this->logger->log($exception, $context);
        $debug = $this->debug ?? Env::getBool('APP_DEBUG', false);
        $version = $this->version
            ?? Env::getString('APP_VERSION', defined('CV_FRAMEWORK_VERSION') ? CV_FRAMEWORK_VERSION : '1.0.0')
            ?? '1.0.0';

        return Response::html(
            $this->renderer->render($exception, $reference, $debug, $version),
            500
        );
    }

    public function handle(Throwable $exception): void
    {
        $this->render($exception)->send();
    }
}
