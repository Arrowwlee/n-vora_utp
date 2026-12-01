document.addEventListener('DOMContentLoaded', function () {
    const maxBytes = 14 * 1024 * 1024;
    const allowedExtensions = new Set([
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
        'rtf', 'txt', 'csv', 'json', 'xml', 'html', 'htm', 'js', 'py', 'php',
        'zip', 'rar', '7z', 'tar', 'gz', 'bz2', 'xz', 'iso', 'jpg', 'jpeg',
        'png', 'gif', 'bmp', 'webp', 'tif', 'tiff', 'svg', 'ico', 'mp3', 'wav',
        'ogg', 'flac', 'mp4', 'mpeg', 'mov', 'avi', 'webm', 'exe', 'dll', 'apk',
    ]);
    const form = document.getElementById('analyzerForm');
    const input = document.getElementById('sample');
    const metadata = document.getElementById('fileMetadata');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const fileType = document.getElementById('fileType');
    const status = document.getElementById('analysisStatus');
    const result = document.getElementById('analysisResult');
    const analyzeButton = document.getElementById('analyzeButton');
    const historyTable = document.getElementById('historyTable');
    const historyStatus = document.getElementById('historyStatus');
    const historyRefresh = document.getElementById('historyRefresh');
    const historyPeriod = document.getElementById('historyPeriod');
    const historyDeletePeriod = document.getElementById('historyDeletePeriod');
    const historyCsrf = document.getElementById('historyCsrf');
    const historySearch = document.getElementById('historySearch');
    const riskFilter = document.getElementById('riskFilter');
    const statusFilter = document.getElementById('statusFilter');
    const guideDialog = document.getElementById('guideDialog');
    const openGuide = document.getElementById('openGuide');
    const closeGuide = document.getElementById('closeGuide');
    const guideToAnalyzer = document.getElementById('guideToAnalyzer');
    let historyRecords = [];

    if (!form || !input || !metadata || !status || !result) return;

    if (guideDialog && openGuide && closeGuide) {
        openGuide.addEventListener('click', function () {
            if (!guideDialog.open) guideDialog.showModal();
        });
        closeGuide.addEventListener('click', function () {
            guideDialog.close();
        });
        guideDialog.addEventListener('click', function (event) {
            if (event.target === guideDialog) guideDialog.close();
        });
        if (guideToAnalyzer) {
            guideToAnalyzer.addEventListener('click', function () {
                guideDialog.close();
            });
        }
    }

    input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        result.hidden = true;
        if (!file) {
            metadata.hidden = true;
            return;
        }

        metadata.hidden = false;
        fileName.textContent = file.name;
        fileSize.textContent = formatBytes(file.size);
        fileType.textContent = friendlyFileType(file.name);
        const extension = getExtension(file.name);
        if (file.size > maxBytes) {
            setStatus('El archivo supera el límite de 14 MB.', 'error');
        } else if (!allowedExtensions.has(extension)) {
            setStatus('La extensión del archivo no está permitida.', 'error');
        } else {
            setStatus('', '');
        }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const file = input.files && input.files[0];
        if (!file) {
            setStatus('Selecciona un archivo antes de iniciar el análisis.', 'error');
            return;
        }
        if (file.size < 1 || file.size > maxBytes) {
            setStatus(file.size > maxBytes ? 'El archivo supera el límite de 14 MB.' : 'El archivo está vacío.', 'error');
            return;
        }
        if (!allowedExtensions.has(getExtension(file.name))) {
            setStatus('La extensión del archivo no está permitida.', 'error');
            return;
        }

        setStatus('Enviando el archivo al servicio NÉVORA…', 'loading');
        result.hidden = true;
        analyzeButton.disabled = true;
        analyzeButton.textContent = 'Analizando…';
        try {
            const response = await fetch('nevora/api/analyze.php', {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
            });
            const data = await readJson(response);
            if (!response.ok || !data.ok) {
                throw new Error(data.error || 'No fue posible completar el análisis.');
            }

            const complete = data.analysis_status === 'complete';
            setStatus(
                complete ? 'Análisis completado.' : 'Análisis recibido con comprobaciones incompletas.',
                complete ? 'success' : 'error'
            );
            renderResult(result, data);
            result.hidden = false;
            await loadHistory();
        } catch (error) {
            setStatus(errorMessage(error, 'No fue posible completar el análisis.'), 'error');
        } finally {
            analyzeButton.disabled = false;
            analyzeButton.textContent = 'Iniciar análisis';
        }
    });

    function setStatus(message, state) {
        status.className = 'analysis-status' + (state ? ' ' + state : '');
        status.textContent = message;
    }

    function errorMessage(error, fallback) {
        if (error instanceof TypeError && /fetch/i.test(error.message)) {
            return 'No fue posible conectar con el servidor. Verifica que Apache, MySQL y Flask estén activos e inténtalo de nuevo.';
        }
        return error instanceof Error ? error.message : fallback;
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
        return (bytes / Math.pow(1024, index)).toFixed(index ? 2 : 0) + ' ' + units[index];
    }

    function getExtension(name) {
        const dot = name.lastIndexOf('.');
        return dot >= 0 ? name.slice(dot + 1).toLowerCase() : '';
    }

    async function readJson(response) {
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (_error) {
            throw new Error(
                response.status === 503
                    ? 'Un servicio requerido no está disponible. Comprueba Apache, MySQL y Flask.'
                    : 'El servidor devolvió una respuesta no válida (HTTP ' + response.status + ').'
            );
        }
        if (!response.ok && !data.error) {
            data.error = 'La solicitud falló (HTTP ' + response.status + ').';
        }
        return data;
    }

    function renderResult(container, data) {
        container.replaceChildren();
        const interpretation = data.interpretation || buildLegacyInterpretation(data);
        const heading = document.createElement('div');
        heading.className = 'result-heading';
        const title = document.createElement('h3');
        title.textContent = 'Resultado general';
        const risk = document.createElement('span');
        const riskValue = normalizeRisk(data.risk_level);
        risk.className = 'risk-badge risk-' + riskValue;
        risk.textContent = 'Riesgo ' + translateRisk(riskValue);
        heading.append(title, risk);
        container.appendChild(heading);

        const completeness = document.createElement('p');
        if (data.analysis_status !== 'complete') {
            completeness.className = 'analysis-completeness incomplete';
            completeness.textContent = 'La revisión no pudo completarse por entero. No tomes este resultado como confirmación de seguridad.';
            container.appendChild(completeness);
        }

        const conclusion = document.createElement('p');
        conclusion.className = 'result-conclusion risk-' + riskValue;
        conclusion.textContent = interpretation.conclusion;
        container.appendChild(conclusion);

        const engines = data.engines || {};
        const staticEngine = engines.static_analysis || {};
        const file = data.file || {};
        const left = document.createElement('div');
        left.className = 'result-grid';
        left.appendChild(createInfoCard('Información del archivo', [
            ['Nombre', file.name || 'No disponible'],
            ['Tamaño', formatBytes(Number(file.size) || 0)],
            ['Tipo de archivo', file.display_type || friendlyFileType(file.name)],
            ['Fecha del análisis', formatDate(data.timestamp)],
            ['SHA-256', file.sha256 || 'No disponible'],
        ]));
        left.appendChild(createEngineCard(engines, interpretation.checks || {}));
        container.appendChild(left);

        container.appendChild(createTextCard(
            '¿Por qué este nivel de riesgo?',
            [interpretation.reason || 'La clasificación se basa en los resultados reales de las comprobaciones disponibles.']
        ));

        const findings = [];
        (engines.yara && Array.isArray(engines.yara.matches) ? engines.yara.matches : []).forEach(function (item) {
            findings.push('YARA — ' + (item.description || item.rule || 'Coincidencia'));
        });
        (Array.isArray(staticEngine.indicators) ? staticEngine.indicators : []).forEach(function (item) {
            findings.push('Análisis estático — ' + (typeof item === 'string' ? item : (item.detail || item.name || 'Indicador')));
        });
        if (findings.length) container.appendChild(createTextCard('Características observadas', findings));
        const recommendations = Array.isArray(interpretation.recommendations)
            ? interpretation.recommendations
            : (Array.isArray(data.recommendations) ? data.recommendations : []);
        container.appendChild(createTextCard(
            'Recomendaciones',
            recommendations.length ? recommendations : ['Revisa el resultado y sigue el procedimiento de seguridad de tu organización.']
        ));

        if (data.report && data.report.available && data.analysis_id) {
            const actions = document.createElement('div');
            actions.className = 'result-actions';
            const link = document.createElement('a');
            link.className = 'report-link';
            link.href = 'nevora/api/report.php?analysis_id=' + encodeURIComponent(data.analysis_id);
            link.textContent = 'Descargar informe PDF';
            link.target = '_blank';
            link.rel = 'noopener';
            actions.appendChild(link);
            container.appendChild(actions);
        }
    }

    function createInfoCard(title, rows) {
        const card = createCard(title);
        const list = document.createElement('dl');
        list.className = 'result-list';
        rows.forEach(function (row) {
            const term = document.createElement('dt');
            const value = document.createElement('dd');
            term.textContent = row[0];
            value.textContent = row[1];
            if (row[0] === 'SHA-256') value.className = 'sha-value';
            list.append(term, value);
        });
        card.appendChild(list);
        return card;
    }

    function createEngineCard(engines, descriptions) {
        const card = createCard('Comprobaciones');
        card.append(
            createEngineRow('ClamAV', engines.clamav || {}, descriptions.clamav),
            createEngineRow('YARA', engines.yara || {}, descriptions.yara),
            createEngineRow('Análisis estático', engines.static_analysis || {}, descriptions.static_analysis)
        );
        return card;
    }

    function createEngineRow(label, engine, description) {
        const row = document.createElement('div');
        row.className = 'engine-row';
        const name = document.createElement('span');
        name.textContent = label;
        const state = document.createElement('span');
        const status = String(engine.status || 'unavailable').toLowerCase();
        const detected = status === 'infected' || status === 'detections';
        const available = engine.available === true || status === 'completed' || detected || status === 'clean';
        state.className = 'state-badge ' + (detected ? 'state-detection' : (available ? 'state-complete' : 'state-unavailable'));
        state.textContent = engineLabel(engine);
        const detail = document.createElement('p');
        detail.className = 'engine-detail';
        detail.textContent = description || legacyEngineDescription(label, engine);
        row.append(name, state, detail);
        return row;
    }

    function engineLabel(engine) {
        const status = String(engine.status || '').toLowerCase();
        if (status === 'infected') return 'Amenaza detectada';
        if (status === 'detections') return 'Coincidencias';
        if (status === 'clean') return 'Sin detecciones';
        if (status === 'completed') return 'Revisión finalizada';
        if (status === 'error') return 'No se completó';
        return 'No disponible';
    }

    function friendlyFileType(filename) {
        const extension = getExtension(String(filename || ''));
        const labels = {
            pdf: 'Documento PDF (.pdf)',
            doc: 'Documento de Microsoft Word (.doc)',
            docx: 'Documento de Microsoft Word (.docx)',
            odt: 'Documento de texto OpenDocument (.odt)',
            xls: 'Hoja de cálculo de Microsoft Excel (.xls)',
            xlsx: 'Hoja de cálculo de Microsoft Excel (.xlsx)',
            ods: 'Hoja de cálculo OpenDocument (.ods)',
            ppt: 'Presentación de Microsoft PowerPoint (.ppt)',
            pptx: 'Presentación de Microsoft PowerPoint (.pptx)',
            odp: 'Presentación OpenDocument (.odp)',
            rtf: 'Documento de texto enriquecido (.rtf)',
            txt: 'Archivo de texto (.txt)',
            csv: 'Archivo de datos CSV (.csv)',
            json: 'Archivo de datos JSON (.json)',
            xml: 'Archivo de datos XML (.xml)',
            html: 'Página web HTML (.html)',
            htm: 'Página web HTML (.htm)',
            js: 'Código JavaScript (.js)',
            py: 'Código Python (.py)',
            php: 'Código PHP (.php)',
            zip: 'Archivo comprimido ZIP (.zip)',
            rar: 'Archivo comprimido RAR (.rar)',
            '7z': 'Archivo comprimido 7-Zip (.7z)',
            tar: 'Archivo TAR (.tar)',
            gz: 'Archivo comprimido GZIP (.gz)',
            bz2: 'Archivo comprimido BZIP2 (.bz2)',
            xz: 'Archivo comprimido XZ (.xz)',
            iso: 'Imagen de disco (.iso)',
            jpg: 'Imagen JPEG (.jpg)',
            jpeg: 'Imagen JPEG (.jpeg)',
            png: 'Imagen PNG (.png)',
            gif: 'Imagen GIF (.gif)',
            bmp: 'Imagen BMP (.bmp)',
            webp: 'Imagen WebP (.webp)',
            tif: 'Imagen TIFF (.tif)',
            tiff: 'Imagen TIFF (.tiff)',
            svg: 'Imagen vectorial SVG (.svg)',
            ico: 'Icono (.ico)',
            mp3: 'Audio MP3 (.mp3)',
            wav: 'Audio WAV (.wav)',
            ogg: 'Audio OGG (.ogg)',
            flac: 'Audio FLAC (.flac)',
            mp4: 'Video MP4 (.mp4)',
            mpeg: 'Video MPEG (.mpeg)',
            mov: 'Video QuickTime (.mov)',
            avi: 'Video AVI (.avi)',
            webm: 'Video WebM (.webm)',
            exe: 'Programa ejecutable de Windows (.exe)',
            dll: 'Biblioteca de Windows (.dll)',
            apk: 'Paquete de aplicación Android (.apk)',
        };
        return labels[extension] || (extension
            ? 'Archivo ' + extension.toUpperCase() + ' (.' + extension + ')'
            : 'Tipo de archivo no identificado');
    }

    function legacyEngineDescription(label, engine) {
        const status = String(engine.status || 'unavailable').toLowerCase();
        if (status === 'infected') return 'La comprobación identificó una amenaza conocida.';
        if (status === 'detections') {
            const matches = Array.isArray(engine.matches) ? engine.matches : [];
            const details = matches.map(function (item) {
                return item.description || item.rule;
            }).filter(Boolean);
            return details.length
                ? label + ' encontró coincidencias: ' + details.join('; ') + '.'
                : label + ' encontró coincidencias con sus reglas disponibles.';
        }
        if (status === 'clean') {
            return label === 'ClamAV'
                ? 'No identificó amenazas conocidas en las firmas disponibles.'
                : 'No encontró coincidencias con los patrones disponibles.';
        }
        if (status === 'completed') {
            const indicators = Array.isArray(engine.indicators) ? engine.indicators : [];
            return indicators.length
                ? 'La revisión registró características del archivo que se detallan en el resultado.'
                : 'La revisión de las características del archivo finalizó sin registrar señales de riesgo.';
        }
        return 'Esta comprobación no pudo completarse.';
    }

    function buildLegacyInterpretation(data) {
        const risk = normalizeRisk(data.risk_level);
        const engines = data.engines || {};
        const checks = {
            clamav: legacyEngineDescription('ClamAV', engines.clamav || {}),
            yara: legacyEngineDescription('YARA', engines.yara || {}),
            static_analysis: legacyEngineDescription('Análisis estático', engines.static_analysis || {}),
        };
        const originalExplanation = Array.isArray(data.explanation) ? data.explanation.join(' ') : '';
        const recommendations = Array.isArray(data.recommendations) ? data.recommendations : [];
        const conclusions = {
            low: 'No se encontraron amenazas conocidas ni señales sospechosas en las comprobaciones realizadas. Por estos resultados, NÉVORA clasificó el archivo como de riesgo bajo.',
            medium: 'Durante la revisión se encontró una característica que requiere atención. Se recomienda verificar el archivo antes de utilizarlo.',
            high: 'NÉVORA identificó señales relacionadas con posibles amenazas. Por precaución, se recomienda no abrir el archivo hasta que sea revisado.',
            critical: 'Se identificó una amenaza importante durante el análisis. No se recomienda abrir el archivo; informa al personal responsable de seguridad.',
            unknown: 'No fue posible asignar un nivel de riesgo concluyente con las comprobaciones disponibles.',
        };
        return {
            conclusion: data.analysis_status === 'complete'
                ? conclusions[risk]
                : 'El análisis quedó incompleto. No es posible confirmar el resultado con todas las comprobaciones necesarias.',
            reason: originalExplanation || Object.values(checks).join(' '),
            checks: checks,
            recommendations: recommendations.length
                ? recommendations
                : (risk === 'low'
                    ? ['Puedes continuar con el manejo habitual del archivo, siempre que conozcas su procedencia.']
                    : ['Revisa el resultado y sigue el procedimiento de seguridad de tu organización.']),
        };
    }

    function createTextCard(title, items) {
        const card = createCard(title);
        const list = document.createElement('ul');
        list.className = title === 'Recomendaciones' ? 'recommendation-list' : 'finding-list';
        items.forEach(function (text) {
            const item = document.createElement('li');
            item.textContent = String(text);
            list.appendChild(item);
        });
        card.appendChild(list);
        return card;
    }

    function createCard(title) {
        const card = document.createElement('section');
        card.className = 'result-card';
        const heading = document.createElement('h4');
        heading.textContent = title;
        card.appendChild(heading);
        return card;
    }

    function normalizeRisk(risk) {
        const value = String(risk || 'unknown').toLowerCase();
        return ['low', 'medium', 'high', 'critical', 'unknown'].includes(value) ? value : 'unknown';
    }

    function translateRisk(risk) {
        const labels = {
            low: 'bajo',
            medium: 'medio',
            high: 'alto',
            critical: 'crítico',
            unknown: 'desconocido',
        };
        return labels[risk] || 'desconocido';
    }

    function formatDate(value) {
        if (!value) return 'No disponible';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString('es-PA');
    }

    checkService();
    async function checkService() {
        const indicator = document.getElementById('serviceIndicator');
        const label = document.getElementById('serviceStatusText');
        if (!indicator || !label) return;
        try {
            const response = await fetch('nevora/api/health.php', { credentials: 'same-origin' });
            const data = await readJson(response);
            const available = response.ok && data.ok && data.status === 'available';
            indicator.className = 'service-indicator ' + (available ? 'available' : 'unavailable');
            label.textContent = available ? 'Servicio de análisis disponible' : 'Servicio de análisis no disponible';
        } catch (_error) {
            indicator.className = 'service-indicator unavailable';
            label.textContent = 'Servicio de análisis no disponible';
        }
    }

    if (historyTable) {
        loadHistory();
        if (historyRefresh) historyRefresh.addEventListener('click', loadHistory);
        if (historyDeletePeriod) historyDeletePeriod.addEventListener('click', deleteHistoryPeriod);
        [historySearch, riskFilter, statusFilter].forEach(function (control) {
            if (control) control.addEventListener('input', renderHistory);
            if (control && control.tagName === 'SELECT') control.addEventListener('change', renderHistory);
        });
    }

    async function loadHistory() {
        if (!historyTable || !historyStatus) return;
        historyStatus.className = 'history-status loading';
        historyStatus.textContent = 'Cargando historial…';
        try {
            const response = await fetch('nevora/api/history.php', { credentials: 'same-origin' });
            const data = await readJson(response);
            if (!response.ok || !data.ok) throw new Error(data.error || 'No fue posible cargar el historial.');
            historyRecords = Array.isArray(data.records) ? data.records : [];
            renderHistory();
            historyStatus.className = 'history-status';
            historyStatus.textContent = historyRecords.length
                ? historyRecords.length + ' registro(s) en tu cuenta.'
                : 'No hay análisis registrados.';
        } catch (error) {
            historyStatus.className = 'history-status error';
            historyStatus.textContent = errorMessage(error, 'No fue posible cargar el historial.');
        }
    }

    function renderHistory() {
        if (!historyTable) return;
        historyTable.replaceChildren();
        const search = historySearch ? historySearch.value.trim().toLowerCase() : '';
        const riskValue = riskFilter ? riskFilter.value : '';
        const statusValue = statusFilter ? statusFilter.value : '';
        const records = historyRecords.filter(function (record) {
            return (!search || String(record.original_filename || '').toLowerCase().includes(search))
                && (!riskValue || String(record.risk_level || 'unknown').toLowerCase() === riskValue)
                && (!statusValue || String(record.analysis_status || 'incomplete') === statusValue);
        });

        if (!records.length) {
            const empty = document.createElement('p');
            empty.className = 'history-empty';
            empty.textContent = historyRecords.length ? 'No hay registros que coincidan con los filtros.' : 'No hay análisis registrados en esta cuenta.';
            historyTable.appendChild(empty);
            return;
        }

        const table = document.createElement('table');
        const head = document.createElement('thead');
        const headRow = document.createElement('tr');
        ['Archivo', 'Fecha', 'Riesgo', 'Estado', 'Acciones'].forEach(function (label) {
            const cell = document.createElement('th');
            cell.scope = 'col';
            cell.textContent = label;
            headRow.appendChild(cell);
        });
        head.appendChild(headRow);
        table.appendChild(head);
        const body = document.createElement('tbody');

        records.forEach(function (record) {
            const row = document.createElement('tr');
            appendCell(row, record.original_filename || 'Sin nombre');
            appendCell(row, formatDate(record.created_at));

            const riskCell = document.createElement('td');
            const riskBadge = document.createElement('span');
            const risk = normalizeRisk(record.risk_level);
            riskBadge.className = 'risk-badge risk-' + risk;
            riskBadge.textContent = translateRisk(risk);
            riskCell.appendChild(riskBadge);
            row.appendChild(riskCell);

            const stateCell = document.createElement('td');
            const stateBadge = document.createElement('span');
            const complete = record.analysis_status === 'complete';
            stateBadge.className = 'state-badge ' + (complete ? 'state-complete' : 'state-incomplete');
            stateBadge.textContent = complete ? 'Completo' : 'Incompleto';
            stateCell.appendChild(stateBadge);
            row.appendChild(stateCell);

            const actionsCell = document.createElement('td');
            const actions = document.createElement('div');
            actions.className = 'history-actions';
            const viewButton = document.createElement('button');
            viewButton.type = 'button';
            viewButton.className = 'history-action';
            viewButton.textContent = 'Ver resultado';
            viewButton.addEventListener('click', function () {
                showHistoryResult(record);
            });
            actions.appendChild(viewButton);
            if (record.report_id) {
                const pdfLink = document.createElement('a');
                pdfLink.className = 'history-action';
                pdfLink.href = 'nevora/api/report.php?analysis_id=' + encodeURIComponent(record.report_id);
                pdfLink.textContent = 'Descargar PDF';
                pdfLink.target = '_blank';
                pdfLink.rel = 'noopener';
                actions.appendChild(pdfLink);
            }
            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.className = 'history-action delete';
            deleteButton.textContent = 'Eliminar';
            deleteButton.addEventListener('click', function () {
                deleteHistoryRecord(record.id);
            });
            actions.appendChild(deleteButton);
            actionsCell.appendChild(actions);
            row.appendChild(actionsCell);
            body.appendChild(row);
        });
        table.appendChild(body);
        historyTable.appendChild(table);
    }

    function appendCell(row, text) {
        const cell = document.createElement('td');
        cell.textContent = text;
        row.appendChild(cell);
    }

    function showHistoryResult(record) {
        let resultData = record.result_json;
        if (typeof resultData === 'string') {
            try {
                resultData = JSON.parse(resultData);
            } catch (_error) {
                setStatus('No se pudo interpretar el resultado guardado.', 'error');
                return;
            }
        }
        if (!resultData || typeof resultData !== 'object') {
            setStatus('El resultado guardado no está disponible.', 'error');
            return;
        }
        renderResult(result, resultData);
        result.hidden = false;
        document.getElementById('analyzer').scrollIntoView({ behavior: 'smooth', block: 'start' });
        setStatus('Mostrando el resultado guardado del historial.', 'success');
    }

    async function deleteHistoryRecord(id) {
        if (!window.confirm('¿Eliminar este análisis y su informe PDF asociado?')) return;
        await deleteHistory({ id: id });
    }

    async function deleteHistoryPeriod() {
        if (!historyPeriod || !historyPeriod.value) {
            historyStatus.className = 'history-status error';
            historyStatus.textContent = 'Selecciona un período.';
            return;
        }
        if (!window.confirm('¿Eliminar tus registros anteriores al período seleccionado?')) return;
        await deleteHistory({ period: historyPeriod.value });
    }

    async function deleteHistory(payload) {
        payload.csrf_token = historyCsrf ? historyCsrf.value : '';
        historyStatus.className = 'history-status loading';
        historyStatus.textContent = 'Eliminando registros…';
        try {
            const response = await fetch('nevora/api/history.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });
            const data = await readJson(response);
            if (!response.ok || !data.ok) throw new Error(data.error || 'No fue posible eliminar los registros.');
            historyStatus.className = 'history-status success';
            historyStatus.textContent = data.deleted + ' registro(s) eliminado(s).';
            await loadHistory();
        } catch (error) {
            historyStatus.className = 'history-status error';
            historyStatus.textContent = errorMessage(error, 'No fue posible eliminar los registros.');
        }
    }
});
