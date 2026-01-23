#!/bin/bash

# BEAR.Sunday Servers Benchmark Script
# Requires: wrk (https://github.com/wg/wrk)

set -e

# Configuration
DURATION=${DURATION:-10s}
THREADS=${THREADS:-4}
CONNECTIONS=${CONNECTIONS:-100}

# Server ports
FPM_PORT=8000
FRANKENPHP_PORT=8080
SWOOLE_PORT=8081
ROADRUNNER_PORT=8082

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

print_header() {
    echo ""
    echo "========================================"
    echo " $1"
    echo "========================================"
}

check_wrk() {
    if ! command -v wrk &> /dev/null; then
        echo -e "${RED}Error: wrk is not installed${NC}"
        echo "Install with:"
        echo "  macOS: brew install wrk"
        echo "  Ubuntu: apt install wrk"
        exit 1
    fi
}

check_server() {
    local port=$1
    if curl -s -o /dev/null -w "%{http_code}" "http://localhost:${port}/" 2>/dev/null | grep -q "200"; then
        return 0
    else
        return 1
    fi
}

run_benchmark() {
    local name=$1
    local port=$2
    local is_baseline=$3

    if ! check_server "$port"; then
        echo -e "${YELLOW}Skipping $name (not running on port $port)${NC}"
        return
    fi

    if [ "$is_baseline" = "baseline" ]; then
        print_header "$name (port $port) - BASELINE"
    else
        print_header "$name (port $port)"
    fi
    echo "Duration: $DURATION, Threads: $THREADS, Connections: $CONNECTIONS"
    echo ""

    wrk -t"$THREADS" -c"$CONNECTIONS" -d"$DURATION" "http://localhost:${port}/"
}

main() {
    check_wrk

    echo -e "${GREEN}BEAR.Sunday Servers Benchmark${NC}"
    echo "Configuration: ${DURATION} duration, ${THREADS} threads, ${CONNECTIONS} connections"

    # Baseline
    run_benchmark "PHP-FPM" $FPM_PORT "baseline"

    # Worker mode servers
    run_benchmark "FrankenPHP" $FRANKENPHP_PORT
    run_benchmark "Swoole" $SWOOLE_PORT
    run_benchmark "RoadRunner" $ROADRUNNER_PORT

    print_header "Complete"
}

main "$@"
