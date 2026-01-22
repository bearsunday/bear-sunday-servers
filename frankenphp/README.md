# FrankenPHP Server

BEAR.Sunday application server using [FrankenPHP](https://frankenphp.dev/) worker mode.

## Features

- **Worker Mode**: Eliminates application boot cost per request
- **HTTP/2 & HTTP/3**: Automatic HTTPS with Caddy
- **Production Ready**: OPcache JIT, multi-stage builds
- **Development Ready**: Xdebug, hot reload

## Quick Start

```bash
# Development
docker compose up -d
curl http://localhost:8080/

# Production
docker compose -f docker-compose.prod.yml up -d
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `BEAR_CONTEXT` | prod-hal-app | BEAR.Sunday context |
| `MAX_REQUESTS` | 1000 | Requests before worker restart (0=unlimited) |
| `SERVER_NAME` | :8080 | Listen address |
| `FRANKENPHP_NUM_WORKERS` | 4 | Number of worker processes |

## How It Works

In traditional PHP-FPM, each request bootstraps the entire application:

```text
Request -> Boot Framework -> Route -> Execute -> Response -> Shutdown
Request -> Boot Framework -> Route -> Execute -> Response -> Shutdown
Request -> Boot Framework -> Route -> Execute -> Response -> Shutdown
```

With FrankenPHP worker mode, the application boots once:

```text
Boot Framework (once)
    |
Request -> Route -> Execute -> Response
Request -> Route -> Execute -> Response
Request -> Route -> Execute -> Response
```

This eliminates the boot overhead, resulting in significantly lower latency and higher throughput.

## Memory Management

- Workers automatically restart after `MAX_REQUESTS` to prevent memory leaks
- `gc_collect_cycles()` runs after each request
- Set `MAX_REQUESTS=0` for unlimited requests (development only)

## Directory Structure

```text
frankenphp/
├── bin/
│   └── worker.php           # FrankenPHP worker entry point
├── docker/
│   ├── Dockerfile           # Production Dockerfile
│   ├── Dockerfile.dev       # Development Dockerfile
│   ├── Caddyfile            # FrankenPHP configuration
│   ├── php.ini              # Production PHP settings
│   └── php.dev.ini          # Development PHP settings
├── docker-compose.yml       # Development docker-compose
└── docker-compose.prod.yml  # Production docker-compose
```

## References

- [FrankenPHP Documentation](https://frankenphp.dev/docs/)
- [Caddy Server](https://caddyserver.com/docs/)
