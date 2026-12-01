# Integración de NÉVORA con Virtual UTP

El panel lateral de NÉVORA está integrado en `index.php` sin sustituir el contenido, autenticación ni navegación de Virtual UTP.

## Backend requerido

El servicio Flask original debe ejecutarse fuera de `htdocs`, por ejemplo en `C:\nevora\`, y escuchar únicamente en `127.0.0.1:5001`.

Debe exponer:

- `POST /api/v1/analyze`, con un campo multipart llamado `file`.
- `GET /health`, protegido con `Authorization: Bearer`.

La respuesta de análisis debe contener resultados reales de ClamAV, YARA, análisis estático, nivel de riesgo, hallazgos y recomendaciones. Si un motor no está disponible, Flask debe indicarlo explícitamente.

## Configuración

Configura las variables de `env.example` en Apache/PHP. Nunca coloques el token interno en JavaScript ni dentro de una carpeta pública.

Importa `nevora_schema.sql` después del esquema original si se necesita historial.

## Seguridad

PHP verifica sesión, rol administrativo, CSRF, tamaño y carga válida antes de reenviar el archivo a Flask. Los archivos no se guardan en un directorio público ni se ejecutan. Flask debe mantener sus temporales, motores y secretos fuera de `htdocs`.
