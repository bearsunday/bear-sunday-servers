<?php

declare(strict_types=1);

/**
 * RoadRunner Worker Entry Point for BEAR.Sunday
 *
 * This script runs as a long-living worker process.
 * The application is bootstrapped once and handles multiple PSR-7 requests.
 *
 * @see https://roadrunner.dev/
 */

use BEAR\Resource\ResourceObject;
use BEAR\Sunday\Extension\Application\AppInterface;
use MyVendor\MyProject\Injector;
use MyVendor\MyProject\Module\App;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ServerRequestInterface;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Worker;

require dirname(__DIR__, 2) . '/app/autoload.php';

// Get configuration from environment
$context = getenv('BEAR_CONTEXT') ?: 'prod-hal-app';
$maxRequests = (int) (getenv('MAX_REQUESTS') ?: 1000);

// Boot application once (outside the request loop)
$app = Injector::getInstance($context)->getInstance(AppInterface::class);
assert($app instanceof App);

// Create RoadRunner worker
$worker = Worker::create();
$factory = new Psr17Factory();
$psr7Worker = new PSR7Worker($worker, $factory, $factory, $factory);

$requestCount = 0;

while ($psrRequest = $psr7Worker->waitRequest()) {
    try {
        if (! $psrRequest instanceof ServerRequestInterface) {
            break;
        }

        // Convert PSR-7 request to $_SERVER and $GLOBALS format
        $server = createServerVars($psrRequest);
        $globals = createGlobals($psrRequest);

        // Check HTTP cache
        if ($app->httpCache->isNotModified($server)) {
            ob_start();
            $app->httpCache->transfer();
            ob_get_clean();

            $headers = headers_list();
            header_remove();

            $notModified = $factory->createResponse(304);
            foreach ($headers as $header) {
                $parts = explode(':', $header, 2);
                if (count($parts) === 2) {
                    $notModified = $notModified->withHeader(trim($parts[0]), trim($parts[1]));
                }
            }

            $psr7Worker->respond($notModified);
            continue;
        }

        // Route and execute request
        $request = $app->router->match($globals, $server);
        $response = $app->resource->{$request->method}->uri($request->path)($request->query);
        assert($response instanceof ResourceObject);

        // Convert ResourceObject to PSR-7 Response
        $psrResponse = $factory->createResponse($response->code);
        foreach ($response->headers as $name => $value) {
            $psrResponse = $psrResponse->withHeader($name, $value);
        }
        $body = (string) $response;
        $psrResponse = $psrResponse->withBody($factory->createStream($body));

        $psr7Worker->respond($psrResponse);
    } catch (Throwable $e) {
        // Handle error - capture output from transfer()
        ob_start();
        $app->throwableHandler->handle($e, $request ?? null)->transfer();
        $errorBody = ob_get_clean();

        // Get status code from response headers
        $statusCode = http_response_code() ?: 500;
        $headers = headers_list();

        // Create error response
        $errorResponse = $factory->createResponse($statusCode);
        foreach ($headers as $header) {
            $parts = explode(':', $header, 2);
            if (count($parts) === 2) {
                $errorResponse = $errorResponse->withHeader(trim($parts[0]), trim($parts[1]));
            }
        }
        $errorResponse = $errorResponse->withBody($factory->createStream($errorBody ?: ''));

        // Clear headers for next request
        header_remove();

        $psr7Worker->respond($errorResponse);
    }

    // Garbage collection
    gc_collect_cycles();

    $requestCount++;

    // Restart worker after max requests (0 = unlimited)
    if ($maxRequests > 0 && $requestCount >= $maxRequests) {
        break;
    }
}

/**
 * Convert PSR-7 ServerRequest to $_SERVER array format
 */
function createServerVars(ServerRequestInterface $request): array
{
    $uri = $request->getUri();
    $server = $request->getServerParams();

    $server['REQUEST_METHOD'] = $request->getMethod();
    $server['REQUEST_URI'] = $uri->getPath() . ($uri->getQuery() ? '?' . $uri->getQuery() : '');
    $server['QUERY_STRING'] = $uri->getQuery();
    $server['SERVER_PROTOCOL'] = 'HTTP/' . $request->getProtocolVersion();
    $server['HTTP_HOST'] = $uri->getHost() . ($uri->getPort() ? ':' . $uri->getPort() : '');
    $server['SERVER_NAME'] = $uri->getHost();
    $server['SERVER_PORT'] = $uri->getPort() ?? ($uri->getScheme() === 'https' ? 443 : 80);
    $server['HTTPS'] = $uri->getScheme() === 'https' ? 'on' : '';

    // Add headers
    foreach ($request->getHeaders() as $name => $values) {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $server[$key] = implode(', ', $values);
    }

    // Content headers
    if ($request->hasHeader('Content-Type')) {
        $server['CONTENT_TYPE'] = $request->getHeaderLine('Content-Type');
    }
    if ($request->hasHeader('Content-Length')) {
        $server['CONTENT_LENGTH'] = $request->getHeaderLine('Content-Length');
    }

    return $server;
}

/**
 * Convert PSR-7 ServerRequest to $GLOBALS format
 */
function createGlobals(ServerRequestInterface $request): array
{
    return [
        '_GET' => $request->getQueryParams(),
        '_POST' => (array) $request->getParsedBody(),
        '_COOKIE' => $request->getCookieParams(),
        '_FILES' => $request->getUploadedFiles(),
        '_SERVER' => createServerVars($request),
    ];
}
