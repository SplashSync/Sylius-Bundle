################################################################################
#
#  This file is part of SplashSync Project.
#
#  Copyright (C) Splash Sync <www.splashsync.com>
#
#  This program is distributed in the hope that it will be useful,
#  but WITHOUT ANY WARRANTY; without even the implied warranty of
#  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
#
#  For the full copyright and license information, please view the LICENSE
#  file that was distributed with this source code.
#
#  @author Bernard Paquier <contact@splashsync.com>
#
################################################################################

################################################################################
# Sylius All-In-One Image — Local Dev & CI/CD
#
#  - Base: BadPixxel PHP SDK (Alpine + PHP 8.2+ + FrankenPHP + composer + make)
#  - Sylius Standard installed at build time, core pinned on the skeleton minor
#  - SQLite database built with fixtures (template), copied in RAM at startup:
#    each container start = a fresh database, no MySQL server needed
#  - Front assets compiled (admin usable in a browser), Node removed afterwards
#  - In-container Makefile (make help) replaces the legacy install scripts
#
# Build context: docker/sylius/
################################################################################

ARG PHP_VERSION=8.2
FROM registry.gitlab.com/badpixxel-projects/php-sdk:php-${PHP_VERSION}

ARG SYLIUS_VERSION=1.14
ARG WITH_ASSETS=1

ENV SYLIUS_VERSION=${SYLIUS_VERSION} \
    COMPOSER_MEMORY_LIMIT=-1 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    APP_ENV=test \
    APP_DEBUG=0 \
    SYMFONY_DEPRECATIONS_HELPER=disabled \
    SYLIUS_DB_TEMPLATE=/var/www/html/var/db/sylius.sqlite \
    SYLIUS_DB=/dev/shm/sylius.sqlite \
    SERVER_ROOT=/var/www/html/public

# Messenger: no worker in these containers, all transports synchronous
# (same values as the Sylius Standard .env.test, applied to all environments)
ENV MESSENGER_TRANSPORT_DSN=sync:// \
    SYLIUS_MESSENGER_TRANSPORT_MAIN_DSN=sync:// \
    SYLIUS_MESSENGER_TRANSPORT_MAIN_FAILED_DSN=sync:// \
    SYLIUS_MESSENGER_TRANSPORT_CATALOG_PROMOTION_REMOVAL_DSN=sync:// \
    SYLIUS_MESSENGER_TRANSPORT_CATALOG_PROMOTION_REMOVAL_FAILED_DSN=sync:// \
    SYLIUS_MESSENGER_TRANSPORT_PAYMENT_REQUEST_DSN=sync:// \
    SYLIUS_MESSENGER_TRANSPORT_PAYMENT_REQUEST_FAILED_DSN=sync://

# Build steps work on the template database
ENV DATABASE_URL="sqlite:///${SYLIUS_DB_TEMPLATE}"

################################################################################
# Composer: plugins & security blocking (outdated Sylius versions are wanted)
RUN composer config --global --no-plugins allow-plugins.symfony/flex true \
 && composer config --global --no-plugins allow-plugins.symfony/runtime true \
 && composer config --global --no-plugins allow-plugins.symfony/thanks false \
 && composer config --global --no-plugins allow-plugins.phpstan/extension-installer true \
 && composer config --global --no-plugins allow-plugins.dealerdirect/phpcodesniffer-composer-installer false \
 && composer config --global --no-plugins allow-plugins.rector/extension-installer false \
 && composer config --global --no-plugins audit.block-insecure false

################################################################################
# Sylius Standard: skeleton + core pinned on the SAME minor version
#   - without the pin, sylius-standard 2.2 resolves sylius/sylius 2.3 (broken)
#   - sylius-standard 2.2 still declares FOSRestBundle, not installed anymore
#   - Sylius 2.3: the console instantiates sylius:fixtures:list at startup,
#     which loads Doctrine metadata, so with APP_DEBUG=0 the optional
#     DoctrineMetadataCacheWarmer refuses to run (cache:clear fails).
#     Composer scripts run in debug, test caches skip optional warmers.
WORKDIR /
RUN rm -rf /var/www/html \
 && composer create-project sylius/sylius-standard /var/www/html "~${SYLIUS_VERSION}.0" \
        --no-interaction --prefer-dist --no-progress --no-install --no-scripts \
 && cd /var/www/html \
 && composer require "sylius/sylius:~${SYLIUS_VERSION}.0" --no-update --no-interaction \
 && composer update --no-interaction --prefer-dist --no-progress --no-scripts \
 && if [ ! -d vendor/friendsofsymfony/rest-bundle ]; then \
        sed -i '/FOSRestBundle/d' config/bundles.php && rm -f config/packages/fos_rest.yaml; \
    fi \
 && mkdir -p var/db \
 && APP_DEBUG=1 composer run-script post-install-cmd --no-interaction \
 && rm -rf var/cache/* \
 && composer clear-cache
WORKDIR /var/www/html

################################################################################
# OPcache sized for Sylius (default size triggers restarts, see config/opcache.ini)
COPY config/opcache.ini /usr/local/etc/php/conf.d/zz-splash-opcache.ini

################################################################################
# SQLite compatibility (all environments)
COPY config/sqlite.yaml config/packages/zz_splash_sqlite.yaml
COPY src/Doctrine/ src/Doctrine/
RUN composer dump-autoload --no-interaction

################################################################################
# Database template: schema + fixtures (migrations are MySQL/PostgreSQL only)
#   Fixtures loaded in "dev": the "test" env hashes passwords in plaintext,
#   admin login would then fail in a browser (dev env)
RUN bin/console doctrine:schema:create --no-interaction \
 && bin/console sylius:fixtures:load --no-interaction --env=dev > /dev/null

################################################################################
# In-container Makefile (also used below to build the assets)
#   /opt/sylius is a directory: local dev mounts docker/sylius over it, so
#   edits are seen live (a single file mount pins the original inode)
COPY Makefile /opt/sylius/Makefile
RUN echo "include /opt/sylius/Makefile" > /var/www/html/Makefile

################################################################################
# Front assets (admin in a browser), Node & Yarn removed afterwards
RUN if [ "${WITH_ASSETS}" = "1" ]; then \
        make assets > /dev/null \
     && rm -rf node_modules \
     && yarn cache clean \
     && apk del nodejs yarn; \
    fi

################################################################################
# Warm up caches & permissions
RUN bin/console cache:warmup --env=test --no-optional-warmers \
 && APP_DEBUG=0 bin/console cache:warmup --env=dev --no-debug --no-optional-warmers \
 && mkdir -p public/media \
 && chmod -R 777 var public/media

################################################################################
# Runtime: RAM database
COPY entrypoint.sh /usr/local/bin/sylius-entrypoint.sh
RUN chmod +x /usr/local/bin/sylius-entrypoint.sh

ENV DATABASE_URL="sqlite:///${SYLIUS_DB}"

ENTRYPOINT ["/usr/local/bin/sylius-entrypoint.sh"]
CMD ["--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
