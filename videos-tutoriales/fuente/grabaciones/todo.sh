#!/bin/bash
# Vuelve a grabar todas las pantallas desde cero (web local encendida). Uso: bash grabaciones/todo.sh
cd "$(dirname "$0")/.."; tk() { docker exec -u sail horizontia-laravel.test-1 php artisan tinker --execute="$(tail -n +1 "$1")" | tail -3; }
python3 ../material/version2.py; tk grabaciones/0-limpiar.php; tk grabaciones/admin-demo.php
node grabaciones/1-crear.cjs && SOLO=contenido node grabaciones/2-contenido.cjs && SOLO=errores node grabaciones/2-contenido.cjs && node grabaciones/3-publicar.cjs \
  && tk grabaciones/inscribir.php | sed -n 's/^listo [0-9]* //p' > .slug && node grabaciones/6-admin.cjs && node grabaciones/5-editar.cjs && node grabaciones/7-publica.cjs && node grabaciones/4-aula.cjs && node grabaciones/8-certificado.cjs
tk grabaciones/admin-demo-quitar.php; echo FIN
