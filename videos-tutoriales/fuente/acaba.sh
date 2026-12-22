#!/bin/bash
# Pasada final: corrige el color y deja el MP4 listo para la web. Uso: bash acaba.sh <id> [id…]
# El motor trata el JPEG (matriz BT.601) como si fuera BT.709 y el cian de la marca saldría azulado; aquí se convierte de verdad.
# deband + aq-mode 3: los degradados de la marca salen lisos, sin escalones.
# Usa el ffmpeg de Shotcut (Windows): el que trae el motor no incluye zscale.
FF="/mnt/c/Program Files/Shotcut/ffmpeg.exe"; A="$(cd "$(dirname "$0")" && pwd)"; D="$A/.."
for i in "$@"; do
  e="$(wslpath -w "$A/salida/$i.mp4")"; s="$(wslpath -w "$D")\\$i.mp4"
  # renderizado por partes (tuberia.sh): se unen aquí, antes de tocar el color
  if [ -f "$A/salida/$i-1.mp4" ]; then for n in "$A/salida/$i"-[0-9].mp4; do echo "file '$(basename "$n")'"; done > "$A/salida/$i.txt"; e="$(wslpath -w "$A/salida/$i.txt")"; ent=(-f concat -safe 0); else ent=(); fi
  (cd /mnt/c && "$FF" -v error -y "${ent[@]}" -i "$e" -vf "zscale=matrixin=470bg:matrix=709:rangein=limited:range=limited,format=yuv420p10le,deband=1thr=0.015:2thr=0.015:3thr=0.015:range=28:blur=1,zscale=dither=error_diffusion,format=yuv420p" -c:v libx264 -preset medium -crf 17 -x264-params aq-mode=3:aq-strength=1.1 -pix_fmt yuv420p -color_primaries bt709 -color_trc bt709 -colorspace bt709 -color_range tv -movflags +faststart -threads 3 -an "$s" </dev/null) && echo "$i acabado: $(du -h "$D/$i.mp4" | cut -f1)"
done
