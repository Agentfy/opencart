#!/bin/bash
set -e

# Environment variables with defaults
DOCROOT="${APACHE_DOCUMENT_ROOT:-/var/www/html}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
DB_DATABASE="${DB_DATABASE:-opencart}"
DB_PASSWORD="${DB_PASSWORD:-root}"
DB_PREFIX="${DB_PREFIX:-oc_}"
OPENCART_PASSWORD="${OPENCART_PASSWORD:-pass}"
HTTP_SERVER="${OPENCART_URL_HTTP:-http://localhost/}"
HTTPS_SERVER="${OPENCART_URL_HTTPS:-$HTTP_SERVER}"

# Helper: Substitute env vars in config templates
substitute_config() {
    sed -e "s|__DB_HOST__|${DB_HOST}|g" \
        -e "s|__DB_PORT__|${DB_PORT}|g" \
        -e "s|__DB_USER__|${DB_USER}|g" \
        -e "s|__DB_PASSWORD__|${DB_PASSWORD}|g" \
        -e "s|__DB_DATABASE__|${DB_DATABASE}|g" \
        -e "s|__DB_PREFIX__|${DB_PREFIX}|g" \
        -e "s|__HTTP_SERVER__|${HTTP_SERVER}|g" \
        -e "s|__HTTPS_SERVER__|${HTTPS_SERVER}|g" \
        "$1" > "$2"
}

# Helper: Execute MySQL query
mysql_run() {
    mysql -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_DATABASE}" -N -e "$1"
}

# Helper: Execute MySQL query (suppress errors)
mysql_run_quiet() {
    mysql -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_DATABASE}" -e "$1" 2>/dev/null || true
}

# Helper: Generate OpenCart 3 password hash via PHP (same as OpenCart model)
oc3_password_hash() {
    local pass="$1"
    OC3_PASS="$pass" php -r '
        $p = getenv("OC3_PASS");
        $salt = substr(md5(uniqid((string)mt_rand(), true)), 0, 9);
        $h = sha1($salt . sha1($salt . sha1($p)));
        echo $salt . ":" . $h . PHP_EOL;
    '
}

# Helper: Wait for MySQL to be ready
wait_for_mysql() {
    local host=$1 port=$2 user=$3 pass=$4
    echo "Waiting for MySQL at ${host}:${port}..."
    until mysql -h"${host}" -P"${port}" -u"${user}" -p"${pass}" -e "SELECT 1" 2>/dev/null; do
        sleep 2
    done
    echo "MySQL is ready."
}

# Wait for external MySQL
wait_for_mysql "${DB_HOST}" "${DB_PORT}" "${DB_USER}" "${DB_PASSWORD}"

# Generate OpenCart config files from templates (templates live outside volume-mounted dirs)
echo "Generating OpenCart config files..."
substitute_config "/opt/oc-templates/config.php.template" "${DOCROOT}/config.php"
substitute_config "/opt/oc-templates/admin_config.php.template" "${DOCROOT}/admin/config.php"
chown www-data:www-data "${DOCROOT}/config.php" "${DOCROOT}/admin/config.php"

# Import OpenCart database if empty (patch sort_order for MariaDB 10.5+)
if ! mysql_run "SHOW TABLES LIKE '${DB_PREFIX}user'" 2>/dev/null | grep -q .; then
    echo "Importing OpenCart database..."
    sed -i.bak 's/`sort_order` int(\(3\|11\)) NOT NULL,/`sort_order` int(\1) NOT NULL DEFAULT 0,/g' /opencart.sql 2>/dev/null || true
    { echo "SET SESSION sql_mode = '';"; cat /opencart.sql; } | \
        mysql -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_DATABASE}"
    echo "Database imported."
fi

# ============================================================
# Post-install: Create users and install Agentfy module
#   admin— Top Administrator (full access)
#   demo / demo     — Demo (Agentfy module access only)
# ============================================================

# Create or reset admin user (admin) — Top Administrator
IFS=: read -r salt hash < <(oc3_password_hash "${OPENCART_PASSWORD}") || true
if mysql_run "SELECT user_id FROM ${DB_PREFIX}user WHERE username = 'admin'" 2>/dev/null | grep -q .; then
    mysql_run_quiet "UPDATE ${DB_PREFIX}user SET salt = '${salt}', password = '${hash}', user_group_id = 1, firstname = 'Admin', lastname = 'Admin', email = 'admin@admin.local', image = '', code = '', ip = '', status = 1 WHERE username = 'admin'"
    echo "Reset password for user 'admin' / '${OPENCART_PASSWORD}' (Top Administrator)."
else
    mysql_run_quiet "INSERT INTO ${DB_PREFIX}user SET user_group_id = 1, username = 'admin',
        salt = '${salt}', password = '${hash}', firstname = 'Admin', lastname = 'Admin',
        email = 'admin@admin.local', image = '', code = '', ip = '', status = 1, date_added = NOW()"
    echo "Created user 'admin' / '${OPENCART_PASSWORD}' (Top Administrator)."
fi

exec "$@"
