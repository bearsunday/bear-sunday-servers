# RoadRunner Server

BEAR.Sunday application server using [RoadRunner](https://roadrunner.dev/) with PSR-7 workers.

## Features

- **Go Application Server**: High-performance process manager
- **PSR-7 Workers**: Standard HTTP message interface
- **Built-in Metrics**: Prometheus-compatible endpoint
- **Hot Reload**: Automatic worker restart on file changes

## Quick Start

```bash
# Development
docker compose up -d
curl http://localhost:8082/

# Production
docker compose -f docker-compose.prod.yml up -d
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `BEAR_CONTEXT` | prod-hal-app | BEAR.Sunday context |
| `MAX_REQUESTS` | 1000 | Requests before worker restart (0=unlimited) |

## Configuration

RoadRunner configuration is in `.rr.yaml`:

```yaml
version: "3"

server:
  command: "php roadrunner/bin/worker.php"
  relay: pipes

http:
  address: "0.0.0.0:8082"
  pool:
    num_workers: 4
    max_jobs: 1000
```

## How It Works

RoadRunner manages PHP workers as child processes:

```text
RoadRunner (Go)
    |
    +-- PHP Worker 1 (persistent)
    +-- PHP Worker 2 (persistent)
    +-- PHP Worker N (persistent)
```

Each worker:
1. Boots BEAR.Sunday application once
2. Receives PSR-7 requests via pipes
3. Routes to BEAR.Sunday resource
4. Returns PSR-7 response

## Metrics

Prometheus metrics available at `http://localhost:2112/metrics`

## Directory Structure

```text
roadrunner/
├── bin/
│   └── worker.php           # RoadRunner PSR-7 worker
├── .rr.yaml                 # RoadRunner configuration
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
composer require spiral/roadrunner-http:^3.0
composer require nyholm/psr7:^1.8
```

The Docker build process handles this automatically.

## References

- [RoadRunner Documentation](https://roadrunner.dev/docs)
- [PSR-7 HTTP Message](https://www.php-fig.org/psr/psr-7/)
