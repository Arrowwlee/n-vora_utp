# CAPÍTULOS 3–6. Metodología, desarrollo, pruebas y seguridad

## CAPÍTULO 3. Metodología

### 3.1 Metodología de desarrollo

El proyecto se desarrolló mediante una metodología **ágil incremental**, utilizando
prototipado para validar progresivamente la interfaz y la integración de NÉVORA con
Virtual UTP. La solución no se construyó como un único bloque, sino en incrementos
funcionales:

1. Se integró el analizador preventivo con el puente PHP–Flask y los motores
   ClamAV, YARA y de análisis estático.
2. Se diseñó una interfaz de escritorio para NÉVORA con navegación horizontal,
   guía de uso, historial e información del proyecto.
3. Se restringió el acceso a cuentas administrativas inicializadas de forma
   privada, con contraseña almacenada mediante hash.
4. Se conservaron la carga de archivos, los límites, la persistencia del
   historial y la descarga de informes.
5. Se mejoraron los mensajes de error, los resultados incompletos y la
   interpretación PDF sin crear detecciones ficticias.
6. Se aplicaron controles de sesión, CSRF, validación en cliente y servidor, y
   configuración de secretos fuera del directorio público.

Este enfoque permitió validar cada incremento sin reemplazar el sistema original.
El prototipo se transformó gradualmente en una funcionalidad integrada, manteniendo
la compatibilidad con Apache, PHP y MySQL de XAMPP.

### 3.2 Herramientas utilizadas

| Categoría | Tecnología o herramienta | Uso |
|---|---|---|
| Lenguaje de servidor | PHP | Sesiones, autenticación, permisos, APIs proxy y conexión a MySQL |
| Interfaz | HTML5 | Estructura de las páginas y formularios |
| Estilos | CSS3 | Diseño de escritorio, navegación, tarjetas y estados |
| Cliente | JavaScript | Eventos de interfaz, `fetch`, carga de archivos y renderizado de resultados |
| Backend de análisis | Python con Flask | Servicio NÉVORA separado del sitio público |
| Base de datos | MySQL | Cuentas administrativas NÉVORA e historial de análisis |
| Acceso a datos | PDO | Consultas preparadas y conexión desde PHP |
| Análisis de archivos | ClamAV, YARA y análisis estático | Detección preventiva y cálculo de indicadores |
| Reportes | ReportLab, en el backend NÉVORA | Generación de informes PDF |
| Servidor local | Apache y MySQL mediante XAMPP | Ejecución de Virtual UTP |
| IDE | Visual Studio Code | Edición, revisión y organización del código |
| Control de configuración | Archivos `.env` y `env.example` | Separación de secretos y parámetros del entorno |

Los archivos principales del proyecto público son [index.php](C:/xampp/htdocs/virtual_utp_xampp/index.php),
[auth.php](C:/xampp/htdocs/virtual_utp_xampp/auth.php),
[config.php](C:/xampp/htdocs/virtual_utp_xampp/config.php),
[nevora/assets/nevora.js](C:/xampp/htdocs/virtual_utp_xampp/nevora/assets/nevora.js)
y [style.css](C:/xampp/htdocs/virtual_utp_xampp/style.css). El backend Flask se
mantiene fuera de `htdocs`, en `C:\nevora\nevora_backend\`, de acuerdo con la
documentación de integración.

### 3.3 Diseño del sistema

#### Arquitectura general

La solución utiliza una arquitectura de tres componentes:

```mermaid
flowchart LR
    U[Usuario] --> B[Navegador]
    B --> A[Apache / PHP Virtual UTP]
    A --> DB[(MySQL)]
    A -->|HTTP local + Bearer token| F[Backend Flask NÉVORA]
    F --> C[ClamAV]
    F --> Y[YARA]
    F --> S[Análisis estático]
    F --> R[Reporte PDF]
```

El navegador nunca se comunica directamente con Flask ni recibe el token interno.
PHP funciona como una capa de control: valida la sesión, el rol, el token CSRF,
el archivo y los límites antes de comunicarse con el backend.

#### Organización tipo MVC

Aunque el proyecto no utiliza un framework MVC formal, mantiene una separación
funcional equivalente:

- **Vista:** HTML generado por [index.php](C:/xampp/htdocs/virtual_utp_xampp/index.php),
  [login.php](C:/xampp/htdocs/virtual_utp_xampp/login.php) y [style.css](C:/xampp/htdocs/virtual_utp_xampp/style.css).
- **Controlador:** [nevora/api/analyze.php](C:/xampp/htdocs/virtual_utp_xampp/nevora/api/analyze.php),
  [nevora/api/history.php](C:/xampp/htdocs/virtual_utp_xampp/nevora/api/history.php),
  [nevora/api/report.php](C:/xampp/htdocs/virtual_utp_xampp/nevora/api/report.php)
  y [auth.php](C:/xampp/htdocs/virtual_utp_xampp/auth.php).
- **Modelo y persistencia:** PDO en [config.php](C:/xampp/htdocs/virtual_utp_xampp/config.php)
  y el esquema [nevora_schema.sql](C:/xampp/htdocs/virtual_utp_xampp/nevora_schema.sql).

#### Flujo principal

```mermaid
sequenceDiagram
    actor Usuario
    participant JS as nevora.js
    participant PHP as analyze.php
    participant Flask as NÉVORA Flask
    participant DB as MySQL

    Usuario->>JS: Selecciona archivo
    JS->>PHP: POST multipart + CSRF
    PHP->>PHP: Sesión, rol, MIME, tamaño y carga válida
    PHP->>Flask: POST /api/v1/analyze + Bearer token
    Flask-->>PHP: Resultado, riesgo y motores
    PHP->>DB: Guarda historial
    PHP-->>JS: JSON del análisis
    JS-->>Usuario: Renderiza resultado
```

#### Modelo entidad-relación

La tabla `nevora_admins` almacena usuarios administrativos y hashes de
contraseñas. La tabla `nevora_analyses` conserva resultados y los asocia al
nombre de usuario administrativo:

```mermaid
erDiagram
    NEVORA_ADMINS ||--o{ NEVORA_ANALYSES : asocia_por_usuario
    NEVORA_ADMINS {
        int id PK
        string username
        string password_hash
        boolean active
    }
    NEVORA_ANALYSES {
        bigint id PK
        int user_id nullable
        string username
        string original_filename
        string sha256
        string risk_level
        string report_id
        string clamav_status
        string yara_status
        string static_status
        json result_json
        timestamp created_at
    }
```

## CAPÍTULO 4. Desarrollo e implementación

### 4.1 Módulos desarrollados

#### Autenticación y control de acceso

El módulo de acceso verifica exclusivamente registros activos de
`nevora_admins`. Las cuentas estudiantiles y docentes del portal no pueden
autenticarse en NÉVORA. La sesión se regenera al iniciar, y las rutas del
analizador, historial, estado e informes vuelven a comprobar la autorización en
el servidor.

Fragmento representativo de [auth.php](C:/xampp/htdocs/virtual_utp_xampp/auth.php):

```php
function is_nevora_admin(?array $user = null): bool
{
    $user = $user ?? current_user();
    return ($user['auth_source'] ?? '') === 'nevora_admins'
        && ($user['role'] ?? '') === 'admin'
        && (int) ($user['id'] ?? 0) > 0;
}
```

#### Interfaz de NÉVORA

La página [nevora.php](C:/xampp/htdocs/virtual_utp_xampp/nevora.php) contiene una
interfaz de escritorio con Inicio, Analizar archivo, Historial, Guía de uso y
Acerca de NÉVORA. Conserva la marca Virtual UTP y utiliza el logotipo original
del proyecto. El límite visual de 1100 píxeles muestra una indicación de uso en
computadora, sin implementar una experiencia móvil.

#### Cliente JavaScript

En [nevora.js](C:/xampp/htdocs/virtual_utp_xampp/nevora/assets/nevora.js), el
formulario se envía mediante `FormData` y `fetch`, evitando recargar la página:

```javascript
const response = await fetch('nevora/api/analyze.php', {
    method: 'POST',
    body: new FormData(form),
    credentials: 'same-origin',
});
const data = await readJson(response);
```

El cliente muestra nombre, tipo, tamaño, fecha, SHA-256, motores, nivel de
riesgo, interpretación y recomendaciones. Usa `textContent` para valores
recibidos y comunica explícitamente fallas de conexión y respuestas inválidas.

#### API proxy y validación de archivos

El endpoint [analyze.php](C:/xampp/htdocs/virtual_utp_xampp/nevora/api/analyze.php)
realiza las siguientes validaciones:

1. Requiere sesión y rol autorizado.
2. Acepta únicamente solicitudes `POST`.
3. Verifica el token CSRF.
4. Comprueba que el servicio y cURL estén configurados.
5. Verifica que el archivo provenga de una carga HTTP válida.
6. Aplica tamaño mínimo y máximo.
7. Valida la extensión contra la lista admitida.
8. Comprueba el MIME y el límite de tamaño.
9. Envía el archivo temporal al backend Flask mediante `CURLFile`.
10. Valida la respuesta JSON y registra el resultado en MySQL.

Fragmento representativo:

```php
if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    nevora_error('Token CSRF inválido.', 403);
}

if (!is_uploaded_file($upload['tmp_name'])) {
    nevora_error('El archivo recibido no es una carga válida.', 400);
}
```

#### Historial y reportes

El endpoint [history.php](C:/xampp/htdocs/virtual_utp_xampp/nevora/api/history.php)
permite consultar hasta 100 registros asociados al nombre de usuario
administrativo autenticado, eliminar un registro específico o eliminar registros
anteriores a 7, 30 o 90 días. El servidor filtra cada consulta y eliminación por
nombre de usuario y valida CSRF en las operaciones de borrado.

El endpoint [report.php](C:/xampp/htdocs/virtual_utp_xampp/nevora/api/report.php)
actúa como puente para recuperar los reportes PDF del servicio NÉVORA. La tabla y
sus índices están definidos en [nevora_schema.sql](C:/xampp/htdocs/virtual_utp_xampp/nevora_schema.sql).

#### Configuración y base de datos

[config.php](C:/xampp/htdocs/virtual_utp_xampp/config.php) obtiene parámetros desde
variables de entorno o desde un archivo privado, crea una conexión PDO con
sentencias preparadas y configura errores como excepciones. El token de NÉVORA no
se incluye en JavaScript, HTML ni en una carpeta pública.

## CAPÍTULO 5. Pruebas y análisis de resultados

### 5.1 Estrategia de pruebas

La validación debe realizarse en el entorno local con Apache, MySQL, PHP, el
backend Flask y los motores de análisis disponibles. Se proponen pruebas de
interfaz, integración, autorización, persistencia y manejo de errores.

### 5.2 Casos de prueba

| ID | Caso | Resultado esperado | Estado |
|---|---|---|---|
| CP-01 | Abrir una página protegida sin sesión | Redirección a `login.php` | Implementado |
| CP-02 | Iniciar sesión con usuario autorizado | Acceso al panel de NÉVORA | Implementado |
| CP-03 | Iniciar sesión con una cuenta de estudiante o docente | Acceso rechazado; las rutas administrativas requieren cuenta NÉVORA | Implementado |
| CP-04 | Enviar archivo sin CSRF | Respuesta HTTP 403 | Implementado |
| CP-05 | Enviar archivo vacío o superior al límite | Respuesta HTTP 400/413 | Implementado |
| CP-06 | Enviar extensión no permitida | Respuesta HTTP 415 en PHP y Flask | Implementado |
| CP-07 | Backend Flask no disponible | Error controlado de comunicación, sin éxito falso | Implementado |
| CP-08 | Analizar archivo válido | Se muestran riesgo, motores, SHA-256 y recomendaciones | Requiere ejecución local |
| CP-09 | Consultar historial | Solo aparecen registros del administrador autenticado | Implementado |
| CP-10 | Eliminar registro ajeno | Registro no encontrado o no autorizado | Implementado |
| CP-11 | Descargar reporte | Se recupera el PDF asociado mediante el proxy | Requiere ejecución local |
| CP-12 | Abrir en teléfono o tableta | Se informa que el uso está optimizado para computadora | Fuera de alcance |

“Implementado” indica que existe la validación correspondiente en el código;
“Requiere ejecución local” indica que depende de que Flask, ClamAV, YARA y la base
de datos estén activos. No se debe presentar como prueba ejecutada hasta conservar
evidencia de la ejecución, respuesta HTTP y resultado observado.

### 5.3 Pruebas piloto

La prueba piloto recomendada consiste en:

1. Iniciar Apache y MySQL desde XAMPP.
2. Iniciar Flask en `127.0.0.1:5001`.
3. Inicializar la cuenta `nevora.admin` con una contraseña ingresada de forma privada y acceder a `login.php`.
4. Cargar un archivo de prueba no confidencial.
5. Verificar el resultado de ClamAV, YARA y análisis estático.
6. Confirmar que el análisis aparece en el historial.
7. Descargar el reporte y eliminar el registro.
8. Repetir sin sesión administrativa y con una extensión no permitida.

Los archivos de prueba deben ser controlados y no contener información personal
real. Para confirmar rendimiento se deben registrar tamaño del archivo, tiempo de
respuesta, código HTTP y consumo observado; el código actual no define métricas
de rendimiento ni un sistema de carga concurrente.

### 5.4 Errores encontrados y tratamiento

- **Servicio NÉVORA sin configuración:** se responde con HTTP 503.
- **cURL no disponible:** se informa que la extensión requerida no está instalada.
- **Archivo inválido o no permitido:** se rechaza antes de contactar a Flask.
- **Respuesta inválida del backend:** se responde con error de pasarela HTTP 502.
- **CSRF inválido:** se rechaza la operación con HTTP 403.
- **Registro inexistente o perteneciente a otra cuenta:** se responde con HTTP 404.
- **Fallo al guardar historial:** se registra en el log, se devuelve un error
  explícito y se intenta limpiar el PDF no asociado.

### 5.5 Análisis de resultados

La integración contempla el flujo funcional principal: un administrador puede
seleccionar un archivo, enviarlo al backend privado, recibir el análisis y
consultar el historial. La separación entre navegador, PHP y Flask mejora el
control de credenciales y evita exponer el token interno.

También se mejoró la trazabilidad al almacenar el nombre, SHA-256, nivel de riesgo,
estado de los motores, identificador del reporte y fecha. La interfaz comunica
estados de carga, éxito y error, por lo que el usuario no depende únicamente de
una pantalla en blanco o de una recarga.

Las limitaciones actuales son:

- La ejecución real depende de Apache, MySQL, Flask, cURL, ClamAV y YARA.
- La validación no representa una medición formal de carga concurrente.
- El análisis preventivo no constituye una garantía absoluta de que un archivo sea
  seguro.
- El backend Flask está fuera de este directorio y debe documentarse y validarse
  como componente separado.
- La disponibilidad depende del servicio local y de sus motores de análisis.

## CAPÍTULO 6. Aspectos éticos y de seguridad

### 6.1 Protección de datos y privacidad

El sistema debe analizar únicamente archivos autorizados y necesarios para el
objetivo académico o institucional. Los archivos de prueba deben ser sintéticos o
no confidenciales. No se deben incluir contraseñas, tokens, documentos personales
ni archivos privados en el repositorio.

El historial almacena metadatos y el JSON del resultado, por lo que debe limitarse
el acceso a cuentas administrativas y establecerse una política de retención. La
eliminación por período ayuda a reducir la permanencia innecesaria de registros.

### 6.2 Autenticación, contraseñas y sesiones

Las páginas protegidas requieren una sesión de `nevora_admins`. La cuenta
inicial se crea desde CLI mediante `initialize_admin.php` y una contraseña
ingresada de forma privada; no se incluyen contraseñas predeterminadas. Se usa
`password_hash()` y la sesión se regenera al autenticar. Las cookies están
configuradas como HttpOnly y SameSite; en producción debe utilizarse HTTPS.

### 6.3 Autorización y permisos

El permiso para analizar archivos se comprueba en el servidor, no únicamente en
JavaScript. Las consultas y eliminaciones del historial filtran por el nombre de
usuario administrativo autenticado.

### 6.4 Validación de archivos y comunicación

El servidor valida método HTTP, sesión administrativa, CSRF, carga, tamaño y
extensión admitida. Flask vuelve a verificar la extensión y el límite. Los
archivos se transmiten desde temporales y no se guardan en una carpeta pública ni
se ejecutan. Flask escucha en `127.0.0.1:5001` y las solicitudes internas usan
`Authorization: Bearer`.

En producción se recomienda:

- Usar HTTPS entre componentes si dejan de ejecutarse en el mismo equipo.
- Rotar el token interno y mantenerlo fuera del código fuente.
- Limitar permisos del usuario de base de datos.
- Mantener actualizados PHP, Flask, ClamAV, YARA y sus dependencias.
- Aplicar límites de tamaño, tiempo de espera, espacio temporal y concurrencia.
- Registrar errores sin incluir tokens, contraseñas ni contenido sensible.
- Mantener copias de seguridad protegidas y probar su restauración.

### 6.5 Uso ético y riesgos

NÉVORA debe utilizarse como herramienta preventiva y de apoyo, no como sustituto
de una auditoría profesional ni como mecanismo para espiar archivos de terceros.
Los resultados pueden contener falsos positivos o falsos negativos y deben ser
interpretados por personal autorizado.

Los principales riesgos son la carga de archivos maliciosos, la filtración de
información, la exposición del servicio Flask, el acceso indebido al historial y
la dependencia de motores externos. Las medidas implementadas reducen esos riesgos,
pero no los eliminan; por eso se requiere monitoreo, actualización de firmas,
revisión de permisos y validación periódica del entorno.
