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

### ——————————————————————————————————————————————————————————————————
### —— In-Container Makefile — Sylius All-In-One Image
### —— Shipped as /var/www/html/Makefile (replaces the legacy scripts)
### ——————————————————————————————————————————————————————————————————

# Splash Sylius Plugin sources (mounted in local dev, cloned by GitLab CI)
SPLASH_MODULE ?= /builds/SplashSync/Sylius-Bundle
SPLASH_PACKAGE := splash/sylius-splash-plugin
CONSOLE := php bin/console
#  Yarn resolutions forced on Sylius front builds (no yarn.lock in sylius-standard)
#   - webpack 5.112+ breaks @symfony/stimulus-bridge 3.x
YARN_RESOLUTIONS ?= webpack=~5.111.0
COMPOSER := COMPOSER_MEMORY_LIMIT=-1 composer

.DEFAULT_GOAL := help

.PHONY: help
help: 		## Show this help
	@echo "Sylius $(SYLIUS_VERSION) — PHP $$(php -r 'echo PHP_VERSION;') — APP_ENV=$(APP_ENV)"
	@grep -hE '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-12s\033[0m %s\n", $$1, $$2}'

### ——————————————————————————————————————————————————————————————————
### —— Sylius
### ——————————————————————————————————————————————————————————————————

.PHONY: about
about: 		## Show Sylius, Symfony, PHP & database versions
	@composer show sylius/sylius 2>/dev/null | grep -m1 '^versions'
	@$(CONSOLE) about | grep -E 'Symfony|PHP|Environment|Debug'
	@echo "Database: $(DATABASE_URL)"

.PHONY: cc
cc: 		## Clear the Symfony cache (current APP_ENV)
	rm -rf var/cache/$(APP_ENV)
	$(CONSOLE) cache:clear

.PHONY: db
db: 		## Reset the RAM database from the image template
	cp $(SYLIUS_DB_TEMPLATE) $(SYLIUS_DB)
	chmod 666 $(SYLIUS_DB)

.PHONY: fixtures
fixtures: 	## Rebuild the database template (schema + fixtures), then reset
	rm -f $(SYLIUS_DB_TEMPLATE)
	DATABASE_URL=sqlite:///$(SYLIUS_DB_TEMPLATE) $(CONSOLE) doctrine:schema:create --no-interaction
	DATABASE_URL=sqlite:///$(SYLIUS_DB_TEMPLATE) $(CONSOLE) sylius:fixtures:load --no-interaction --env=dev > /dev/null
	$(MAKE) db

.PHONY: assets
assets: 	## Compile front assets (Node & Yarn installed on the fly)
	which yarn > /dev/null 2>&1 || apk add --no-cache nodejs yarn
	php -r '$$f = "package.json"; $$j = json_decode(file_get_contents($$f), true); foreach (explode(" ", "$(YARN_RESOLUTIONS)") as $$r) { [$$p, $$v] = explode("=", $$r, 2); $$j["resolutions"][$$p] = $$v; } file_put_contents($$f, json_encode($$j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));'
	yarn install --ignore-engines --non-interactive
	yarn build
	$(CONSOLE) assets:install public

### ——————————————————————————————————————————————————————————————————
### —— Splash Module
### ——————————————————————————————————————————————————————————————————

.PHONY: module
module: 	## Install the Splash module from SPLASH_MODULE + test config files
	$(COMPOSER) config extra.symfony.allow-contrib true
	$(COMPOSER) config repositories.splash '{ "type": "path", "url": "$(SPLASH_MODULE)", "options": { "symlink": true, "versions": { "$(SPLASH_PACKAGE)": "dev-local" }}}'
	$(COMPOSER) config minimum-stability dev
	@# Sylius Standard requires PHPUnit 10.5, Splash Validator needs PHPUnit 9
	@# (onNotSuccessfulTest(): void). api-test-case 5.3.5+ forces PHPUnit 10.
	$(COMPOSER) require --dev "phpunit/phpunit:^9.6" "lchrusciel/api-test-case:<5.3.5" "splash/validator:1.0.x-dev" --no-update --no-interaction
	$(COMPOSER) require $(SPLASH_PACKAGE):dev-local --no-update --no-interaction
	$(COMPOSER) update $(SPLASH_PACKAGE) splash/validator phpunit/phpunit lchrusciel/api-test-case -W --no-scripts --no-progress --no-interaction
	cp -Rf $(SPLASH_MODULE)/ci/config $(SPLASH_MODULE)/config .
	cp -f $(SPLASH_MODULE)/phpunit.xml.dist phpunit.xml.dist
	@# Local dev: one toolkit connection per container (compose env vars)
	sed -i \
		-e "s#ThisIsSyliusWsId#$${SPLASH_WS_ID:-ThisIsSyliusWsId}#" \
		-e "s#ThisIsSyliusWsEncryptionKey#$${SPLASH_WS_KEY:-ThisIsSyliusWsEncryptionKey}#" \
		-e "s#http://toolkit.sylius.local/ws/soap#$${SPLASH_WS_HOST:-http://toolkit.sylius.local/ws/soap}#" \
		config/packages/splash.yaml
	rm -rf var/cache/*
	@# Optional warmers skipped: on Sylius 2.3 with APP_DEBUG=0 (CI), Doctrine
	@# metadata is already loaded by the console, its warmer refuses to run
	$(CONSOLE) cache:warmup --no-optional-warmers
	@# Bundles public assets (Splash module logo shown by the toolkit)
	$(CONSOLE) assets:install public
	@composer show | grep splash

.PHONY: test
test: 		## Run the Splash test suite (fresh database first)
	$(MAKE) db
	@# Container runs APP_ENV=dev: a real env var wins over phpunit.xml <env>
	APP_ENV=test APP_DEBUG=0 php -d error_reporting="E_ALL & ~E_DEPRECATED" vendor/bin/phpunit $(ARGS)
