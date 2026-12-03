#!/usr/bin/env bash
set -euo pipefail

bash "$(dirname "$0")/../../hersir-additional.sh"
bin/magento setup:upgrade
