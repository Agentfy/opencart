ARG ECR_BASE_IMAGE=php:8.2-apache
FROM ${ECR_BASE_IMAGE}

# Build-time only: version and paths. No DB/URL config — set at container run via env.
ENV OPENCART_VERSION=4.1.0.3
ENV OPENCART_URL=https://github.com/opencart/opencart/archive/refs/tags/${OPENCART_VERSION}.tar.gz
ENV APACHE_DOCUMENT_ROOT=/var/www/html

RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt,sharing=locked \
    apt-get update && apt-get install -y --no-install-recommends \
        curl \
        default-mysql-client \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libxml2-dev \
        libzip-dev \
        jq \
        mariadb-client \
        mariadb-server \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) bcmath gd mbstring mysqli pdo pdo_mysql zip

RUN sed -i 's/bind-address.*= 127.0.0.1/bind-address = 0.0.0.0/' /etc/mysql/mariadb.conf.d/50-server.cnf

RUN a2enmod rewrite headers \
    && echo 'LimitRequestFieldSize 32768' > /etc/apache2/conf-available/request-limits.conf \
    && echo 'LimitRequestLine 32768' >> /etc/apache2/conf-available/request-limits.conf \
    && a2enconf request-limits

RUN --mount=type=cache,target=/root/.composer \
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN --mount=type=cache,target=/root/.composer \
    curl -fsSL "${OPENCART_URL}" -o /tmp/opencart.tar.gz \
    && mkdir -p /tmp/oc \
    && tar -xzf /tmp/opencart.tar.gz -C /tmp/oc --strip-components=1 \
    && (cd /tmp/oc/upload && composer install --no-dev --no-interaction --prefer-dist --ignore-platform-reqs || true) \
    && mv /tmp/oc/upload/* ${APACHE_DOCUMENT_ROOT}/ \
    && rm -rf /tmp/opencart.tar.gz /tmp/oc

# Copy Agentfy extension
COPY --chown=www-data:www-data admin ${APACHE_DOCUMENT_ROOT}/extension/agentfy/admin/
COPY --chown=www-data:www-data catalog ${APACHE_DOCUMENT_ROOT}/extension/agentfy/catalog/
COPY --chown=www-data:www-data image ${APACHE_DOCUMENT_ROOT}/extension/agentfy/image/
COPY --chown=www-data:www-data system ${APACHE_DOCUMENT_ROOT}/extension/agentfy/system/
COPY --chown=www-data:www-data install.json ${APACHE_DOCUMENT_ROOT}/install.json

# Catalog config template (env vars substituted at runtime)
COPY <<'EOF' ${APACHE_DOCUMENT_ROOT}/config.php.template
<?php
// Application
define('APPLICATION', 'Catalog');

// HTTP
define('HTTP_SERVER', '__HTTP_SERVER__');

// DIR
define('DIR_OPENCART', '/var/www/html/');
define('DIR_APPLICATION', DIR_OPENCART . 'catalog/');
define('DIR_EXTENSION', DIR_OPENCART . 'extension/');
define('DIR_IMAGE', DIR_OPENCART . 'image/');
define('DIR_SYSTEM', DIR_OPENCART . 'system/');
define('DIR_STORAGE', '/var/www/storage/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

// DB
define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', '__DB_HOST__');
define('DB_USERNAME', '__DB_USER__');
define('DB_PASSWORD', '__DB_PASSWORD__');
define('DB_DATABASE', '__DB_DATABASE__');
define('DB_PORT', '__DB_PORT__');
define('DB_PREFIX', '__DB_PREFIX__');
EOF

# Admin config template
COPY <<'EOF' ${APACHE_DOCUMENT_ROOT}/admin/config.php.template
<?php
// Application
define('APPLICATION', 'Admin');

// HTTP
define('HTTP_SERVER', '__HTTP_SERVER____ADMIN_DIR__/');
define('HTTP_CATALOG', '__HTTP_SERVER__');

// DIR
define('DIR_OPENCART', '/var/www/html/');
define('DIR_APPLICATION', DIR_OPENCART . '__ADMIN_DIR__/');
define('DIR_EXTENSION', DIR_OPENCART . 'extension/');
define('DIR_IMAGE', DIR_OPENCART . 'image/');
define('DIR_SYSTEM', DIR_OPENCART . 'system/');
define('DIR_STORAGE', '/var/www/storage/');
define('DIR_CATALOG', DIR_OPENCART . 'catalog/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

// DB
define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', '__DB_HOST__');
define('DB_USERNAME', '__DB_USER__');
define('DB_PASSWORD', '__DB_PASSWORD__');
define('DB_DATABASE', '__DB_DATABASE__');
define('DB_PORT', '__DB_PORT__');
define('DB_PREFIX', '__DB_PREFIX__');

// OpenCart API
define('OPENCART_SERVER', 'https://www.opencart.com/');
EOF

# Initialization scripts
COPY entrypoint.sh /entrypoint.sh

RUN chmod +x /entrypoint.sh \
    && chown -R www-data:www-data ${APACHE_DOCUMENT_ROOT} \
    && chmod -R 755 ${APACHE_DOCUMENT_ROOT} \
    && chmod -R 775 ${APACHE_DOCUMENT_ROOT}/system/storage \
    && chmod -R 775 ${APACHE_DOCUMENT_ROOT}/image

EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
CMD ["apache2-foreground"]
