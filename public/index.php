<?php

declare(strict_types=1);

/**
 * تنها نقطه ورود برنامه (Document Root باید همین پوشه public باشد)
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$kernel = App\Http\Kernel::boot();
$request = App\Http\Request::capture();
$response = $kernel->handle($request);
$response->send();
