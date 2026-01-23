# BEAR.Sunday Servers

[![FrankenPHP](https://github.com/bearsunday/bear-sunday-servers/actions/workflows/frankenphp.yml/badge.svg)](https://github.com/bearsunday/bear-sunday-servers/actions/workflows/frankenphp.yml)
[![Swoole](https://github.com/bearsunday/bear-sunday-servers/actions/workflows/swoole.yml/badge.svg)](https://github.com/bearsunday/bear-sunday-servers/actions/workflows/swoole.yml)
[![RoadRunner](https://github.com/bearsunday/bear-sunday-servers/actions/workflows/roadrunner.yml/badge.svg)](https://github.com/bearsunday/bear-sunday-servers/actions/workflows/roadrunner.yml)

A collection of high-performance server implementations for BEAR.Sunday applications.

## Servers

| Server | Port | Description |
|--------|------|-------------|
| [FrankenPHP](./frankenphp/) | 8080 | Go-based PHP server with worker mode |
| [Swoole](./swoole/) | 8081 | Coroutine-based PHP extension |
| [RoadRunner](./roadrunner/) | 8082 | Go application server with PSR-7 workers |

## Quick Start

```bash
# FrankenPHP
cd frankenphp && docker compose up -d && curl http://localhost:8080/

# Swoole
cd swoole && docker compose up -d && curl http://localhost:8081/

# RoadRunner
cd roadrunner && docker compose up -d && curl http://localhost:8082/
```

## Server Comparison

| Feature | FrankenPHP | Swoole | RoadRunner |
|---------|------------|--------|------------|
| Language | Go + PHP | C + PHP | Go + PHP |
| Worker Mode | Yes | Yes | Yes |
| HTTP/2 | Yes | Yes | Yes |
| HTTP/3 | Yes | No | No |
| WebSocket | Via Caddy | Native | Native |
| Coroutines | No | Yes | No |
| Hot Reload | Yes | Manual | Yes |
| Memory Limit | Per worker | Shared | Per worker |

## Architecture

Each server implementation follows the same pattern:

```text
Boot Framework (once)
    |
Request -> Route -> Execute -> Response
Request -> Route -> Execute -> Response
Request -> Route -> Execute -> Response
```

This eliminates per-request boot overhead, resulting in:
- Lower latency
- Higher throughput
- Better resource utilization

## Directory Structure

```text
bear-sunday-servers/
├── app/                     # Shared BEAR.Sunday application
│   ├── src/
│   ├── public/
│   └── composer.json
├── frankenphp/              # FrankenPHP server
│   ├── bin/worker.php
│   ├── docker/
│   └── docker-compose.yml
├── swoole/                  # Swoole server
│   ├── bin/swoole.php
│   ├── docker/
│   └── docker-compose.yml
└── roadrunner/              # RoadRunner server
    ├── bin/worker.php
    ├── .rr.yaml
    ├── docker/
    └── docker-compose.yml
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `BEAR_CONTEXT` | prod-hal-app | BEAR.Sunday context |

## References

- [BEAR.Sunday Documentation](https://bearsunday.github.io/)
- [FrankenPHP](https://frankenphp.dev/)
- [Swoole](https://www.swoole.com/)
- [RoadRunner](https://roadrunner.dev/)

## License

MIT
