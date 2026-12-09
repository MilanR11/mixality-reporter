#!/bin/bash
# Testy balíčka na rabcan-pi (na PC PHP nie je). Použije testovací obraz appky app_mixality (PHP 8.4).
# Použitie: scripts/testy-na-pi.sh [argumenty pre phpunit], napr. --filter=ThreadTest
set -e
cd "$(dirname "$0")/.."
DIR=/tmp/mixality-reporter-ci
ARGS=$(printf '%q ' "$@")
tar czf - --exclude=./.git --exclude=./vendor . 2>/dev/null \
  | ssh -o BatchMode=yes rabcan-pi "mkdir -p $DIR && cd $DIR && find . -mindepth 1 -maxdepth 1 ! -name vendor ! -name composer.lock -exec rm -rf {} + && tar xzf -"
ssh -o BatchMode=yes rabcan-pi "bash -s -- $ARGS" <<'REMOTE'
set -e
DIR=/tmp/mixality-reporter-ci
IMAGE=$(podman images --format '{{.Repository}}:{{.Tag}}' | grep '^localhost/app-mixality-ci:' | head -1)
if [ -z "$IMAGE" ]; then
  echo "Chýba obraz app-mixality-ci: spusti najprv scripts/testy-na-pi.sh v app_mixality." >&2
  exit 1
fi
podman run --rm -v "$DIR":/app:Z -w /app "$IMAGE" sh -c '
  composer install -q --no-interaction --prefer-dist
  vendor/bin/phpunit "$@"' sh "$@"
REMOTE
