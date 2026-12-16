#!/usr/bin/env bash
#
# Brings the demo server up to date with main. It runs ON the server: the CI/CD
# workflow pipes it into `ssh <server> bash -s`, so it is always the version
# that was just tested. It can also be run by hand on the server.
#
# Variables (set by the workflow):
#   DEPLOY_PATH      folder of the git clone on the server (required)
#   DEPLOY_PHP       PHP CLI to use, e.g. /usr/local/php8.3/bin/php (default: php)
#   DEPLOY_COMPOSER  how to run composer, absolute paths only, e.g.
#                    "/usr/local/php8.3/bin/php /home/user/composer.phar" (default: composer)

set -euo pipefail

# Everything is inside a function, called on the last line with stdin cut off.
# When this script is piped into `bash -s`, bash reads it from stdin: without
# this, a command that reads stdin (composer, artisan...) would swallow the rest
# of the script, which would then stop half way while still exiting with 0.
main() {
  : "${DEPLOY_PATH:?DEPLOY_PATH is not set}"
  local php="${DEPLOY_PHP:-php}"
  local composer="${DEPLOY_COMPOSER:-composer}"

  step() { printf '\n==> %s\n' "$1"; }

  cd "$DEPLOY_PATH"

  step "Checks"
  [ -f .env ] || { echo ".env is missing in $DEPLOY_PATH: create it on the server first." >&2; exit 1; }

  local branch
  branch=$(git rev-parse --abbrev-ref HEAD)
  [ "$branch" = "main" ] || { echo "The clone on the server is on '$branch', not 'main'." >&2; exit 1; }

  "$php" -r 'if (PHP_VERSION_ID < 80300) { fwrite(STDERR, "PHP 8.3 or newer is needed, this is ".PHP_VERSION.". Set DEPLOY_PHP.\n"); exit(1); } echo "PHP ", PHP_VERSION, "\n";'

  step "Pull main"
  local before after
  before=$(git rev-parse HEAD)
  git pull --ff-only origin main
  after=$(git rev-parse HEAD)
  echo "$before -> $after"

  step "Composer"
  # Slow on shared hosting, so only when composer.lock changed (or on a first install).
  # Dev dependencies are kept on purpose: the demo is re-seeded with factories (fakerphp).
  if [ ! -d vendor ] || ! git diff --quiet "$before" "$after" -- composer.lock; then
    # shellcheck disable=SC2086 # $composer can be a command followed by arguments
    $composer install --prefer-dist --no-interaction --no-progress --optimize-autoloader
  else
    echo "composer.lock did not change, skipped."
  fi

  step "Migrations"
  "$php" artisan migrate --force

  # Not "artisan optimize": routes/web.php has closures, so the routes cannot be cached.
  step "Clear caches"
  "$php" artisan optimize:clear

  printf '\nDeployed %s.\n' "$(git log -1 --format='%h %s')"
}

main </dev/null
