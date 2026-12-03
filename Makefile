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
### —— Local Makefile — Splash Sync Plugin for Sylius
### ——————————————————————————————————————————————————————————————————

SHELL := /bin/bash
COMMAND ?= make help
COLOR_CYAN := $(shell tput setaf 6)
COLOR_RESET := $(shell tput sgr0)

# Sylius All-In-One services (2.x ones need: docker compose --profile sylius2)
SYLIUS_SERVICES := sylius-1.14 sylius-2.0 sylius-2.2

# Register Sylius containers as Symfony Containers
SF_CONTAINERS += $(SYLIUS_SERVICES)

# BadPixxel SDK make targets (up, stop, cc, quality...) — PHP SDK 3.x
-include vendor/badpixxel/php-sdk/make/sdk.mk

### ——————————————————————————————————————————————————————————————————
### —— Sylius All-In-One images
### ——————————————————————————————————————————————————————————————————

.PHONY: docker
docker: 	## Build all Sylius images and push them to the GitLab registry
	@echo "$(COLOR_CYAN) >> Needs a prior: docker login registry.gitlab.com $(COLOR_RESET)"
	docker compose --profile sylius2 build $(SYLIUS_SERVICES)
	docker compose --profile sylius2 push $(SYLIUS_SERVICES)

.PHONY: docker-build
docker-build: 	## Build all Sylius images locally (in parallel)
	docker compose --profile sylius2 build $(SYLIUS_SERVICES)

### ——————————————————————————————————————————————————————————————————
### —— Run a command in all running Sylius containers
### ——————————————————————————————————————————————————————————————————

RUNNING_SYLIUS = $(filter $(SYLIUS_SERVICES),$(shell docker compose --profile sylius2 ps --services --status running))

.PHONY: all
all: 		## Execute COMMAND in all running Sylius containers, one by one
	@set -e; for service in $(RUNNING_SYLIUS); do \
		echo "$(COLOR_CYAN) >> Executing '$(COMMAND)' in container: $$service $(COLOR_RESET)"; \
		docker compose exec -T $$service sh -c "$(COMMAND)"; \
	done

.PHONY: parallel
parallel: 	## Execute COMMAND in all running Sylius containers, in parallel
	@pids=""; for service in $(RUNNING_SYLIUS); do \
		( set -o pipefail; docker compose exec -T $$service sh -c "$(COMMAND)" 2>&1 | sed "s/^/[$$service] /" ) & pids="$$pids $$!"; \
	done; rc=0; for pid in $$pids; do wait $$pid || rc=1; done; exit $$rc

.PHONY: module
module: 	## Install the Splash module (local sources) in all running Sylius containers
	$(MAKE) parallel COMMAND="make module"

.PHONY: test
test: 		## Run the Splash test suite in all running Sylius containers, in parallel
	$(MAKE) parallel COMMAND="make test"

### ——————————————————————————————————————————————————————————————————
### —— Splash manifest & OpenAPI definition — built via the toolkit
### ——————————————————————————————————————————————————————————————————

# Toolkit connection used as reference (docker/toolkit/splash.yaml)
#   Sylius 2.2 by default, needs: docker compose --profile sylius2 up -d
#   Other version: make manifest MANIFEST_WS=ThisIsSylius114Key
MANIFEST_WS ?= ThisIsSylius22Key
MANIFEST_FILES := splash.yml splash.json swagger.json
# Toolkit console only boots from its root dir, where the manifest is written
TOOLKIT := docker compose exec -T toolkit php bin/console

.PHONY: manifest
manifest: 	## Build splash.yml, splash.json & swagger.json from Sylius, via the toolkit
	$(TOOLKIT) splash:server:manifest --ws=$(MANIFEST_WS)
	$(TOOLKIT) splash:server:swagger --ws=$(MANIFEST_WS) --output=swagger.json
	@$(foreach file,$(MANIFEST_FILES), \
		docker compose cp toolkit:/app/$(file) ./$(file); \
	)
	docker compose exec -T toolkit rm -f $(MANIFEST_FILES)
