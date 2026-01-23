<?php

declare(strict_types=1);

/**
 * FrankenPHP Worker Mode Entry Point for BEAR.Sunday
 *
 * Note: This file is provided for reference.
 * The actual worker is now integrated into app/public/index.php
 * which handles both worker mode and standard mode.
 *
 * @see https://frankenphp.dev/docs/worker/
 */

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Application\AppInterface;
use MyVendor\MyProject\Injector;
use MyVendor\MyProject\Module\App;

require dirname(__DIR__, 2) . '/app/autoload.php';

// -------------------------------------------------------------
// 1. Bootstrapping (リクエストループの外側で1回だけ実行)
// -------------------------------------------------------------

$context = getenv('BEAR_CONTEXT') ?: 'prod-hal-app';
$maxRequests = (int) (getenv('MAX_REQUESTS') ?: 500);

// アプリケーションの生成 (DIコンテナのビルドと初期化)
$app = Injector::getInstance($context)->getInstance(AppInterface::class);
assert($app instanceof App);

// -------------------------------------------------------------
// 2. Request Handler Definition
// -------------------------------------------------------------

$handler = static function () use ($app): void {
    $request = null;
    try {
        if ($app->httpCache->isNotModified($_SERVER)) {
            $app->httpCache->transfer();
            return;
        }

        $request = $app->router->match($GLOBALS, $_SERVER);
        $response = $app->resource->{$request->method}->uri($request->path)($request->query);

        assert($response instanceof ResourceObject);
        $response->transfer($app->responder, $_SERVER);

    } catch (Throwable $e) {
        $app->throwableHandler->handle($e, $request ?? null)->transfer();
    }
};

// -------------------------------------------------------------
// 3. Worker Loop
// -------------------------------------------------------------

ignore_user_abort(true);

for ($nbRequests = 0; !$maxRequests || $nbRequests < $maxRequests; ++$nbRequests) {
    $keepRunning = frankenphp_handle_request($handler);

    if (!$keepRunning) {
        break;
    }
}
