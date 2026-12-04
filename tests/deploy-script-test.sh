#!/usr/bin/env bash
set -euo pipefail

root=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
mkdir -p "$tmp/app" "$tmp/home"
mkdir -p "$tmp/app/.git"
printf 'APP_KEY=base64:test\nDB_PASSWORD=test\n' > "$tmp/app/.env"
sha=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
export sha TEST_LOG="$tmp/commands" HOME="$tmp/home"

git() {
    echo "git $*" >> "$TEST_LOG"
    if [[ ${TEST_REAL_GIT:-} == 1 ]]; then
        case "$1" in
            status|diff|ls-files|reset) command git "$@"; return ;;
        esac
    fi
    case "$1" in
        checkout)
            [[ $(umask) == 0022 ]] || { echo 'Checkout inherited restrictive permissions' >&2; return 1; }
            mkdir -p app/Http/Controllers
            printf '<?php\n' > app/Http/Controllers/PermissionProbe.php
            [[ $(stat -c '%a' app/Http/Controllers/PermissionProbe.php) == 644 ]]
            ;;
        init) mkdir -p "$2/.git" ;;
        rev-parse)
            if [[ ${TEST_FAILURE:-} == stale ]]; then echo wrong; else echo "$sha"; fi
            ;;
    esac
}
docker() {
echo "docker $*" >> "$TEST_LOG"
while IFS= read -r _; do :; done
if [[ "$*" == *"run --rm -T --no-deps --entrypoint sh db -c"* ]]; then
    [[ ${TEST_FAILURE:-} != backup ]] || exit 1
    if [[ "$*" != *"--column-statistics=0"* ]]; then
        echo "Unknown table COLUMN_STATISTICS: compatible dump option required" >&2
        exit 2
    fi
    echo 'CREATE TABLE example (id int);'
elif [[ "$*" == *'--user www-data app sh -c'* && ${TEST_FAILURE:-} == permissions ]]; then
    exit 1
elif [[ "$*" == *"migrate:status --pending=1"* && ${TEST_FAILURE:-} == pending ]]; then
    exit 1
elif [[ "$*" == *"exec -T queue pgrep"* && ${TEST_FAILURE:-} == process ]]; then
    exit 1
elif [[ "$*" == *'echo getenv("DB_HOST");'* ]]; then
    echo "${TEST_DB_HOST:-db}"
elif [[ "$*" == *"php -r "* ]]; then
    echo cache-fingerprint
elif [[ "$*" == "compose ps -q "* ]]; then
    echo "${*: -1}-container"
elif [[ "$*" == *"com.docker.compose.project"* ]]; then
    echo project
elif [[ "$*" == *"inspect --format"*".State.Running"* ]]; then
    echo true
elif [[ "$*" == *"inspect --format"*".State.Health.Status"* ]]; then
    echo healthy
elif [[ "$*" == "image inspect "* ]]; then
    echo expected-image-id
elif [[ "$*" == *"inspect --format"*".Image"* ]]; then
    if [[ ${TEST_FAILURE:-} == image ]]; then echo old-image-id; else echo expected-image-id; fi
fi
}
curl() {
    echo "curl $*" >> "$TEST_LOG"
    [[ ${TEST_FAILURE:-} != health ]]
}
sleep() { :; }
export -f git docker curl sleep

run_case() {
    local failure=$1
    : > "$TEST_LOG"
    if TEST_FAILURE="$failure" bash -s -- "$tmp/app" "$sha" < "$root/scripts/deploy.sh" > "$tmp/output" 2>&1; then
        [[ "$failure" == success ]] || { echo "Expected failure: $failure" >&2; exit 1; }
        grep -q 'Deployment and health checks completed' "$tmp/output"
        grep -q 'docker compose up -d --no-deps --force-recreate --remove-orphans' "$TEST_LOG"
        grep -q 'docker image prune -f' "$TEST_LOG"
    else
        [[ "$failure" != success ]] || { cat "$tmp/output" >&2; exit 1; }
        grep -q 'Deployment failed' "$tmp/output"
        grep -q 'docker compose logs --tail=80' "$TEST_LOG"
        grep -q '^docker compose logs --tail=100 app$' "$TEST_LOG"
        if grep -q 'docker image prune -f' "$TEST_LOG"; then
            echo "Pruned images after failure: $failure" >&2
            exit 1
        fi
    fi
    echo "PASS: $failure"
}

if [[ $# -eq 0 ]]; then
    set -- success stale backup pending process image health permissions
fi
for case_name in "$@"; do
    run_case "$case_name"
done

mkdir -p "$tmp/new-app"
: > "$TEST_LOG"
BOOTSTRAP_ENV_B64=$(printf 'APP_KEY=base64:test\nDB_PASSWORD=test\n' | base64 | tr -d '\n') \
    bash -s -- "$tmp/new-app" "$sha" git@github.com:example/app.git \
    < "$root/scripts/deploy.sh" > "$tmp/output" 2>&1 || { cat "$tmp/output" >&2; exit 1; }
test -f "$tmp/new-app/.env"
grep -q 'git init' "$TEST_LOG"
grep -q 'remote add origin git@github.com:example/app.git' "$TEST_LOG"
grep -q 'docker compose up -d --wait --wait-timeout 120 db' "$TEST_LOG"
echo 'PASS: first deployment initializes checkout, environment and database'

: > "$TEST_LOG"
TEST_DB_HOST=srv1618.hstgr.io run_case success
if grep -q 'compose up.* db$' "$TEST_LOG"; then
    echo 'Started local database for external database deployment' >&2; exit 1
fi
grep -Fq -- "--host=\"\$MYSQL_HOST\" --port=\"\$MYSQL_TCP_PORT\"" "$TEST_LOG"
echo 'PASS: external database uses configured backup host without starting local MySQL'

mkdir -p "$tmp/occupied"
printf 'preserve\n' > "$tmp/occupied/keep"
if bash -s -- "$tmp/occupied" "$sha" git@github.com:example/app.git \
    < "$root/scripts/deploy.sh" > "$tmp/output" 2>&1; then
    echo 'Expected nonempty directory to be rejected' >&2; exit 1
fi
[[ $(cat "$tmp/occupied/keep") == preserve ]]
mkdir -p "$tmp/missing-env/.git"
: > "$TEST_LOG"
if BOOTSTRAP_ENV_B64='' bash -s -- "$tmp/missing-env" "$sha" \
    < "$root/scripts/deploy.sh" > "$tmp/output" 2>&1; then
    echo 'Expected missing environment to be rejected' >&2; exit 1
fi
if grep -q '^docker compose build' "$TEST_LOG"; then
    echo 'Built images without application configuration' >&2; exit 1
fi
echo 'PASS: nonempty target and missing environment are rejected'

if [[ $# -eq 8 && "$1" == success ]]; then
    command git -C "$tmp/app" init -q
    command git -C "$tmp/app" config user.name "Deployment test"
    command git -C "$tmp/app" config user.email "deploy-test@example.invalid"
    printf 'original\n' > "$tmp/app/tracked"
    printf 'ignored\n' > "$tmp/app/.gitignore"
    command git -C "$tmp/app" add tracked .gitignore
    command git -C "$tmp/app" commit -qm initial
    printf 'staged\n' > "$tmp/app/tracked"
    command git -C "$tmp/app" add tracked
    printf 'unstaged\n' >> "$tmp/app/tracked"
    printf 'preserve\n' > "$tmp/app/untracked"
    printf 'preserve\n' > "$tmp/app/ignored"
    export TEST_REAL_GIT=1
    run_case success
    [[ $(cat "$tmp/app/tracked") == original ]]
    [[ $(cat "$tmp/app/untracked") == preserve && $(cat "$tmp/app/ignored") == preserve ]]
    patches=("$HOME"/vps-local-changes-*.patch)
    [[ ${#patches[@]} -eq 1 && -s "${patches[0]}" ]]
    [[ $(stat -c '%a' "${patches[0]}") == 600 ]]
    command git -C "$tmp/app" apply --check "${patches[0]}"
    grep -q '^+staged' "${patches[0]}"
    grep -q '^+unstaged' "${patches[0]}"
    : > "$TEST_LOG"
    run_case success
    if grep -q '^git reset --hard' "$TEST_LOG"; then
        echo "Untracked files triggered a reset" >&2
        exit 1
    fi
    echo "PASS: real tracked drift, patch and untracked preservation"
    rm "$tmp/app/tracked"
    mkdir "$tmp/app/tracked"
    printf 'preserve\n' > "$tmp/app/tracked/keep"
    run_case directory
    [[ $(cat "$tmp/app/tracked/keep") == preserve ]]
    if grep -q '^git reset --hard' "$TEST_LOG"; then
        echo "Reset would remove an untracked blocking directory" >&2
        exit 1
    fi
    echo "PASS: untracked blocking directory is preserved"
fi
