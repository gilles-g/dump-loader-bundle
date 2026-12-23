<?php

declare(strict_types=1);

use DumpLoader\Demo\DemoKernel;
use DumpLoader\Monitor\MonitorKernel;
use Symfony\Component\HttpFoundation\Request;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$_SERVER['APP_SECRET'] = $_ENV['APP_SECRET'] = 'dump-loader-demo';

$uri = $_SERVER['REQUEST_URI'] ?? '';

$kernel = str_starts_with($uri, '/dump-loader/monitor')
    ? new MonitorKernel('dev', false, dirname(__DIR__), '/dump-loader/monitor')
    : new DemoKernel('dev', false);

$request = Request::createFromGlobals();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
