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

deadline=$((SECONDS + 60))
until curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:8080/healthz 2>/dev/null \
    && curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:13133/ 2>/dev/null; do
    if [ "$SECONDS" -ge "$deadline" ]; then
        echo "OpenFGA (http://127.0.0.1:8080/healthz) and the OpenTelemetry collector (http://127.0.0.1:13133/) did not both answer within 60 seconds" >&2
        exit 1
    fi
    sleep 1
done

composer test:integration:run -- --fail-on-skipped
