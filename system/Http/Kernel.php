<?php

declare(strict_types=1);

namespace CV\System\Http;

use CV\System\Error\ExceptionHandler;
use CV\System\Routing\Router;
use Throwable;

final class Kernel
{
    private ExceptionHandler $exceptions;

    public function __construct(private readonly Router $router, ?ExceptionHandler $exceptions = null)
    {
        $this->exceptions = $exceptions ?? ExceptionHandler::forApplication(dirname(__DIR__, 2));
    }

    public function handle(Request $request): Response
    {
        try {
            $result = $this->router->dispatch($request);
            if ($result instanceof Response) return $result;
            if (is_array($result) || is_object($result)) return Response::json($result);
            if ($result === null) return Response::noContent();
            if (is_bool($result) || is_scalar($result)) return Response::html((string)$result);
            return Response::text('Unsupported controller response.', 500);
        } catch (Throwable $exception) {
            return $this->exceptions->render($exception);
        }
    }
}
