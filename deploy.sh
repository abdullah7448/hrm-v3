#!/usr/bin/env bash
# ==============================================================================
# BuzzBlu HRM — One-Command Production Deploy Script
# Place in project root (e.g. /home/app.buzzblu.com/public_html/deploy.sh)
#
# Usage:
#   ./deploy.sh              # Pull current branch & run regular deploy steps
#   ./deploy.sh main         # Pull specific branch
#   ./deploy.sh main --full  # Force full composer install + npm ci
# ==============================================================================

set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_DIR"
chmod +x "$PROJECT_DIR/deploy.sh" 2>/dev/null || true
export COMPOSER_ALLOW_SUPERUSER=1

# Colors for clean output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
RED='\033[0;31m'
NC='\033[0m'

step() { echo -e "\n${CYAN}==>${NC} ${1}"; }
ok()   { echo -e "${GREEN}[OK]${NC} ${1}"; }
warn() { echo -e "${YELLOW}[WARN]${NC} ${1}"; }
fail() { echo -e "${RED}[ERROR]${NC} ${1}" >&2; exit 1; }

# Parse args
BRANCH=""
FORCE_FULL=false
for arg in "$@"; do
    if [[ "$arg" == "--full" ]]; then
        FORCE_FULL=true
    elif [[ -z "$BRANCH" ]]; then
        BRANCH="$arg"
    fi
done

if [[ -z "$BRANCH" ]]; then
    BRANCH="$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo 'main')"
fi

# Auto-detect PHP >= 8.2 (CyberPanel/OpenLiteSpeed friendly)
detect_php() {
    if [[ -n "${PHP_BIN:-}" && -x "${PHP_BIN}" ]]; then
        echo "$PHP_BIN"
        return
    fi

    for candidate in \
        "$(command -v php 2>/dev/null || true)" \
        "/usr/local/lsws/lsphp84/bin/php" \
        "/usr/local/lsws/lsphp83/bin/php" \
        "/usr/local/lsws/lsphp82/bin/php" \
        "/usr/bin/php8.4" \
        "/usr/bin/php8.3" \
        "/usr/bin/php8.2"; do
        if [[ -n "$candidate" && -x "$candidate" ]]; then
            if "$candidate" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' 2>/dev/null; then
                echo "$candidate"
                return
            fi
        fi
    done

    command -v php || fail "PHP 8.2+ not found. Set PHP_BIN=/path/to/php and retry."
}

PHP_BIN="$(detect_php)"
PHP_VERSION_LINE="$("$PHP_BIN" -r 'echo "PHP " . PHP_VERSION;')"
COMPOSER_BIN="$(command -v composer 2>/dev/null || true)"
NPM_BIN="$(command -v npm 2>/dev/null || true)"
PM2_BIN="$(command -v pm2 2>/dev/null || true)"

run_composer() {
    if awk 'NR==1 && tolower($0) ~ /php/' "$COMPOSER_BIN" 2>/dev/null | grep -q .; then
        "$PHP_BIN" "$COMPOSER_BIN" "$@"
    else
        "$COMPOSER_BIN" "$@"
    fi
}

echo "============================================================"
echo "  BuzzBlu HRM Auto-Deploy"
echo "  Directory : $PROJECT_DIR"
echo "  Branch    : $BRANCH"
echo "  PHP       : $PHP_VERSION_LINE ($PHP_BIN)"
echo "  Started   : $(date '+%Y-%m-%d %H:%M:%S')"
echo "============================================================"

# 1. Record previous commit to detect dependency changes
OLD_HEAD="$(git rev-parse HEAD 2>/dev/null || echo '')"

# 2. Pull latest code from Git
step "Pulling latest code from origin/${BRANCH}..."
git fetch origin "$BRANCH"
if ! git pull --ff-only origin "$BRANCH"; then
    warn "Fast-forward pull failed; retrying standard pull..."
    git pull origin "$BRANCH" || fail "Git pull failed. Resolve local conflicts on server first."
fi
NEW_HEAD="$(git rev-parse HEAD)"
ok "Updated to commit $(git log -1 --format='%h — %s')"

CHANGED_FILES=""
if [[ -n "$OLD_HEAD" && "$OLD_HEAD" != "$NEW_HEAD" ]]; then
    CHANGED_FILES="$(git diff --name-only "$OLD_HEAD" "$NEW_HEAD" 2>/dev/null || true)"
fi

# 3. Composer dependencies (run if composer.lock changed, vendor missing, or --full)
if [[ -n "$COMPOSER_BIN" ]]; then
    if [[ "$FORCE_FULL" == true ]] || [[ ! -d vendor ]] || echo "$CHANGED_FILES" | grep -qE '^composer\.(json|lock)$'; then
        step "Installing Composer dependencies..."
        run_composer install --no-dev --optimize-autoloader --no-interaction
        ok "Composer dependencies installed."
    else
        step "Refreshing Composer autoloader..."
        run_composer dump-autoload --optimize --no-interaction
        ok "Autoloader optimized."
    fi
else
    warn "composer not found in PATH — skipping Composer step."
fi

# 4. Run database migrations safely
step "Running database migrations..."
"$PHP_BIN" artisan migrate --force
ok "Migrations up to date."

# 5. Frontend dependencies & Vite production build
if [[ -n "$NPM_BIN" ]]; then
    if [[ "$FORCE_FULL" == true ]] || [[ ! -x node_modules/.bin/vite ]] || echo "$CHANGED_FILES" | grep -qE '^package(-lock)?\.json$'; then
        step "Installing npm dependencies..."
        if [[ -f package-lock.json ]]; then
            "$NPM_BIN" ci --no-audit --no-fund || "$NPM_BIN" install --no-audit --no-fund
        else
            "$NPM_BIN" install --no-audit --no-fund
        fi
        ok "npm dependencies installed."
    fi

    step "Building Vite frontend assets (npm run build)..."
    NODE_OPTIONS="${NODE_OPTIONS:---max-old-space-size=1536}" "$NPM_BIN" run build
    ok "Frontend assets built."
else
    warn "npm not found in PATH — skipping frontend build."
fi

# 6. Storage link & writable permissions
if [[ ! -L public/storage && ! -e public/storage ]]; then
    step "Creating public/storage symlink..."
    "$PHP_BIN" artisan storage:link || warn "storage:link skipped."
fi
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# 7. Clear & warm Laravel caches
step "Clearing & rebuilding Laravel caches..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan route:cache || warn "route:cache skipped (closure route present)."
"$PHP_BIN" artisan queue:restart || true
ok "Laravel caches refreshed."

# 8. Restart / Start Biometric WebSocket Server (PM2)
if [[ -n "$PM2_BIN" && -f scripts/biometric-ws-server.mjs ]]; then
    step "Updating Biometric WebSocket Server (PM2)..."
    if "$PM2_BIN" describe bluhrm-biometric >/dev/null 2>&1; then
        "$PM2_BIN" restart bluhrm-biometric --update-env
        ok "PM2 process 'bluhrm-biometric' restarted."
    else
        "$PM2_BIN" start scripts/biometric-ws-server.mjs --name bluhrm-biometric
        ok "PM2 process 'bluhrm-biometric' started."
    fi
    "$PM2_BIN" save >/dev/null 2>&1 || true
else
    warn "PM2 not found — skipping biometric-ws-server restart."
fi

# 9. Quick Tipsoi incremental sync check (optional non-blocking)
step "Triggering post-deploy Tipsoi sync check..."
"$PHP_BIN" artisan tipsoi:sync-attendance || warn "Tipsoi sync check returned non-zero (non-fatal)."

echo ""
echo "============================================================"
echo -e "  ${GREEN}Deploy Completed Successfully!${NC}"
echo "  Commit   : $(git log -1 --format='%h (%ci) %s')"
echo "  Finished : $(date '+%Y-%m-%d %H:%M:%S')"
echo "============================================================"
