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

docker compose -f docker-compose.integration.yml up -d openfga openfga-preshared openfga-oidc openfga-authzen mock-oauth otel-collector

deadline=$((SECONDS + 60))
until curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:8080/healthz 2>/dev/null \
    && curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:8081/healthz 2>/dev/null \
    && curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:8082/healthz 2>/dev/null \
    && curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:8083/healthz 2>/dev/null \
    && curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:8090/isalive 2>/dev/null \
    && curl -fsS --max-time 2 -o /dev/null http://127.0.0.1:13133/ 2>/dev/null; do
    if [ "$SECONDS" -ge "$deadline" ]; then
        echo "OpenFGA (http://127.0.0.1:8080/healthz), OpenFGA with a pre-shared key (http://127.0.0.1:8081/healthz), OpenFGA with OIDC (http://127.0.0.1:8082/healthz), OpenFGA with AuthZEN (http://127.0.0.1:8083/healthz), the mock OAuth 2.0 issuer (http://127.0.0.1:8090/isalive) and the OpenTelemetry collector (http://127.0.0.1:13133/) did not all answer within 60 seconds" >&2
        exit 1
    fi
    sleep 1
done

composer test:integration:run -- --fail-on-skipped
