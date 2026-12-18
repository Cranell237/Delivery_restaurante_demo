#!/bin/sh
# Solo corre la primera vez, al crear el volumen pgdata.
# La app entra con un usuario normal (ni superusuario ni BYPASSRLS), dueño de su base.
# El rol delivery_tenant es el que usan las peticiones de un restaurante (Row Level Security).
set -eu

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
    -v app_user="$APP_DB_USER" -v app_password="$APP_DB_PASSWORD" -v db="$POSTGRES_DB" <<'SQL'
CREATE ROLE :"app_user" LOGIN PASSWORD :'app_password' NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;
CREATE ROLE delivery_tenant NOLOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;
GRANT delivery_tenant TO :"app_user" WITH ADMIN OPTION;
ALTER DATABASE :"db" OWNER TO :"app_user";
ALTER SCHEMA public OWNER TO :"app_user";
REVOKE ALL ON DATABASE :"db" FROM PUBLIC;
SQL
