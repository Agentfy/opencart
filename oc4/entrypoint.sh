#!/bin/bash
set -e

# Environment variables with defaults
DOCROOT="${APACHE_DOCUMENT_ROOT:-/var/www/html}"
STORAGE="/var/www/storage"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
DB_DATABASE="${DB_DATABASE:-opencart}"
DB_PASSWORD="${DB_PASSWORD:-root}"
DB_PREFIX="${DB_PREFIX:-oc_}"
OPENCART_PASSWORD="${OPENCART_PASSWORD:-pass}"
HTTP_SERVER="${OPENCART_URL_HTTP:-http://localhost/}"
HTTPS_SERVER="${OPENCART_URL_HTTPS:-$HTTP_SERVER}"
ADMIN_DIR="${ADMIN_DIR:-admin}"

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
        -e "s|__ADMIN_DIR__|${ADMIN_DIR}|g" \
        "$1" > "$2"
}

# Helper: Execute MySQL query
mysql_run() {
    mysql --skip-ssl -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_DATABASE}" -N -e "$1"
}

# Helper: Execute MySQL query (suppress errors)
mysql_run_quiet() {
    mysql --skip-ssl -h"${DB_HOST}" -P"${DB_PORT}" -u"${DB_USER}" -p"${DB_PASSWORD}" "${DB_DATABASE}" -e "$1" 2>/dev/null || true
}

# Helper: Generate OpenCart 4 password hash via PHP (bcrypt)
oc4_password_hash() {
    local pass="$1"
    OC4_PASS="$pass" php -r 'echo password_hash(getenv("OC4_PASS"), PASSWORD_BCRYPT) . PHP_EOL;'
}

# Helper: Wait for MySQL to be ready
wait_for_mysql() {
    local host=$1 port=$2 user=$3 pass=$4
    echo "Waiting for MySQL at ${host}:${port}..."
    sleep 3
    until mysql --skip-ssl -h"${host}" -P"${port}" -u"${user}" -p"${pass}" "${DB_DATABASE}" --connect-timeout=5 -e "SELECT 1" 2>/dev/null; do
        sleep 3
    done
    echo "MySQL is ready."
}

# Wait for external MySQL
wait_for_mysql "${DB_HOST}" "${DB_PORT}" "${DB_USER}" "${DB_PASSWORD}"

# Move storage outside of web root (security requirement)
if [ -d "${DOCROOT}/system/storage" ] && [ ! -d "${STORAGE}" ]; then
    mv "${DOCROOT}/system/storage" "${STORAGE}"
    echo "Moved storage directory to ${STORAGE}"
fi

# Ensure storage directory structure exists
mkdir -p "${STORAGE}/cache" "${STORAGE}/download" "${STORAGE}/logs" "${STORAGE}/session" "${STORAGE}/upload"
chown -R www-data:www-data "${STORAGE}"

# Install OpenCart using CLI installer if not yet installed
if ! mysql_run "SHOW TABLES LIKE '${DB_PREFIX}user'" 2>/dev/null | grep -q .; then
    echo "Installing OpenCart via CLI..."

    # CLI installer requires config.php to exist (rename from config-dist.php)
    if [ -f "${DOCROOT}/config-dist.php" ]; then
        cp "${DOCROOT}/config-dist.php" "${DOCROOT}/config.php"
        chown www-data:www-data "${DOCROOT}/config.php"
    fi
    if [ -f "${DOCROOT}/admin/config-dist.php" ]; then
        cp "${DOCROOT}/admin/config-dist.php" "${DOCROOT}/admin/config.php"
        chown www-data:www-data "${DOCROOT}/admin/config.php"
    fi

    php "${DOCROOT}/install/cli_install.php" install \
        --username admin \
        --email admin@admin.local \
        --password "${OPENCART_PASSWORD}" \
        --http_server "${HTTP_SERVER}" \
        --db_driver mysqli \
        --db_hostname "${DB_HOST}" \
        --db_username "${DB_USER}" \
        --db_password "${DB_PASSWORD}" \
        --db_database "${DB_DATABASE}" \
        --db_port "${DB_PORT}" \
        --db_prefix "${DB_PREFIX}"

    # Remove install directory after successful installation
    if mysql_run "SHOW TABLES LIKE '${DB_PREFIX}user'" 2>/dev/null | grep -q .; then
        rm -rf "${DOCROOT}/install"
        # Update storage path in generated configs
        sed -i "s|DIR_STORAGE', DIR_SYSTEM . 'storage/'|DIR_STORAGE', '/var/www/storage/'|g" "${DOCROOT}/config.php" "${DOCROOT}/admin/config.php"
        # Rename admin directory if custom name specified
        if [ "${ADMIN_DIR}" != "admin" ] && [ -d "${DOCROOT}/admin" ]; then
            mv "${DOCROOT}/admin" "${DOCROOT}/${ADMIN_DIR}"
            sed -i "s|HTTP_SERVER', '${HTTP_SERVER}admin/'|HTTP_SERVER', '${HTTP_SERVER}${ADMIN_DIR}/'|g" "${DOCROOT}/${ADMIN_DIR}/config.php"
            sed -i "s|DIR_APPLICATION', DIR_OPENCART . 'admin/'|DIR_APPLICATION', DIR_OPENCART . '${ADMIN_DIR}/'|g" "${DOCROOT}/${ADMIN_DIR}/config.php"
            echo "Admin directory renamed to ${ADMIN_DIR}"
        fi
        echo "OpenCart installed successfully. Install directory removed."
    else
        echo "ERROR: OpenCart installation failed!"
    fi
else
    # Generate config files from templates if already installed
    echo "OpenCart already installed."

    # Rename admin directory if custom name specified and not yet renamed
    if [ "${ADMIN_DIR}" != "admin" ] && [ -d "${DOCROOT}/admin" ] && [ ! -d "${DOCROOT}/${ADMIN_DIR}" ]; then
        mv "${DOCROOT}/admin" "${DOCROOT}/${ADMIN_DIR}"
        echo "Admin directory renamed to ${ADMIN_DIR}"
    fi

    # Determine actual admin directory name
    ACTUAL_ADMIN_DIR="${ADMIN_DIR}"
    if [ ! -d "${DOCROOT}/${ADMIN_DIR}" ] && [ -d "${DOCROOT}/admin" ]; then
        ACTUAL_ADMIN_DIR="admin"
    fi

    substitute_config "${DOCROOT}/config.php.template" "${DOCROOT}/config.php"
    substitute_config "${DOCROOT}/${ACTUAL_ADMIN_DIR}/config.php.template" "${DOCROOT}/${ACTUAL_ADMIN_DIR}/config.php"
    chown www-data:www-data "${DOCROOT}/config.php" "${DOCROOT}/${ACTUAL_ADMIN_DIR}/config.php"

    # Ensure install directory is removed
    rm -rf "${DOCROOT}/install" 2>/dev/null || true
fi

# ============================================================
# Post-install: Create users and install Agentfy module
#   admin — Top Administrator (full access)
#   demo / demo — Demo (Agentfy module access only)
# ============================================================

# Create or reset admin user (admin) — Top Administrator
hash=$(oc4_password_hash "${OPENCART_PASSWORD}")
if mysql_run "SELECT user_id FROM ${DB_PREFIX}user WHERE username = 'admin'" 2>/dev/null | grep -q .; then
    mysql_run_quiet "UPDATE ${DB_PREFIX}user SET password = '${hash}', user_group_id = 1, firstname = 'Admin', lastname = 'Admin', email = 'admin@admin.local', image = '', code = '', ip = '', status = 1 WHERE username = 'admin'"
    echo "Reset password for user 'admin' / '${OPENCART_PASSWORD}' (Top Administrator)."
else
    mysql_run_quiet "INSERT INTO ${DB_PREFIX}user SET user_group_id = 1, username = 'admin',
        password = '${hash}', firstname = 'Admin', lastname = 'Admin',
        email = 'admin@admin.local', image = '', code = '', ip = '', status = 1, date_added = NOW()"
    echo "Created user 'admin' / '${OPENCART_PASSWORD}' (Top Administrator)."
fi


# Register and enable Agentfy module (OC4 uses extension column)
if ! mysql_run "SELECT extension_id FROM ${DB_PREFIX}extension WHERE type = 'module' AND code = 'agentfy'" 2>/dev/null | grep -q .; then
    mysql_run_quiet "INSERT INTO ${DB_PREFIX}extension SET type = 'module', code = 'agentfy', extension = 'agentfy'"
    echo "Agentfy module registered."
fi

# Register Agentfy extension install record
EXTENSION_INSTALL_ID=$(mysql_run "SELECT extension_install_id FROM ${DB_PREFIX}extension_install WHERE code = 'agentfy' LIMIT 1" 2>/dev/null)
if [ -z "$EXTENSION_INSTALL_ID" ]; then
    mysql_run_quiet "INSERT INTO ${DB_PREFIX}extension_install SET extension_id = 0, extension_download_id = 0, name = 'Agentfy Ai', code = 'agentfy', version = '1.0.0', author = 'Agentfy.ai', link = 'https://agentfy.ai', status = 1, date_added = NOW()"
    EXTENSION_INSTALL_ID=$(mysql_run "SELECT extension_install_id FROM ${DB_PREFIX}extension_install WHERE code = 'agentfy' LIMIT 1" 2>/dev/null)
    echo "Agentfy extension install record created (id=${EXTENSION_INSTALL_ID})."
fi

# Scan extension folder and register paths in oc_extension_path
if [ -n "$EXTENSION_INSTALL_ID" ] && [ -d "${DOCROOT}/extension/agentfy" ]; then
    echo "Scanning Agentfy extension paths..."

    # Get existing paths for this extension
    EXISTING_PATHS=$(mysql_run "SELECT path FROM ${DB_PREFIX}extension_path WHERE extension_install_id = ${EXTENSION_INSTALL_ID}" 2>/dev/null | tr '\n' '|')

    # Find all files and directories, remove docroot prefix, add to DB if missing
    find "${DOCROOT}/extension/agentfy" -mindepth 0 | while read -r FULL_PATH; do
        # Remove docroot/extension/ prefix to get relative path
        REL_PATH="${FULL_PATH#${DOCROOT}/extension/}"

        # Check if path already exists
        if [[ "|${EXISTING_PATHS}|" != *"|${REL_PATH}|"* ]]; then
            mysql_run_quiet "INSERT INTO ${DB_PREFIX}extension_path SET extension_install_id = ${EXTENSION_INSTALL_ID}, path = '${REL_PATH}'"
        fi
    done

    PATH_COUNT=$(mysql_run "SELECT COUNT(*) FROM ${DB_PREFIX}extension_path WHERE extension_install_id = ${EXTENSION_INSTALL_ID}" 2>/dev/null)
    echo "Agentfy extension paths registered (${PATH_COUNT} paths)."
fi

echo "Agentfy module events installed."

exec "$@"
