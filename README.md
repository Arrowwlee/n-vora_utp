# Virtual UTP + NÉVORA

NÉVORA es un prototipo académico independiente para el análisis preventivo de
archivos. Conserva el backend Flask, el puente PHP, MySQL, ClamAV, YARA, el
análisis estático, el historial y los informes PDF existentes. No es un servicio
oficial de la Universidad Tecnológica de Panamá y no ejecuta archivos enviados.

## Estructura y componentes

- `C:\xampp\htdocs\virtual_utp_xampp\`: interfaz PHP, CSS y JavaScript, sesión
  administrativa y endpoints protegidos.
- `C:\nevora\nevora_backend\`: backend Flask, análisis de archivos, reglas YARA,
  ClamAV y generación de PDF.
- `C:\nevora\nevora_backend\interpretation.py`: interpretación compartida de
  resultados, clasificación por severidad y nombres comprensibles de formatos.
- `nevora\assets\nevora.js` y `style.css`: interacción de la guía, presentación
  de resultados y estilos de escritorio.
- XAMPP proporciona Apache y MariaDB/MySQL.
- ReportLab crea informes PDF; `yara-python`, ClamAV, `python-magic` y
  `python-dotenv` son dependencias del backend.
- `C:\nevora\nevora_backend\.env` contiene configuración privada. Nunca subir
  ese archivo ni copiar sus secretos a HTML, JavaScript o este README.

## Preparar el entorno local

1. Inicia Apache y MySQL desde el panel de XAMPP.
2. Verifica que la base `virtual_utp_db` exista y tenga las tablas `users`,
   `nevora_analyses` y `nevora_terms_acceptances`. Importa el idempotente
   `nevora_schema.sql` en esa base de datos para crear las tablas faltantes;
   las tablas y registros existentes se conservan.
3. Configura el mismo `NEVORA_SERVICE_TOKEN` en el `.env` privado del backend y
   en la configuración privada que lee PHP. No uses el valor de ejemplo.
4. Comprueba ClamAV y actualiza sus firmas con `freshclam`.
5. Inicia Flask en otra ventana y déjala abierta:

   ```powershell
   Set-Location 'C:\nevora\nevora_backend'
   .\.venv\Scripts\python.exe app.py
   ```

6. Abre `http://localhost/virtual_utp_xampp/login.php`.

Si un servicio se detiene, las páginas o solicitudes relacionadas pueden
devolver errores. El analizador muestra el estado del backend y explica cuándo
no puede conectar. Mantén Apache, MySQL y Flask en ejecución mientras usas la
aplicación. Flask escucha solamente en `127.0.0.1:5001`; no expongas ese puerto
directamente a Internet.

## Presentación remota temporal con ngrok

Para permitir que otra computadora acceda durante una demostración:

1. Inicia Apache y MySQL desde el panel de XAMPP.
2. Inicia Flask siguiendo los pasos anteriores y comprueba que la página local
   de inicio de sesión carga correctamente.
3. En otra ventana de PowerShell, inicia el túnel hacia el listener aislado de
   NÉVORA:

   ```powershell
   ngrok http http://127.0.0.1:8080
   ```

4. Copia la URL HTTPS que ngrok muestra y añade
   `/virtual_utp_xampp/login.php`. El dominio temporal puede cambiar cada vez
   que se inicia ngrok; comparte el enlace vigente, no uno guardado de una
   sesión anterior. En el plan gratuito, el navegador puede mostrar una
   advertencia de ngrok antes de abrir la aplicación.

Apache limita el puerto `127.0.0.1:8080` al directorio de Virtual UTP/NÉVORA;
las rutas ajenas a `/virtual_utp_xampp/`, incluida phpMyAdmin, deben quedar
bloqueadas. No crees el túnel hacia el puerto 80 ni expongas MySQL (`3306`),
Flask (`5001`) o la consola local de ngrok (`4040`). El enlace HTTPS es
accesible públicamente para quien lo obtenga; la autenticación administrativa
sigue siendo obligatoria. Comparte las credenciales por un medio privado y no
uses archivos confidenciales en la demostración.

Al terminar, cierra ngrok y Flask con `Ctrl+C` en sus respectivas ventanas y
detén Apache y MySQL desde el panel de XAMPP.

## Inicializar la cuenta administrativa de demostración

NÉVORA ya no autentica cuentas de estudiantes, profesores ni usuarios del sitio
Virtual UTP. La cuenta administrativa se crea explícitamente desde el servidor;
no hay contraseña predeterminada en el código.

Después de iniciar MySQL, abre PowerShell y ejecuta el siguiente procedimiento.
PowerShell solicita la contraseña de forma privada; se exige un mínimo de 12
caracteres. La contraseña no se escribe en este proyecto ni en un archivo:

```powershell
$secure = Read-Host 'Define la contraseña privada para nevora.admin' -AsSecureString
$plain = [System.Net.NetworkCredential]::new('', $secure).Password
$env:NEVORA_ADMIN_PASSWORD = $plain
try {
    & 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\virtual_utp_xampp\initialize_admin.php'
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo inicializar la cuenta.' }
}
finally {
    Remove-Item Env:\NEVORA_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    $plain = $null
    $secure.Dispose()
}
```

Inicia sesión con el usuario **`nevora.admin`** y la contraseña que acabas de
definir. El inicializador solo funciona en CLI, guarda un hash creado con
`password_hash()` y no imprime ni guarda la contraseña. Si se ejecuta de nuevo,
actualiza la contraseña de esa cuenta.

## Uso del analizador

1. Selecciona un archivo con una extensión permitida y tamaño máximo de 14 MiB
   (14 × 1024 × 1024 bytes).
2. Confirma los datos del archivo y selecciona **Iniciar análisis**.
3. Revisa el nivel de riesgo, el estado del análisis, los resultados de ClamAV,
   YARA y el análisis estático, y las recomendaciones.
4. Descarga el informe PDF desde el resultado o el historial.
5. En el historial puedes buscar por nombre, filtrar por riesgo o estado, abrir
   resultados guardados, eliminar registros individuales o borrar registros
   anteriores a 7, 30 o 90 días.

El límite de tamaño y las extensiones se verifican en JavaScript, PHP y Flask.
Las extensiones compatibles incluyen documentos, texto, hojas de cálculo,
presentaciones, archivos comprimidos, imágenes, audio, video, ejecutables,
paquetes APK y archivos de código habituales. La interfaz muestra el límite y
el servidor rechaza extensiones no admitidas.

Un resultado sin detecciones no garantiza que el archivo sea seguro. Si algún
motor no puede completar la comprobación, el estado del análisis será
`incomplete`; un resultado sin hallazgos confirmados se marcará como riesgo
`unknown`, no como riesgo bajo. Las muestras sospechosas nunca se ejecutan.

## Capacitación, resultados e informes

- La guía de capacitación aparece entre la presentación y el analizador.
  Resume la selección del archivo, el inicio del análisis y la lectura del
  resultado. **Ver guía completa** abre, bajo petición, los seis pasos y
  preguntas frecuentes sobre riesgo, formatos y alertas. Se cierra con su
  botón, con Escape o al continuar al analizador.
- La pantalla presenta una conclusión, el motivo de la clasificación, el
  resultado explicado de cada motor, el formato del archivo y recomendaciones
  relacionadas con los hallazgos. Las explicaciones se construyen con los
  resultados reales de ClamAV, YARA y el análisis estático; no se inventan
  detecciones. Los nombres MIME técnicos se sustituyen por descripciones
  comprensibles, como «Documento de Microsoft Word (.docx)».
- La clasificación conserva estas reglas:
  - **Bajo:** las tres comprobaciones finalizaron y no hay detecciones con
    coincidencias de YARA ni detecciones de ClamAV; el análisis estático no
    registra severidad media, alta o crítica. Se comunica como resultado
    favorable de esta revisión, no como garantía de seguridad.
  - **Medio:** YARA encontró una coincidencia o el análisis estático registró
    severidad media, siempre que no haya un hallazgo alto o crítico.
  - **Alto:** ClamAV reportó una detección o una regla/indicador registró
    severidad alta, siempre que no exista severidad crítica.
  - **Crítico:** una regla YARA o un indicador asigna explícitamente severidad
    crítica; este nivel prevalece sobre los demás.
  - **Desconocido o incompleto:** falta una comprobación necesaria y no hay
    hallazgos que asignen un nivel superior. Si sí hay hallazgos confirmados,
    se conserva el riesgo correspondiente y se informa que el análisis quedó
    incompleto.
- Los PDF nuevos (plantilla 1.2) se organizan en: identificación del análisis,
  resultado principal, explicación de las comprobaciones, motivo del riesgo,
  información del archivo, recomendaciones y alcance del análisis. Incluyen el
  logotipo existente, fecha, versión, numeración de páginas y copyright. La
  clasificación corresponde a las comprobaciones disponibles al momento de la
  revisión.
- Los informes ya descargados no se modifican. Los nuevos análisis generan
  informes con la plantilla actualizada.

## Acceso, historial e informes

- Las páginas de NÉVORA y sus endpoints de análisis, estado, historial y PDF
  requieren una sesión administrativa válida.
- Después de cada inicio de sesión, `terms.php` muestra la versión vigente de
  los términos (actualmente `1.0`). El usuario debe marcar la casilla para
  habilitar **Aceptar y continuar**. Los términos cubren el uso autorizado, los
  archivos permitidos, la privacidad, la interpretación de resultados, el uso
  responsable y el historial.
- La aceptación se valida en el servidor para las páginas y API protegidas. Si
  se rechaza, la sesión se cierra; al cerrar sesión y volver a iniciar, se pide
  aceptar nuevamente.
- `nevora_terms_acceptances` conserva el ID administrativo, la versión y la
  fecha de aceptación. No se almacenan la IP, el navegador ni el ID de sesión.
- Las API responden con error JSON y HTTP 401/403 cuando falta autorización.
- El login está limitado a las cuentas de la tabla `nevora_admins`; las cuentas
  estudiantiles y de profesor de Virtual UTP no pueden iniciar sesión en NÉVORA.
- Las contraseñas se almacenan como hashes; la sesión usa cookies HttpOnly,
  SameSite y regeneración del identificador al autenticarse.
- El historial y los informes se consultan y eliminan por nombre de usuario
  administrativo; se valida CSRF en las operaciones que modifican datos.
- El historial conserva el JSON real producido por los motores. Si no puede
  guardarse el registro, la solicitud informa el error y limpia el informe no
  asociado cuando el backend está disponible.
- El PDF explica qué se revisó y encontró, por qué se asignó el riesgo y qué
  medidas tomar; también incluye el nombre y formato comprensible del archivo,
  tamaño, fecha, SHA-256 e identificador del análisis. El logotipo se lee de
  `img/logonevora.jpeg`; puede configurarse con `NEVORA_LOGO_PATH`.

## Rutas y configuración

Rutas de Flask (las rutas de análisis e informes requieren el token interno):

```text
GET    /
GET    /health
POST   /api/v1/analyze
GET    /api/v1/reports/<analysis_id>
DELETE /api/v1/reports/<analysis_id>
```

`initialize_admin.php` solo se puede ejecutar por CLI. `nevora_schema.sql`
define la tabla del historial, y el backend mantiene sus cargas e informes
fuera de `htdocs`.

## Validación

Ejecuta comprobaciones locales desde PowerShell:

```powershell
Set-Location 'C:\xampp\htdocs\virtual_utp_xampp'
& 'C:\xampp\php\php.exe' -l auth.php
& 'C:\xampp\php\php.exe' -l login.php
& 'C:\xampp\php\php.exe' -l initialize_admin.php
& 'C:\xampp\php\php.exe' -l nevora.php
& 'C:\xampp\php\php.exe' -l nevora\api\analyze.php
& 'C:\xampp\php\php.exe' -l nevora\api\history.php

Set-Location 'C:\nevora\nevora_backend'
.\.venv\Scripts\python.exe -m unittest
```

Para validar análisis real, usa archivos benignos de prueba. No ejecutes
muestras maliciosas ni informes detecciones que no hayan sido producidas por los
motores disponibles. La evaluación cuantitativa requiere muestras benignas y
maliciosas debidamente etiquetadas y autorizadas.

## Créditos y licencias

Desarrolladores: Isaac Lee, Carlos Ávila y Jahir Ruiz.

© 2026 NÉVORA. Proyecto académico. Universidad Tecnológica de Panamá — Centro
Regional de Panamá Oeste. Prototipo académico independiente. Todos los derechos
sobre los componentes originales reservados, respetando las licencias de
terceros.
