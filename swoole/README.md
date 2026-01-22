# Swoole Server

BEAR.Sunday application server using [Swoole](https://www.swoole.com/) via [bear/swoole](https://github.com/bearsunday/BEAR.Swoole).

## Features

- **Event-Driven**: Asynchronous I/O handling
- **Coroutines**: Concurrent request processing
- **High Performance**: ~28x faster than Apache
- **Memory Efficient**: Shared memory between workers

## Quick Start

```bash
# Development
docker compose up -d
curl http://localhost:8081/

# Production
docker compose -f docker-compose.prod.yml up -d
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `BEAR_CONTEXT` | prod-hal-app | BEAR.Sunday context |
| `SWOOLE_IP` | 0.0.0.0 | Server bind address |
| `SWOOLE_PORT` | 8081 | Server port |

## How It Works

Swoole is a PHP extension that provides:

1. **Event Loop**: Non-blocking I/O
2. **Coroutines**: Concurrent execution without threads
3. **Worker Processes**: Multiple workers sharing memory

```text
Master Process
    |
    +-- Manager Process
           |
           +-- Worker 1 (coroutines)
           +-- Worker 2 (coroutines)
           +-- Worker N (coroutines)
```

Each worker can handle multiple concurrent requests using coroutines.

## Development Notes

### Xdebug Compatibility

Xdebug is not fully compatible with Swoole's coroutines. For debugging:
- Use `var_dump()` / `error_log()` for simple debugging
- Or disable Swoole and use PHP's built-in server with Xdebug

### Hot Reload

Swoole doesn't support automatic hot reload. Restart the container after code changes:

```bash
docker compose restart
```

## Directory Structure

```text
swoole/
├── bin/
│   └── swoole.php           # Swoole server entry point
├── docker/
│   ├── Dockerfile           # Production Dockerfile
│   ├── Dockerfile.dev       # Development Dockerfile
│   ├── php.ini              # Production PHP settings
│   └── php.dev.ini          # Development PHP settings
├── docker-compose.yml       # Development docker-compose
└── docker-compose.prod.yml  # Production docker-compose
```

## Dependencies

This server requires additional packages in the app:

```bash
composer require bear/swoole
composer require fastd/http:5.0.x-dev
```

The Docker build process handles this automatically.

## References

- [Swoole Documentation](https://wiki.swoole.com/)
- [BEAR.Swoole](https://github.com/bearsunday/BEAR.Swoole)
