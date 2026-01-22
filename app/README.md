
# MyVendor.MyProject

## Installation

    composer install

## Usage

### Invoke Request

    composer page get /

### Available Commands

    composer serve             // start builtin server
    composer test              // run unit test
    composer tests             // test and quality checks
    composer coverage          // test coverage
    composer cs-fix            // fix the coding standard
    composer doc               // generate API document
    composer run-script --list // list all commands

## FrankenPHP

Run the application with FrankenPHP worker mode.

### Development

```bash
# Build and start
docker compose up -d

# View logs
docker compose logs -f

# Stop
docker compose down
```

To enable Xdebug:

```bash
XDEBUG_MODE=debug docker compose up -d
```

### Production

```bash
# Build and start
docker compose -f docker-compose.prod.yml up -d

# Stop
docker compose -f docker-compose.prod.yml down
```

### Verify

```bash
curl http://localhost:8080/
curl http://localhost:8080/index?name=FrankenPHP
curl http://localhost:8080/health
```

### Environment Variables

| Variable | Dev | Prod | Description |
|----------|-----|------|-------------|
| `BEAR_CONTEXT` | hal-app | prod-hal-app | BEAR.Sunday context |
| `MAX_REQUESTS` | 0 | 1000 | Requests before worker restart |
| `FRANKENPHP_NUM_WORKERS` | 2 | 4 | Number of worker processes |

## Links

 * BEAR.Sunday http://bearsunday.github.io/
 * FrankenPHP https://frankenphp.dev/
