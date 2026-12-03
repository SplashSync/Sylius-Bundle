#!/bin/sh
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
# Sylius All-In-One Entrypoint
#   - Copy the SQLite database template in RAM (fresh database on each start)
#   - Then hand over to the PHP SDK entrypoint (FrankenPHP / CI mode)
################################################################################

set -e

if [ ! -f "${SYLIUS_DB}" ]; then
    echo "[sylius] Sylius ${SYLIUS_VERSION}: fresh database in RAM (${SYLIUS_DB})"
    cp "${SYLIUS_DB_TEMPLATE}" "${SYLIUS_DB}"
    chmod 666 "${SYLIUS_DB}"
fi

exec docker-entrypoint.sh "$@"
