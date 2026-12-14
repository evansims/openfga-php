#!/usr/bin/env bash

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"

cd "$PROJECT_ROOT"

cleanup() {
    local exit_code=$?
    "$SCRIPT_DIR/integration-cleanup.sh"
    exit $exit_code
}

trap cleanup EXIT INT TERM

docker compose -f docker-compose.integration.yml up -d openfga otel-collector

attempts=0
until curl -fsS -o /dev/null http://127.0.0.1:8080/healthz 2>/dev/null; do
    attempts=$((attempts + 1))
    if [ "$attempts" -ge 60 ]; then
        echo "OpenFGA did not answer at http://127.0.0.1:8080/healthz within 60 seconds" >&2
        exit 1
    fi
    sleep 1
done

composer test:integration:run
