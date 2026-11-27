#!/bin/bash

# Datos de acceso
USER="Miguelh"
PASSWORD="Mh182512*"
DATABASE="sie3"

# Directorio de respaldo local
BACKUP_DIR="/var/www/html/php/SistemaPlaneacion2/respaldo/"

# Fecha y hora
DATE=$(date +"%Y-%m-%d")
TIME=$(date +"%H-%M-%S")

# Nombre del archivo
FILE="$BACKUP_DIR/${DATABASE}_$DATE.sql"

# Mostrar mensaje de inicio
echo "🔄 Realizando copia de seguridad de '$DATABASE' el $DATE a las $TIME..."

# Crear carpeta si no existe
mkdir -p "$BACKUP_DIR"

# Realizar respaldo
mysqldump -u "$USER" -p"$PASSWORD" "$DATABASE" > "$FILE"

# Verificar si el respaldo fue exitoso
if [ $? -eq 0 ]; then
    # Comprimir respaldo
    gzip "$FILE"

    echo "✅ Respaldo completado correctamente."
else
    echo "❌ Error al realizar el respaldo."
    exit 1
fi

# Eliminar respaldos de más de 30 días
find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +30 -delete

echo "🗑️ Respaldos antiguos eliminados."