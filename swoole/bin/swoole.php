<?php

declare(strict_types=1);

/**
 * Swoole Server Entry Point for BEAR.Sunday
 *
 * @see https://www.swoole.com/
 * @see https://github.com/bearsunday/BEAR.Swoole
 */

require dirname(__DIR__, 2) . '/app/autoload.php';

$bootstrap = dirname(__DIR__, 2) . '/app/vendor/bear/swoole/bootstrap.php';
if (! file_exists($bootstrap)) {
    throw new LogicException('"bear/swoole" is not installed. See http://bearsunday.github.io/manuals/1.0/en/swoole.html');
}

$context = getenv('BEAR_CONTEXT') ?: 'prod-hal-app';
$ip = getenv('SWOOLE_IP') ?: '0.0.0.0';
$port = (int) (getenv('SWOOLE_PORT') ?: 8081);

exit((require $bootstrap)(
    $context,
    'MyVendor\\MyProject',
    $ip,
    $port
));
