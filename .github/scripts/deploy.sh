#!/usr/bin/env bash
set -euo pipefail

TMP_DIR="${1:-}"
if [ -z "$TMP_DIR" ] || [ ! -d "$TMP_DIR" ]; then
  echo "ERROR: Invalid temporary staging directory."
  exit 1
fi

# Load escaped deployment variables
# shellcheck source=/dev/null
source "${TMP_DIR}/deploy_vars.sh"

# Save deploy config into non-Laravel shell vars and unset APP_*/DB_*/MAIL_*
# so empty GitHub Secrets NEVER override Hostinger's .env during artisan commands!
CFG_APP_NAME="${APP_NAME:-Nutrition Shop}"
CFG_APP_URL="${APP_URL:-}"
CFG_APP_LOCALE="${APP_LOCALE:-en}"
CFG_DB_HOST="${DB_HOST:-127.0.0.1}"
CFG_DB_PORT="${DB_PORT:-3306}"
CFG_DB_DATABASE="${DB_DATABASE:-}"
CFG_DB_USERNAME="${DB_USERNAME:-}"
CFG_DB_PASSWORD="${DB_PASSWORD:-}"
CFG_DB_ROOT_USERNAME="${DB_ROOT_USERNAME:-}"
CFG_DB_ROOT_PASSWORD="${DB_ROOT_PASSWORD:-}"
CFG_MAIL_MAILER="${MAIL_MAILER:-log}"
CFG_MAIL_HOST="${MAIL_HOST:-127.0.0.1}"
CFG_MAIL_PORT="${MAIL_PORT:-2525}"
CFG_MAIL_USERNAME="${MAIL_USERNAME:-}"
CFG_MAIL_PASSWORD="${MAIL_PASSWORD:-}"
CFG_MAIL_FROM_ADDRESS="${MAIL_FROM_ADDRESS:-hello@example.com}"

unset APP_NAME APP_URL APP_LOCALE DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD DB_ROOT_USERNAME DB_ROOT_PASSWORD MAIL_MAILER MAIL_HOST MAIL_PORT MAIL_USERNAME MAIL_PASSWORD MAIL_FROM_ADDRESS

DEPLOY_PATH="${DEPLOY_PATH%/}"
MAINTENANCE_ENABLED="false"
PHP_BIN=""

cleanup() {
  local exit_code=$?
  if [ "$MAINTENANCE_ENABLED" = "true" ] && [ -n "$PHP_BIN" ] && [ -f "${DEPLOY_PATH}/artisan" ]; then
    echo "==> Bringing application back online..."
    "$PHP_BIN" "${DEPLOY_PATH}/artisan" up || true
  fi
  rm -rf "$TMP_DIR"
  exit "$exit_code"
}
trap cleanup EXIT

detect_php() {
  if [ -n "${SSH_PHP_BIN:-}" ]; then
    echo "$SSH_PHP_BIN"
    return 0
  fi

  local candidates=(
    "/usr/bin/php8.5"
    "/usr/bin/php8.4"
    "/opt/alt/php85/usr/bin/php"
    "/opt/alt/php84/usr/bin/php"
    "php8.5"
    "php8.4"
    "php"
  )

  for bin in "${candidates[@]}"; do
    if command -v "$bin" >/dev/null 2>&1; then
      local ver_id
      ver_id=$("$bin" -r 'echo PHP_VERSION_ID;' 2>/dev/null || echo "0")
      if [ "$ver_id" -ge 80401 ] 2>/dev/null; then
        echo "$bin"
        return 0
      fi
    fi
  done

  echo "php"
}

PHP_BIN="$(detect_php)"
echo "==> Using PHP binary: ${PHP_BIN}"
"$PHP_BIN" -v | head -n 1

PHP_VERSION_ID=$("$PHP_BIN" -r 'echo PHP_VERSION_ID;' 2>/dev/null || echo "0")
if [ "$PHP_VERSION_ID" -lt 80401 ]; then
  echo "ERROR: Locked Symfony 8.2 dependencies require PHP >= 8.4.1, but detected PHP version ID ${PHP_VERSION_ID}."
  echo "Set the SSH_PHP_BIN secret to your Hostinger PHP 8.4+ binary path (e.g. /usr/bin/php8.4 or /opt/alt/php84/usr/bin/php) and select PHP 8.4 in hPanel."
  exit 1
fi

mkdir -p "$DEPLOY_PATH"
cd "$DEPLOY_PATH"

IS_FIRST_DEPLOY="false"
if [ ! -f "${DEPLOY_PATH}/.env" ]; then
  IS_FIRST_DEPLOY="true"
  echo "==> First deployment detected (.env not found)."
  # Remove Hostinger's default placeholder file if present
  rm -f "${DEPLOY_PATH}/default.php"
else
  echo "==> Subsequent deployment detected (.env already exists)."
  if [ -f "${DEPLOY_PATH}/artisan" ]; then
    echo "==> Enabling maintenance mode..."
    "$PHP_BIN" artisan down --retry=60 || true
    MAINTENANCE_ENABLED="true"
  fi
fi

echo "==> Replacing built vendor/ and public/build/ directories..."
rm -rf "${DEPLOY_PATH}/vendor" "${DEPLOY_PATH}/public/build"

echo "==> Extracting production bundle into ${DEPLOY_PATH}..."
tar -xzf "${TMP_DIR}/release.tar.gz" -C "$DEPLOY_PATH"

echo "==> Ensuring Laravel writable directories exist..."
mkdir -p \
  storage/app/public \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# For Hostinger public_html/ hosting: route requests to public/ and protect sensitive files
if [ "${HOSTINGER_PUBLIC_HTML_REDIRECT:-true}" = "true" ] && [ ! -f "${DEPLOY_PATH}/.htaccess" ]; then
  echo "==> Creating root .htaccess to forward requests to public/..."
  cat > "${DEPLOY_PATH}/.htaccess" <<'EOF'
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Block access to sensitive files
    RewriteRule ^(\.env|\.git|composer\.(json|lock)|package(-lock)?\.json|artisan) - [F,L,NC]

    # Forward all requests to public/
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
EOF
fi

if [ "$IS_FIRST_DEPLOY" = "true" ]; then
  echo "==> Preparing dynamic hard-to-guess MySQL credentials..."

  # Generate random unguessable DB name, username, and strong password if not explicitly provided
  DB_PREFIX="$(printf '%s' "${SSH_USER:-app}" | tr -cd 'a-zA-Z0-9_' | cut -c1-10)"
  [ -z "$DB_PREFIX" ] && DB_PREFIX="app"

  if [ -z "${CFG_DB_DATABASE:-}" ]; then
    CFG_DB_DATABASE="${DB_PREFIX}_db_$("$PHP_BIN" -r 'echo bin2hex(random_bytes(6));')"
  fi

  if [ -z "${CFG_DB_USERNAME:-}" ]; then
    CFG_DB_USERNAME="${DB_PREFIX}_u_$("$PHP_BIN" -r 'echo bin2hex(random_bytes(5));')"
  fi

  if [ -z "${CFG_DB_PASSWORD:-}" ]; then
    CFG_DB_PASSWORD="$("$PHP_BIN" -r '
      $chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#%^&*_-+=";
      $max = strlen($chars) - 1;
      $pass = "";
      for ($i = 0; $i < 28; $i++) {
          $pass .= $chars[random_int(0, $max)];
      }
      echo $pass;
    ')"
  fi

  export CFG_APP_NAME CFG_APP_URL CFG_APP_LOCALE CFG_DB_HOST CFG_DB_PORT CFG_DB_DATABASE CFG_DB_USERNAME CFG_DB_PASSWORD CFG_DB_ROOT_USERNAME CFG_DB_ROOT_PASSWORD CFG_MAIL_MAILER CFG_MAIL_HOST CFG_MAIL_PORT CFG_MAIL_USERNAME CFG_MAIL_PASSWORD CFG_MAIL_FROM_ADDRESS

  echo "==> Creating MySQL database and user automatically..."
  SQL_FILE="${TMP_DIR}/init_db.sql"
  "$PHP_BIN" -r '
    $db   = getenv("CFG_DB_DATABASE");
    $user = getenv("CFG_DB_USERNAME");
    $pass = getenv("CFG_DB_PASSWORD");

    $safeDb   = "`" . str_replace("`", "``", $db) . "`";
    $safeUser = str_replace(["\\", "\x27"], ["\\\\", "\\\x27"], $user);
    $safePass = str_replace(["\\", "\x27"], ["\\\\", "\\\x27"], $pass);

    $sql = implode("\n", [
        "CREATE DATABASE IF NOT EXISTS {$safeDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;",
        "CREATE USER IF NOT EXISTS \x27{$safeUser}\x27@\x27localhost\x27 IDENTIFIED BY \x27{$safePass}\x27;",
        "CREATE USER IF NOT EXISTS \x27{$safeUser}\x27@\x27127.0.0.1\x27 IDENTIFIED BY \x27{$safePass}\x27;",
        "GRANT ALL PRIVILEGES ON {$safeDb}.* TO \x27{$safeUser}\x27@\x27localhost\x27;",
        "GRANT ALL PRIVILEGES ON {$safeDb}.* TO \x27{$safeUser}\x27@\x27127.0.0.1\x27;",
        "FLUSH PRIVILEGES;",
        "",
    ]);
    file_put_contents($argv[1], $sql);
  ' "$SQL_FILE"
  chmod 600 "$SQL_FILE"

  DB_CREATED="false"

  # Method 1: Explicit DB_ROOT_USERNAME / DB_ROOT_PASSWORD via PHP PDO
  if [ -n "${CFG_DB_ROOT_USERNAME:-}" ]; then
    echo "   -> Creating database using DB_ROOT_USERNAME via PDO..."
    if "$PHP_BIN" -r '
      $pdo = new PDO(
        "mysql:host=" . (getenv("CFG_DB_HOST") ?: "127.0.0.1") . ";port=" . (getenv("CFG_DB_PORT") ?: "3306") . ";charset=utf8mb4",
        getenv("CFG_DB_ROOT_USERNAME"),
        getenv("CFG_DB_ROOT_PASSWORD") ?: "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
      );
      foreach (array_filter(array_map("trim", explode(";", file_get_contents($argv[1])))) as $stmt) {
        $pdo->exec($stmt);
      }
    ' "$SQL_FILE"; then
      DB_CREATED="true"
    fi
  fi

  # Method 2: Direct mysql CLI as current SSH user (works with ~/.my.cnf, root SSH, or unix_socket)
  if [ "$DB_CREATED" = "false" ] && command -v mysql >/dev/null 2>&1; then
    if mysql < "$SQL_FILE" 2>/dev/null; then
      echo "   -> Database & user created via mysql CLI (current SSH user)."
      DB_CREATED="true"
    elif mysql -u root < "$SQL_FILE" 2>/dev/null; then
      echo "   -> Database & user created via mysql -u root."
      DB_CREATED="true"
    elif command -v sudo >/dev/null 2>&1 && sudo -n mysql < "$SQL_FILE" 2>/dev/null; then
      echo "   -> Database & user created via sudo mysql."
      DB_CREATED="true"
    fi
  fi

  # Method 3: Try connecting via PDO with the target DB credentials (in case DB already exists or user has CREATE privilege)
  if [ "$DB_CREATED" = "false" ]; then
    if "$PHP_BIN" -r '
      $host = getenv("CFG_DB_HOST") ?: "127.0.0.1";
      $port = getenv("CFG_DB_PORT") ?: "3306";
      $db   = getenv("CFG_DB_DATABASE");
      $user = getenv("CFG_DB_USERNAME");
      $pass = getenv("CFG_DB_PASSWORD");
      $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
      try {
        $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, $opts);
        $safeDb = "`" . str_replace("`", "``", $db) . "`";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS {$safeDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        exit(0);
      } catch (Throwable $e) {
        new PDO("mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4", $user, $pass, $opts);
        exit(0);
      }
    ' 2>/dev/null; then
      echo "   -> Database verified/created via PDO."
      DB_CREATED="true"
    fi
  fi

  rm -f "$SQL_FILE"

  if [ "$DB_CREATED" = "false" ]; then
    echo "ERROR: Could not automatically create MySQL database '${CFG_DB_DATABASE}'."
    echo "Ensure the SSH user can run 'mysql' (via ~/.my.cnf or unix_socket), or set DB_ROOT_USERNAME and DB_ROOT_PASSWORD secrets."
    exit 1
  fi

  echo "   -> Generated dynamic database: ${CFG_DB_DATABASE} (user: ${CFG_DB_USERNAME})"

  echo "==> Generating production .env file..."
  "$PHP_BIN" -r '
    $escape = function (string $val): string {
        $val = str_replace(["\\", "\""], ["\\\\", "\\\""], $val);
        return "\"" . $val . "\"";
    };

    $env = [
        "APP_NAME=" . $escape(getenv("CFG_APP_NAME") ?: "Nutrition Shop"),
        "APP_ENV=production",
        "APP_KEY=",
        "APP_DEBUG=false",
        "APP_URL=" . (getenv("CFG_APP_URL") ?: "http://localhost"),
        "",
        "APP_LOCALE=" . (getenv("CFG_APP_LOCALE") ?: "en"),
        "APP_FALLBACK_LOCALE=en",
        "APP_FAKER_LOCALE=en_US",
        "",
        "APP_MAINTENANCE_DRIVER=file",
        "BCRYPT_ROUNDS=12",
        "",
        "LOG_CHANNEL=stack",
        "LOG_STACK=single",
        "LOG_DEPRECATIONS_CHANNEL=null",
        "LOG_LEVEL=error",
        "",
        "DB_CONNECTION=mysql",
        "DB_HOST=" . (getenv("CFG_DB_HOST") ?: "127.0.0.1"),
        "DB_PORT=" . (getenv("CFG_DB_PORT") ?: "3306"),
        "DB_DATABASE=" . $escape(getenv("CFG_DB_DATABASE") ?: ""),
        "DB_USERNAME=" . $escape(getenv("CFG_DB_USERNAME") ?: ""),
        "DB_PASSWORD=" . $escape(getenv("CFG_DB_PASSWORD") ?: ""),
        "",
        "SESSION_DRIVER=database",
        "SESSION_LIFETIME=120",
        "SESSION_ENCRYPT=false",
        "SESSION_PATH=/",
        "SESSION_DOMAIN=null",
        "",
        "BROADCAST_CONNECTION=log",
        "FILESYSTEM_DISK=local",
        "QUEUE_CONNECTION=database",
        "CACHE_STORE=database",
        "",
        "MAIL_MAILER=" . (getenv("CFG_MAIL_MAILER") ?: "log"),
        "MAIL_HOST=" . (getenv("CFG_MAIL_HOST") ?: "127.0.0.1"),
        "MAIL_PORT=" . (getenv("CFG_MAIL_PORT") ?: "2525"),
        "MAIL_USERNAME=" . ((getenv("CFG_MAIL_USERNAME") !== false && getenv("CFG_MAIL_USERNAME") !== "") ? $escape(getenv("CFG_MAIL_USERNAME")) : "null"),
        "MAIL_PASSWORD=" . ((getenv("CFG_MAIL_PASSWORD") !== false && getenv("CFG_MAIL_PASSWORD") !== "") ? $escape(getenv("CFG_MAIL_PASSWORD")) : "null"),
        "MAIL_FROM_ADDRESS=" . $escape(getenv("CFG_MAIL_FROM_ADDRESS") ?: "hello@example.com"),
        "MAIL_FROM_NAME=\"\${APP_NAME}\"",
        "",
        "VITE_APP_NAME=\"\${APP_NAME}\"",
        "",
    ];

    file_put_contents(".env", implode("\n", $env));
  '
  chmod 600 .env

  echo "==> Generating APP_KEY..."
  "$PHP_BIN" artisan key:generate --force
fi

echo "==> Running package discovery..."
"$PHP_BIN" artisan package:discover --ansi

if [ ! -L "${DEPLOY_PATH}/public/storage" ]; then
  echo "==> Creating public/storage symlink..."
  "$PHP_BIN" artisan storage:link || true
fi

echo "==> Running database migrations..."
"$PHP_BIN" artisan migrate --force

if [ "$FORCE_SEED" = "true" ] || { [ "$IS_FIRST_DEPLOY" = "true" ] && [ "${SEED_ON_FIRST_DEPLOY:-true}" = "true" ]; }; then
  echo "==> Seeding database..."
  "$PHP_BIN" artisan db:seed --force
  echo "==> Syncing local catalog & brand assets..."
  "$PHP_BIN" artisan store:sync-assets || true
fi

echo "==> Optimizing Laravel caches for production..."
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize

echo "==> Restarting queue workers (if any)..."
"$PHP_BIN" artisan queue:restart || true

if [ "$MAINTENANCE_ENABLED" = "true" ]; then
  echo "==> Bringing application back online..."
  "$PHP_BIN" artisan up
  MAINTENANCE_ENABLED="false"
fi

echo "==> Deployment completed successfully!"
