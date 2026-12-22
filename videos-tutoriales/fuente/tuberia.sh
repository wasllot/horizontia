#!/bin/bash
# Un video largo con voz, de punta a punta: bash tuberia.sh <id>
# Dos renders a la vez, cada uno con su mitad: en este equipo rinde más que un solo render con más hilos.
set -e; cd "$(dirname "$0")"; id="$1"
node director.cjs "$id" > /dev/null; python3 narra.py "$id"; node director.cjs "$id" | head -2
n=$(node -p "JSON.parse(require('fs').readFileSync('tiempos/$id.json')).frames"); m=$((n / 2)); rm -f "salida/$id"-[0-9].mp4
PARTE=1 HILOS=2 RANGO=0-$((m - 1)) node render.cjs final "$id" & a=$!
sleep 4; PARTE=2 HILOS=2 RANGO=$m-$((n - 1)) node render.cjs final "$id" & b=$!
wait $a; wait $b
bash acaba.sh "$id"; python3 mezcla.py "$id"
