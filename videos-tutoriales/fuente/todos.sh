#!/bin/bash
# Renderiza y termina los videos que se pidan (o todos). Uso: bash todos.sh [id…]
cd "$(dirname "$0")"; ids=("$@"); [ ${#ids[@]} = 0 ] && for g in guiones/*.cjs; do ids+=("$(basename "$g" .cjs)"); done
for i in "${ids[@]}"; do node director.cjs "$i" | head -1; HILOS=${HILOS:-3} node render.cjs final "$i" && bash acaba.sh "$i"; done; node tabla.cjs; echo TODO LISTO
