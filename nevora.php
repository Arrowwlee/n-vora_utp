<?php
require_once __DIR__ . '/auth.php';
require_nevora_admin();
$admin = current_user();
$csrf = csrf_token();
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#681C63">
<title>NÉVORA | Análisis preventivo</title>
<link rel="icon" href="img/logonevora.jpeg">
<link rel="stylesheet" href="style.css?v=20261130">
</head>
<body class="nevora-app">
<header class="site-header">
    <a class="utp-brand" href="#home" aria-label="Virtual UTP, inicio de NÉVORA">
        <img src="img/logo.jpg" alt="">
        <span>Virtual UTP<small>Centro Regional de Panamá Oeste</small></span>
    </a>
    <nav class="main-nav" aria-label="Navegación principal">
        <a href="#home">Inicio</a>
        <a href="#analyzer">Analizar archivo</a>
        <a href="#history">Historial</a>
        <a href="#guide">Guía de uso</a>
        <a href="#about">Acerca de NÉVORA</a>
    </nav>
    <div class="account-menu">
        <span class="admin-label"><?= htmlspecialchars($admin['full_name'] ?? $admin['username'] ?? 'Administración', ENT_QUOTES, 'UTF-8') ?></span>
        <a href="logout.php" class="logout-link">Cerrar sesión</a>
    </div>
</header>

<main class="app-main">
    <section class="hero" id="home" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow">ANÁLISIS PREVENTIVO DE ARCHIVOS</p>
            <h1 id="hero-title">NÉVORA</h1>
            <p class="hero-subtitle">Inteligencia que protege tu entorno digital.</p>
            <p class="hero-statement">La seguridad comienza antes de abrir.</p>
            <a class="button button-primary hero-action" href="#guide">Conocer la guía <span aria-hidden="true">→</span></a>
        </div>
        <div class="hero-mark">
            <img src="img/logonevora.jpeg" alt="Logotipo de NÉVORA">
            <div class="service-indicator" id="serviceIndicator" role="status" aria-live="polite">
                <span class="status-dot"></span><span id="serviceStatusText">Comprobando servicio…</span>
            </div>
        </div>
    </section>

    <section class="section-block guide-section" id="guide" aria-labelledby="guide-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">ORIENTACIÓN RÁPIDA</p>
                <h2 id="guide-title">Antes de comenzar, conoce cómo utilizar NÉVORA</h2>
                <p>Sigue estos pasos para revisar tus archivos y comprender los resultados de manera sencilla.</p>
            </div>
        </div>
        <div class="guide-grid">
            <article><span>01</span><h3>Selecciona tu archivo</h3><p>Elige desde tu computadora el archivo que deseas revisar.</p></article>
            <article><span>02</span><h3>Inicia el análisis</h3><p>NÉVORA realizará las comprobaciones de seguridad disponibles.</p></article>
            <article><span>03</span><h3>Comprende el resultado</h3><p>Conoce el nivel de riesgo, revisa las recomendaciones y descarga tu informe.</p></article>
        </div>
        <div class="guide-actions">
            <button type="button" class="guide-full-link" id="openGuide">Ver guía completa</button>
            <a class="button button-primary" href="#analyzer">Continuar al analizador</a>
        </div>
    </section>

    <dialog class="guide-dialog" id="guideDialog" aria-labelledby="guideDialogTitle">
        <div class="guide-dialog-header">
            <div>
                <p class="eyebrow">CAPACITACIÓN NÉVORA</p>
                <h2 id="guideDialogTitle">Guía completa de uso</h2>
                <p>Un recorrido breve para analizar archivos y actuar según el resultado.</p>
            </div>
            <button type="button" class="guide-dialog-close" id="closeGuide" aria-label="Cerrar guía">Cerrar</button>
        </div>
        <ol class="guide-full-steps">
            <li><span>01</span><p>Inicia sesión con tu cuenta administrativa autorizada.</p></li>
            <li><span>02</span><p>Selecciona un archivo compatible de hasta 14 MB.</p></li>
            <li><span>03</span><p>Presiona <strong>Iniciar análisis</strong>. El archivo se revisa sin ejecutarse.</p></li>
            <li><span>04</span><p>Consulta el nivel de riesgo, la explicación y el resultado de cada comprobación.</p></li>
            <li><span>05</span><p>Descarga el informe PDF para conservar o compartir el resultado con el personal autorizado.</p></li>
            <li><span>06</span><p>Consulta tus análisis anteriores en el historial; allí puedes filtrar, ver, descargar o eliminar registros.</p></li>
        </ol>
        <section class="guide-faq" aria-labelledby="guideFaqTitle">
            <h3 id="guideFaqTitle">Preguntas frecuentes</h3>
            <details>
                <summary>¿Qué significan los niveles de riesgo?</summary>
                <p><strong>Bajo:</strong> las comprobaciones disponibles no registraron señales sospechosas. <strong>Medio:</strong> se observó una característica que conviene revisar. <strong>Alto o crítico:</strong> se encontraron señales que requieren detener el uso y solicitar revisión. <strong>Desconocido:</strong> no se pudo completar una o más comprobaciones.</p>
            </details>
            <details>
                <summary>¿Qué formatos puedo analizar?</summary>
                <p>Se admiten documentos, texto, hojas de cálculo, presentaciones, archivos comprimidos, imágenes, audio, video, ejecutables y código en formatos compatibles. El límite es 14 MB; el servidor valida el formato y el tamaño.</p>
            </details>
            <details>
                <summary>¿Qué debo hacer si aparece una alerta?</summary>
                <p>No abras el archivo si el resultado es alto o crítico. Revisa qué comprobación encontró la señal, conserva el informe y solicita orientación al personal responsable de seguridad.</p>
            </details>
        </section>
        <div class="guide-dialog-footer">
            <a class="button button-primary" href="#analyzer" id="guideToAnalyzer">Ir al analizador</a>
        </div>
    </dialog>

    <section class="section-block analyzer-section" id="analyzer" aria-labelledby="analyzer-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">REVISIÓN DE ARCHIVOS</p>
                <h2 id="analyzer-title">Analizar archivo</h2>
                <p>Selecciona una muestra para revisar sus firmas y características estáticas. NÉVORA no ejecuta el archivo.</p>
            </div>
            <span class="limit-pill">Máximo 14 MB</span>
        </div>
        <div class="analyzer-card">
            <form id="analyzerForm" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <label class="upload-area" for="sample">
                    <span class="upload-icon" aria-hidden="true">↑</span>
                    <strong>Selecciona un archivo de tu computadora</strong>
                    <span>Documentos, imágenes, archivos comprimidos, audio, video y ejecutables compatibles</span>
                    <span class="button button-secondary">Elegir archivo</span>
                </label>
                <input class="file-input" id="sample" name="sample" type="file" required
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.rtf,.txt,.csv,.json,.xml,.html,.htm,.js,.py,.php,.zip,.rar,.7z,.tar,.gz,.bz2,.xz,.iso,.jpg,.jpeg,.png,.gif,.bmp,.webp,.tif,.tiff,.svg,.ico,.mp3,.wav,.ogg,.flac,.mp4,.mpeg,.mov,.avi,.webm,.exe,.dll,.apk">
                <dl class="file-metadata" id="fileMetadata" hidden>
                    <div><dt>Archivo</dt><dd id="fileName">—</dd></div>
                    <div><dt>Tamaño</dt><dd id="fileSize">—</dd></div>
                    <div><dt>Tipo de archivo</dt><dd id="fileType">—</dd></div>
                </dl>
                <p class="format-note">El servidor valida el límite y la extensión permitida. Un archivo rechazado no se envía al motor.</p>
                <button class="button button-primary analyze-button" id="analyzeButton" type="submit">Iniciar análisis</button>
            </form>
            <p id="analysisStatus" class="analysis-status" role="status" aria-live="polite"></p>
            <div id="analysisResult" class="analysis-result" hidden></div>
        </div>
    </section>

    <section class="section-block history-section" id="history" aria-labelledby="history-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">ACTIVIDAD DE ESTA CUENTA</p>
                <h2 id="history-title">Historial</h2>
                <p>Solo se muestran los análisis asociados a tu cuenta administrativa.</p>
            </div>
            <button type="button" class="button button-secondary" id="historyRefresh">Actualizar historial</button>
        </div>
        <div class="history-toolbar">
            <label class="search-control">Buscar archivo
                <input id="historySearch" type="search" placeholder="Nombre del archivo">
            </label>
            <label class="filter-control">Riesgo
                <select id="riskFilter">
                    <option value="">Todos</option>
                    <option value="low">Bajo</option>
                    <option value="medium">Medio</option>
                    <option value="high">Alto</option>
                    <option value="critical">Crítico</option>
                    <option value="unknown">Desconocido</option>
                </select>
            </label>
            <label class="filter-control">Estado
                <select id="statusFilter">
                    <option value="">Todos</option>
                    <option value="complete">Completo</option>
                    <option value="incomplete">Incompleto</option>
                </select>
            </label>
            <div class="history-retention">
                <label for="historyPeriod">Eliminar anteriores a</label>
                <select id="historyPeriod">
                    <option value="">Período…</option>
                    <option value="7">7 días</option>
                    <option value="30">30 días</option>
                    <option value="90">90 días</option>
                </select>
                <button type="button" class="button button-danger-quiet" id="historyDeletePeriod">Eliminar</button>
            </div>
        </div>
        <p id="historyStatus" class="history-status" role="status" aria-live="polite"></p>
        <input type="hidden" id="historyCsrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <div id="historyTable" class="history-table" aria-live="polite"></div>
    </section>

    <section class="section-block about-section" id="about" aria-labelledby="about-title">
        <div class="about-brand">
            <img src="img/logonevora.jpeg" alt="Logotipo de NÉVORA">
            <div><p class="eyebrow">ACERCA DEL PROYECTO</p><h2 id="about-title">NÉVORA</h2><p>Inteligencia que protege tu entorno digital.</p></div>
        </div>
        <div class="about-copy">
            <p>NÉVORA es un prototipo académico independiente orientado a la revisión preventiva de archivos. Su nombre representa una defensa anticipada del entorno digital; no es un servicio oficial de la Universidad Tecnológica de Panamá ni sustituye una auditoría de seguridad.</p>
            <p class="developers"><strong>Desarrolladores</strong><span>Isaac Lee</span><span>Carlos Ávila</span><span>Jahir Ruiz</span></p>
        </div>
    </section>
</main>
<footer class="site-footer">
    <p>© 2026 NÉVORA. Proyecto académico.</p>
    <p>Universidad Tecnológica de Panamá — Centro Regional de Panamá Oeste.</p>
    <p>Todos los derechos sobre los componentes originales reservados, respetando las licencias de terceros.</p>
</footer>
<div class="desktop-only-notice" role="status">NÉVORA está optimizada para computadoras de escritorio y laptops.</div>
<script src="nevora/assets/nevora.js?v=20261130" defer></script>
</body>
</html>
