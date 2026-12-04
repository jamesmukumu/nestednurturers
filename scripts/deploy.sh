#!/usr/bin/env bash
set -euo pipefail

# Git checkout and generated application files must be readable by PHP-FPM.
umask 022

if [[ $# -lt 2 || $# -gt 3 || "$1" != /* || "$1" == / || ! "$2" =~ ^[0-9a-f]{40}$ ]]; then
    echo "Usage: deploy.sh /absolute/app/directory 40-character-commit-sha [repository-url]" >&2
    exit 1
fi

app_dir=$1
deploy_sha=$2
if [[ ! -d "$app_dir/.git" ]]; then
    [[ -n "${3:-}" ]] || { echo "Repository URL required for first deployment" >&2; exit 1; }
    mkdir -p "$app_dir"
    [[ -z "$(find "$app_dir" -mindepth 1 -maxdepth 1 -print -quit)" ]] || {
        echo "Refusing to initialize a nonempty application directory" >&2; exit 1;
    }
    git init "$app_dir" < /dev/null
    git -C "$app_dir" remote add origin "$3" < /dev/null
fi
cd "$app_dir"

on_failure() {
    local status=$?
    trap - EXIT
    if [[ "$status" -eq 0 ]]; then
        return
    fi
    echo "==> Deployment failed (exit $status); container diagnostics follow" >&2
    docker compose ps < /dev/null >&2 || true
    docker compose logs --tail=80 app web queue scheduler ssr < /dev/null >&2 || true
    docker compose logs --tail=100 app < /dev/null >&2 || true
    exit "$status"
}
trap on_failure EXIT

echo "==> Checking for local drift on VPS"
find "$HOME" -maxdepth 1 -type f -name 'vps-local-changes-*.patch' -mtime +30 -delete
tracked_status=$(git status --porcelain --untracked-files=no)
if [[ -n "$tracked_status" ]]; then
    echo "==> Local tracked changes found; saving patch and discarding"
    git status --porcelain --untracked-files=no
    unmerged=$(git diff --name-only --diff-filter=U)
    if [[ -n "$unmerged" ]]; then
        echo "Unmerged files require manual resolution; refusing to discard them" >&2
        exit 1
    fi
    git ls-files -z | while IFS= read -r -d '' tracked_path; do
        if [[ -d "$tracked_path" && ! -L "$tracked_path" ]]; then
            echo "Tracked path is occupied by a directory; refusing to remove untracked files" >&2
            exit 1
        fi
    done
    # mktemp creates the saved patch with mode 0600 without changing the
    # deployment's umask for the checkout that follows.
    patch_file=$(mktemp "$HOME/vps-local-changes-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXX.patch")
    git diff --binary HEAD > "$patch_file"
    if [[ ! -s "$patch_file" ]]; then
        echo "Could not capture tracked changes in a patch; refusing to reset" >&2
        exit 1
    fi
    echo "==> Saved tracked changes to $patch_file"
    git reset --hard < /dev/null
fi

echo "==> Fetching and verifying master"
git fetch --prune origin master < /dev/null
test "$(git rev-parse FETCH_HEAD)" = "$deploy_sha"
test "$(git rev-parse origin/master)" = "$deploy_sha"
git checkout --detach "$deploy_sha" < /dev/null

if [[ ! -f .env ]]; then
    [[ -n "${BOOTSTRAP_ENV_B64:-}" ]] || {
        echo "Set the VPS_APP_ENV GitHub secret for first deployment" >&2; exit 1;
    }
    (umask 077; printf '%s' "$BOOTSTRAP_ENV_B64" | base64 --decode > .env)
fi
unset BOOTSTRAP_ENV_B64
grep -Eq '^APP_KEY=.+$' .env || { echo "APP_KEY must be configured in .env" >&2; exit 1; }
docker compose config --quiet < /dev/null

echo "==> Building application images"
docker compose build app queue scheduler web ssr < /dev/null

echo "==> Checking application code access as PHP-FPM user"
docker compose run --rm -T --no-deps --user www-data app \
    sh -c 'unreadable=$(find app bootstrap config database public resources routes vendor -type f ! -readable -print -quit) && test -z "$unreadable" && blocked=$(find app bootstrap config database public resources routes vendor -type d ! -executable -print -quit) && test -z "$blocked" && php artisan --version' < /dev/null

echo "==> Backing up database"
database_host=$(docker compose run --rm -T --no-deps app php -r 'echo getenv("DB_HOST");' < /dev/null)
if [[ "$database_host" == db ]]; then
    docker compose up -d --wait --wait-timeout 120 db < /dev/null
fi
backup_dir="storage/backups/database"
mkdir -p "$backup_dir"
backup_file="$backup_dir/$(date -u +%Y%m%dT%H%M%SZ)-before-${deploy_sha}.sql.gz"
docker compose run --rm -T --no-deps --entrypoint sh db -c \
    'exec mysqldump --host="$MYSQL_HOST" --port="$MYSQL_TCP_PORT" --column-statistics=0 --no-tablespaces --set-gtid-purged=OFF --single-transaction --quick --routines --triggers -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
    < /dev/null | gzip > "$backup_file"
test -s "$backup_file"
gzip -t "$backup_file"
test "$(gzip -cd "$backup_file" | wc -c)" -gt 0
find "$backup_dir" -type f -name '*-before-*.sql.gz' -mtime +7 -delete

echo "==> Applying migrations"
docker compose run --rm -T --no-deps app php artisan cities:check --no-interaction < /dev/null
docker compose run --rm -T --no-deps app \
    php artisan migrate --force --no-interaction < /dev/null

echo "==> Recreating application containers"
docker compose up -d --no-deps --force-recreate --remove-orphans \
    app queue scheduler web ssr < /dev/null

wait_for_exec() {
    local service=$1
    shift
    local attempt
    for attempt in {1..30}; do
        if docker compose exec -T "$service" "$@" < /dev/null; then
            return 0
        fi
        sleep 2
    done
    echo "Timed out waiting for $service" >&2
    return 1
}

echo "==> Waiting for app and linking public storage"
wait_for_exec app php artisan --version
docker compose exec -T app php artisan storage:link --force --no-interaction < /dev/null
docker compose exec -T app sh -c 'test -L public/storage && test -d public/storage' < /dev/null
docker compose exec -T web sh -c 'test -L /var/www/html/public/storage && test -d /var/www/html/public/storage' < /dev/null

echo "==> Refreshing Laravel caches and queue workers"
docker compose exec -T app php artisan optimize:clear --no-interaction < /dev/null
docker compose exec -T app php artisan optimize --no-interaction < /dev/null
wait_for_exec queue php artisan --version
# PHP variables must not be expanded by the shell.
# shellcheck disable=SC2016
runtime_check='require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $store = config("cache.default"); $cache = config("cache.stores.".$store); if (!in_array($cache["driver"] ?? null, ["file", "database", "redis"], true) || config("queue.default") !== "database" || config("queue.connections.database.queue") !== "default") { fwrite(STDERR, "Unsupported cache or queue configuration\n"); exit(1); } echo hash("sha256", serialize([$store, $cache, config("cache.prefix")]));'
app_cache=$(docker compose exec -T app php -r "$runtime_check" < /dev/null)
queue_cache=$(docker compose exec -T queue php -r "$runtime_check" < /dev/null)
if [[ -z "$app_cache" || "$app_cache" != "$queue_cache" ]]; then
    echo "App and queue do not share the same cache configuration" >&2
    exit 1
fi
docker compose exec -T app php artisan queue:restart --no-interaction < /dev/null
docker compose exec -T app php artisan migrate:status --no-interaction < /dev/null
docker compose exec -T app php artisan migrate:status --pending=1 --no-interaction < /dev/null

echo "==> Verifying services and rebuilt image IDs"
for service in app queue scheduler web ssr db; do
    wait_for_exec "$service" true
    container_id=$(docker compose ps -q "$service" < /dev/null)
    test -n "$container_id"
    test "$(docker inspect --format '{{.State.Running}}' "$container_id" < /dev/null)" = true
done
for service in app queue scheduler web ssr; do
    container_id=$(docker compose ps -q "$service" < /dev/null)
    project=$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project"}}' "$container_id" < /dev/null)
    test -n "$project"
    image_name="${project}-${service}"
    expected_image=$(docker image inspect --format '{{.Id}}' "$image_name" < /dev/null)
    actual_image=$(docker inspect --format '{{.Image}}' "$container_id" < /dev/null)
    if [[ "$actual_image" != "$expected_image" ]]; then
        echo "Container image mismatch for $service" >&2
        exit 1
    fi
done
wait_for_exec queue pgrep -f '[a]rtisan queue:work'
wait_for_exec scheduler pgrep -f '[a]rtisan schedule:work'
ssr_id=$(docker compose ps -q ssr < /dev/null)
for attempt in {1..30}; do
    if [[ "$(docker inspect --format '{{.State.Health.Status}}' "$ssr_id" < /dev/null)" == healthy ]]; then
        break
    fi
    if [[ "$attempt" -eq 30 ]]; then
        echo "SSR service did not become healthy" >&2
        exit 1
    fi
    sleep 2
done
curl --fail --retry 12 --retry-delay 5 http://127.0.0.1:8080/health > /dev/null < /dev/null

echo "==> Pruning dangling images"
docker image prune -f < /dev/null
echo "==> Deployment and health checks completed"
