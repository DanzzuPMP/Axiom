#!/bin/bash
DIR="$(cd -P "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$DIR"

EXT_DIR="$DIR/bin/php7/lib/php/extensions/no-debug-zts-20220829"
if [ -d "$EXT_DIR" ] && [ -f "$DIR/bin/php7/bin/php.ini" ]; then
    sed -i "s|zend_extension=.*opcache.so|zend_extension=$EXT_DIR/opcache.so|g" "$DIR/bin/php7/bin/php.ini" 2>/dev/null
fi

PHP_BINARY="$DIR/bin/php7/bin/php"
if [ ! -f "$PHP_BINARY" ]; then
    PHP_BINARY="php"
fi

PHAR_FILE="PocketMine-MP.phar"
if [ ! -f "$PHAR_FILE" ] && [ -f "Axiom.phar" ]; then
    PHAR_FILE="Axiom.phar"
fi

exec "$PHP_BINARY" -c "$DIR/bin/php7/bin" "$PHAR_FILE" --no-wizard "$@"
