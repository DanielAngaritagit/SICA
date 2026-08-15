#!/bin/sh
# Hace que Apache escuche en el puerto que el host (Render, etc.) indique con la variable de
# entorno PORT, en vez del 80 fijo que trae por defecto la imagen php:apache.
set -e

PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/" /etc/apache2/sites-enabled/000-default.conf

exec "$@"
