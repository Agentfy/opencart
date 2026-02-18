ARG ECR_BASE_IMAGE=php:7.4-apache
FROM ${ECR_BASE_IMAGE}

# Build-time only: version and paths. No DB/URL config — set at container run via env.
ENV OPENCART_VERSION=3.0.3.8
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
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) bcmath gd mbstring mysqli pdo pdo_mysql zip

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
    && rm -rf /tmp/oc/upload/system/storage/vendor \
    && (cd /tmp/oc && composer install --no-dev --no-interaction --prefer-dist --ignore-platform-reqs) \
    && mv /tmp/oc/upload/* ${APACHE_DOCUMENT_ROOT}/ \
    && rm -rf /tmp/opencart.tar.gz /tmp/oc

# Download opencart.sql and fix sort_order for MariaDB 10.5
RUN curl -fsSL "https://raw.githubusercontent.com/opencart/opencart/${OPENCART_VERSION}/upload/install/opencart.sql" -o /opencart.sql \
    && sed -i 's/`sort_order` int(3) NOT NULL,/`sort_order` int(3) NOT NULL DEFAULT 0,/g' /opencart.sql \
    && sed -i 's/`sort_order` int(11) NOT NULL,/`sort_order` int(11) NOT NULL DEFAULT 0,/g' /opencart.sql

# Copy Agentfy module (admin, catalog, system, install.json)
COPY --chown=www-data:www-data admin/ ${APACHE_DOCUMENT_ROOT}/admin/
COPY --chown=www-data:www-data catalog/ ${APACHE_DOCUMENT_ROOT}/catalog/
COPY --chown=www-data:www-data system/ ${APACHE_DOCUMENT_ROOT}/system/
COPY --chown=www-data:www-data install.json ${APACHE_DOCUMENT_ROOT}/install.json

# Config templates (outside volumes so they survive admin/catalog/system mounts)
COPY <<'EOF' /opt/oc-templates/config.php.template
<?php
define('HTTP_SERVER', '__HTTP_SERVER__');
define('HTTPS_SERVER', '__HTTPS_SERVER__');
define('HTTP_CATALOG', '__HTTP_SERVER__');
define('HTTPS_CATALOG', '__HTTPS_SERVER__');

define('DIR_APPLICATION', '/var/www/html/catalog/');
define('DIR_SYSTEM', '/var/www/html/system/');
define('DIR_IMAGE', '/var/www/html/image/');
define('DIR_STORAGE', '/var/www/html/system/storage/');
define('DIR_CATALOG', '/var/www/html/catalog/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/theme/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_MODIFICATION', DIR_STORAGE . 'modification/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', '__DB_HOST__');
define('DB_PORT', '__DB_PORT__');
define('DB_USERNAME', '__DB_USER__');
define('DB_PASSWORD', '__DB_PASSWORD__');
define('DB_DATABASE', '__DB_DATABASE__');
define('DB_PREFIX', '__DB_PREFIX__');
EOF
COPY <<'EOF' /opt/oc-templates/admin_config.php.template
<?php
define('HTTP_SERVER', '__HTTP_SERVER__admin/');
define('HTTP_CATALOG', '__HTTP_SERVER__');
define('HTTPS_SERVER', '__HTTPS_SERVER__admin/');
define('HTTPS_CATALOG', '__HTTPS_SERVER__');

define('DIR_APPLICATION', '/var/www/html/admin/');
define('DIR_SYSTEM', '/var/www/html/system/');
define('DIR_IMAGE', '/var/www/html/image/');
define('DIR_STORAGE', '/var/www/html/system/storage/');
define('DIR_CATALOG', '/var/www/html/catalog/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_MODIFICATION', DIR_STORAGE . 'modification/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', '__DB_HOST__');
define('DB_PORT', '__DB_PORT__');
define('DB_USERNAME', '__DB_USER__');
define('DB_PASSWORD', '__DB_PASSWORD__');
define('DB_DATABASE', '__DB_DATABASE__');
define('DB_PREFIX', '__DB_PREFIX__');

define('OPENCART_SERVER', 'https://www.opencart.com/');
EOF

# Initialization scripts
COPY entrypoint.sh /entrypoint.sh

RUN chmod +x /entrypoint.sh \
    && chown -R www-data:www-data ${APACHE_DOCUMENT_ROOT} \
    && chmod -R 755 ${APACHE_DOCUMENT_ROOT} \
    && chmod -R 775 ${APACHE_DOCUMENT_ROOT}/system/storage \
    && chmod -R 775 ${APACHE_DOCUMENT_ROOT}/image \
    && chmod -R 775 ${APACHE_DOCUMENT_ROOT}/image/cache \
    && chmod -R 775 ${APACHE_DOCUMENT_ROOT}/image/catalog

EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
CMD ["apache2-foreground"]
