VIRTUAL UTP + NÉVORA
====================

NÉVORA es un prototipo académico independiente. El analizador y todas sus API
están reservados al personal administrativo autorizado. No existen credenciales
predeterminadas ni se incluyen contraseñas en el código.

INICIO
1. Inicia Apache y MySQL desde XAMPP.
2. Inicia Flask desde C:\nevora\nevora_backend:
   .\.venv\Scripts\python.exe app.py
3. Abre http://localhost/virtual_utp_xampp/login.php
4. Mantén Apache, MySQL y Flask activos mientras utilices el sistema.

PRESENTACIÓN REMOTA TEMPORAL
1. Con Apache, MySQL y Flask activos, abre otra ventana de PowerShell.
2. Ejecuta: ngrok http http://127.0.0.1:8080
3. Usa la URL HTTPS que ngrok muestra, seguida de
   /virtual_utp_xampp/login.php. La URL puede cambiar en cada ejecución.
El túnel apunta al listener aislado de NÉVORA; no expongas los puertos 80,
3306, 5001 ni 4040. El enlace es público para quien lo obtenga: comparte las
credenciales administrativas por un medio privado. Al terminar, cierra ngrok
y Flask con Ctrl+C y detén Apache y MySQL desde XAMPP.

TÉRMINOS Y CONDICIONES
Después de cada inicio de sesión administrativo, se debe aceptar en
terms.php la versión vigente de los términos para usar las páginas y API
protegidas. La aceptación se registra en la base de datos con el usuario, la
versión y la fecha; no se guardan IP, navegador ni ID de sesión. Rechazar cierra
la sesión; al iniciar sesión de nuevo, se solicita otra vez la aceptación.

CUENTA ADMINISTRATIVA DE DEMOSTRACIÓN
El usuario inicial es nevora.admin. Define su contraseña privada siguiendo el
procedimiento PowerShell descrito en README.md. La cuenta se crea mediante
initialize_admin.php, que solo acepta ejecución CLI y almacena un hash seguro.

CARACTERÍSTICAS
- Interfaz optimizada para navegadores de escritorio y laptops.
- Análisis preventivo mediante ClamAV, YARA y análisis estático.
- Tamaño máximo de archivo: 14 MiB.
- Historial por cuenta administrativa, filtros, consulta, descarga PDF y borrado.
- Los análisis incompletos no se presentan como resultados seguros.
- No se ejecutan los archivos recibidos.

ARCHIVOS PRINCIPALES
- nevora.php: aplicación y secciones de análisis, historial, guía y acerca de.
- login.php, logout.php, auth.php: acceso administrativo y sesiones protegidas.
- initialize_admin.php: inicialización segura de la cuenta desde consola.
- nevora/api/: proxy PHP de análisis, estado, historial e informes.
- nevora/assets/nevora.js y style.css: interacción y presentación de escritorio.
- nevora_schema.sql: esquema de historial.
- C:\nevora\nevora_backend\: servicio Flask y motores de análisis.

No publicar los archivos .env, tokens, contraseñas ni muestras confidenciales.
