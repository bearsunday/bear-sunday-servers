<?php

declare(strict_types=1);

/**
 * FrankenPHP Worker Mode Entry Point for BEAR.Sunday
 *
 * This script runs as a long-living worker process.
 * The application is bootstrapped once outside the request loop,
 * and each request is handled within frankenphp_handle_request().
 *
 * @see https://frankenphp.dev/docs/worker/
 */

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Application\AppInterface;
use MyVendor\MyProject\Injector;
use MyVendor\MyProject\Module\App;

require dirname(__DIR__, 2) . '/app/autoload.php';

// Get configuration from environment
$context = getenv('BEAR_CONTEXT') ?: 'prod-hal-app';
$maxRequests = (int) (getenv('MAX_REQUESTS') ?: 1000);

// Boot application once (outside the request loop)
$app = Injector::getInstance($context)->getInstance(AppInterface::class);
assert($app instanceof App);

$requestCount = 0;

// FrankenPHP worker loop with callback
// Superglobals ($_GET, $_POST, $_SERVER, $GLOBALS) are automatically reset by FrankenPHP
do {
    $running = frankenphp_handle_request(static function () use ($app, &$requestCount, $maxRequests): void {
        $request = null;
        try {
            // Check HTTP cache
            if ($app->httpCache->isNotModified($_SERVER)) {
                $app->httpCache->transfer();

                return;
            }

            // Route and execute request
            $request = $app->router->match($GLOBALS, $_SERVER);
            $response = $app->resource->{$request->method}->uri($request->path)($request->query);
            assert($response instanceof ResourceObject);
            $response->transfer($app->responder, $_SERVER);
        } catch (Throwable $e) {
            $app->throwableHandler->handle($e, $request ?? null)->transfer();
        }

        // Garbage collection to prevent memory leaks
        gc_collect_cycles();
    });

    $requestCount++;

    // Restart worker after max requests (0 = unlimited)
    if ($maxRequests > 0 && $requestCount >= $maxRequests) {
        break;
    }
} while ($running);
