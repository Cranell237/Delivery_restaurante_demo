# PostgreSQL con el script que crea el usuario de la app (sin bind mounts).
FROM postgres:16-alpine
COPY --chmod=0555 10-app-user.sh /docker-entrypoint-initdb.d/10-app-user.sh
