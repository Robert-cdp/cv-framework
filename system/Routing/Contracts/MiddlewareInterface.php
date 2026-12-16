<?php

declare(strict_types=1);

namespace CV\System\Routing\Contracts;

use CV\System\Http\Request;

interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed;
}
