#!/usr/bin/env sh
# Atalho para ./vendor/bin/sail (ver README.md, seção "Dia a dia").
# Uso: ./sail up -d  |  ./sail artisan ...  |  ./sail test
sh "$(dirname "$0")/vendor/bin/sail" "$@"