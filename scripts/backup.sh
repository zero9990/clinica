#!/bin/bash
# Backup diario del proyecto miclinica y copia a Amazon S3.
# Se ejecuta con una tarea Cron de aaPanel todos los días a las 02:30.
# La base de datos la respalda otra tarea de aaPanel a las 02:00.
# Requiere la AWS CLI y un rol IAM en la instancia con acceso solo al bucket.

DEST=/www/backup/proyecto
BUCKET=s3://mi-clinica-bakup-2026-02-12-26   # bucket privado en us-east-1

mkdir -p "$DEST"
FECHA=$(date +%F_%H%M)

# Copia comprimida de todo el proyecto (código, configuración, .env y logs)
tar -czf "$DEST/miclinica_$FECHA.tar.gz" -C /www/wwwroot mi-clinica.duckdns.org

# Conserva solo los últimos 7 días
find "$DEST" -name "miclinica_*.tar.gz" -mtime +7 -delete
echo "Backup creado: $DEST/miclinica_$FECHA.tar.gz"

# Copia fuera de la instancia
/snap/bin/aws s3 sync /www/backup/proyecto "$BUCKET/proyecto/" --only-show-errors
/snap/bin/aws s3 sync /www/backup/database "$BUCKET/database/" --only-show-errors
echo "Copias enviadas a S3"
