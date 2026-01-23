# Benchmark

Benchmark script for comparing BEAR.Sunday server performance.

## Requirements

- [wrk](https://github.com/wg/wrk) - HTTP benchmarking tool

```bash
# macOS
brew install wrk

# Ubuntu/Debian
apt install wrk
```

## Usage

### 1. Pre-compile application

```bash
(cd app && composer compile)
```

This generates DI containers and optimizations for production.

### 2. Start servers

```bash
# Start all servers (from repository root)
(cd frankenphp && docker compose up -d)
(cd swoole && docker compose up -d)
(cd roadrunner && docker compose up -d)

# Optional: Start PHP-FPM/Apache as baseline (port 8000)
# Use your preferred traditional PHP setup
```

### 3. Run benchmark

```bash
./benchmark/run.sh
```

### Configuration

Environment variables:

| Variable | Default | Description |
|----------|---------|-------------|
| `DURATION` | 10s | Test duration |
| `THREADS` | 4 | Number of threads |
| `CONNECTIONS` | 100 | Concurrent connections |

Example:

```bash
DURATION=30s CONNECTIONS=200 ./benchmark/run.sh
```

## Ports

| Server | Port |
|--------|------|
| PHP-FPM (baseline) | 8000 |
| FrankenPHP | 8080 |
| Swoole | 8081 |
| RoadRunner | 8082 |

## Notes

- **Pre-compile is required** for accurate production benchmarks
- Run on native Linux for accurate results (not Docker on macOS)
- Ensure no other processes are consuming CPU
- Run multiple times for consistent results
- Servers not running are automatically skipped
