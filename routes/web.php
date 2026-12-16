<?php

declare(strict_types=1);

use CV\System\Facades\Route;

Route::get("/", function () {
    return view("example");
});