-- Se ejecuta solo la primera vez que se crea el volumen pgdata.
-- Base de datos separada para los tests (RNF-QA-04).
CREATE DATABASE delivery_test OWNER delivery;
