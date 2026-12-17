<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use CV\System\Http\Request;
use CV\System\Http\Response;

/** Base class for application controllers. */
abstract class Controller
{
    protected function view(string $name, array $data = [], int $status = 200): Response
    {
        return Response::html(\view($name, $data), $status);
    }

    protected function json(mixed $data, int $status = 200, array $headers = []): Response
    {
        return Response::json($data, $status, $headers);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    protected function back(Request $request, string $fallback = '/'): Response
    {
        $referer = $request->header('Referer');
        $target = is_string($referer) && $referer !== '' ? $referer : $fallback;
        return Response::redirect($target);
    }

    protected function noContent(): Response
    {
        return Response::noContent();
    }
}
