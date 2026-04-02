<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArgConsumer Intelligence</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=JetBrains+Mono:wght@300;400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        /* ─── Reset y variables globales ───────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg-primary: #0a0e17;
            --bg-secondary: #111827;
            --bg-card: #1a1f2e;
            --bg-card-hover: #222840;
            --accent: #00d4ff;
            --accent-dim: rgba(0, 212, 255, 0.15);
            --accent-glow: rgba(0, 212, 255, 0.3);
            --text-primary: #e2e8f0;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --border: #2a3441;
            --danger: #ef4444;
            --success: #22c55e;
            --warning: #f59e0b;
            --hot: #ef4444;
            --cold: #3b82f6;
        }

        body {
            font-family: 'JetBrains Mono', monospace;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            line-height: 1.6;
        }

        /* ─── Header ──────────────────────────────────────────── */
        .header {
            background: linear-gradient(135deg, var(--bg-secondary) 0%, #0f172a 100%);
            border-bottom: 1px solid var(--border);
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-brand h1 {
            font-family: 'Orbitron', sans-serif;
            font-weight: 900;
            font-size: 1.4rem;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 2px;
            text-shadow: 0 0 20px var(--accent-glow);
        }

        .header-brand .subtitle {
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        .header-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--success);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }

        /* ─── Layout principal ────────────────────────────────── */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* ─── Selector de categorías ──────────────────────────── */
        .category-selector {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .category-selector h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 1rem;
        }

        .selector-row {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .selector-group {
            flex: 1;
            min-width: 200px;
        }

        .selector-group label {
            display: block;
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        select, button {
            font-family: 'JetBrains Mono', monospace;
        }

        select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.85rem;
            cursor: pointer;
            transition: border-color 0.2s;
        }

        select:hover, select:focus {
            border-color: var(--accent);
            outline: none;
        }

        .btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-primary {
            background: var(--accent);
            color: var(--bg-primary);
        }

        .btn-primary:hover {
            background: #33ddff;
            box-shadow: 0 0 20px var(--accent-glow);
        }

        .btn-primary:disabled {
            background: var(--text-muted);
            cursor: not-allowed;
            box-shadow: none;
        }

        .btn-secondary {
            background: transparent;
            color: var(--accent);
            border: 1px solid var(--accent);
        }

        .btn-secondary:hover {
            background: var(--accent-dim);
        }

        .breadcrumb {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.75rem;
        }

        .breadcrumb span {
            color: var(--accent);
            cursor: pointer;
        }

        .breadcrumb span:hover {
            text-decoration: underline;
        }

        /* ─── Alerta de token ─────────────────────────────────── */
        .token-alert {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid var(--warning);
            border-radius: 8px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: none;
            font-size: 0.85rem;
            color: var(--warning);
        }

        /* ─── Loader ──────────────────────────────────────────── */
        .loader-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(10, 14, 23, 0.85);
            z-index: 200;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            gap: 1.5rem;
        }

        .loader-overlay.active {
            display: flex;
        }

        .loader-spinner {
            width: 50px;
            height: 50px;
            border: 3px solid var(--border);
            border-top: 3px solid var(--accent);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .loader-text {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.85rem;
            color: var(--accent);
            letter-spacing: 2px;
        }

        /* ─── Grid de métricas ────────────────────────────────── */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), transparent);
        }

        .metric-card:hover {
            border-color: var(--accent);
            background: var(--bg-card-hover);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
        }

        .metric-label {
            font-size: 0.65rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 0.5rem;
        }

        .metric-value {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .metric-value.accent { color: var(--accent); }

        .metric-sub {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }

        /* ─── Card de temperatura ─────────────────────────────── */
        .temp-card {
            grid-column: span 1;
        }

        .temp-indicator {
            font-size: 2.5rem;
            line-height: 1;
        }

        .temp-label {
            font-family: 'Orbitron', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .temp-caliente { color: var(--hot); }
        .temp-templado { color: var(--warning); }
        .temp-frio { color: var(--cold); }

        /* ─── Secciones de detalle ────────────────────────────── */
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .detail-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
        }

        .detail-card h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.75rem;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border);
        }

        /* ─── Lista de keywords ───────────────────────────────── */
        .keyword-list {
            list-style: none;
        }

        .keyword-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(42, 52, 65, 0.5);
        }

        .keyword-item:last-child { border-bottom: none; }

        .keyword-rank {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.7rem;
            color: var(--accent);
            width: 28px;
        }

        .keyword-name {
            flex: 1;
            font-size: 0.85rem;
            color: var(--text-primary);
        }

        .keyword-count {
            font-size: 0.75rem;
            color: var(--text-muted);
            background: var(--bg-secondary);
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
        }

        /* ─── Tabla de vendedores ─────────────────────────────── */
        .seller-table {
            width: 100%;
            border-collapse: collapse;
        }

        .seller-table th {
            font-size: 0.65rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            text-align: left;
            padding: 0.5rem 0;
            border-bottom: 1px solid var(--border);
        }

        .seller-table td {
            padding: 0.6rem 0;
            font-size: 0.85rem;
            border-bottom: 1px solid rgba(42, 52, 65, 0.3);
        }

        .seller-table td:last-child {
            text-align: right;
            color: var(--accent);
            font-weight: 500;
        }

        /* ─── Insights ────────────────────────────────────────── */
        .insights-section {
            background: var(--bg-card);
            border: 1px solid var(--accent);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 0 30px rgba(0, 212, 255, 0.05);
        }

        .insights-section h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.8rem;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 1rem;
        }

        .insight-item {
            padding: 0.75rem 0;
            padding-left: 1rem;
            border-left: 2px solid var(--accent);
            margin-bottom: 0.75rem;
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        /* ─── Gráficos ────────────────────────────────────────── */
        .chart-container {
            position: relative;
            height: 250px;
        }

        /* ─── Acciones (exportar, historial) ──────────────────── */
        .actions-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        /* ─── Historial ───────────────────────────────────────── */
        .history-section {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: none;
        }

        .history-section h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.8rem;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 1rem;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }

        .history-table th {
            color: var(--text-muted);
            text-transform: uppercase;
            font-size: 0.65rem;
            letter-spacing: 1px;
            text-align: left;
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid var(--border);
        }

        .history-table td {
            padding: 0.6rem 0.5rem;
            border-bottom: 1px solid rgba(42, 52, 65, 0.3);
        }

        /* ─── Estado vacío ────────────────────────────────────── */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-muted);
        }

        .empty-state .icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        /* ─── Error toast ─────────────────────────────────────── */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: var(--bg-card);
            border: 1px solid var(--danger);
            border-radius: 8px;
            padding: 1rem 1.5rem;
            color: var(--danger);
            font-size: 0.85rem;
            z-index: 300;
            display: none;
            max-width: 400px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4);
        }

        /* ─── Dashboard oculto hasta primer análisis ──────────── */
        #dashboard { display: none; }

        /* ─── Responsive ──────────────────────────────────────── */
        @media (max-width: 768px) {
            .header { flex-direction: column; gap: 0.5rem; padding: 1rem; }
            .container { padding: 1rem; }
            .selector-row { flex-direction: column; }
            .metrics-grid { grid-template-columns: 1fr 1fr; }
            .detail-grid { grid-template-columns: 1fr; }
            .metric-value { font-size: 1.3rem; }
        }
    </style>
</head>
<body>

<!-- ─── Header ─────────────────────────────────────────────── -->
<header class="header">
    <div class="header-brand">
        <div>
            <h1>ArgConsumer Intelligence</h1>
            <div class="subtitle">Market Intelligence &middot; Mercado Libre Argentina</div>
        </div>
    </div>
    <div class="header-status">
        <span class="status-dot"></span>
        <span>API Conectada</span>
    </div>
</header>

<!-- ─── Loader ─────────────────────────────────────────────── -->
<div class="loader-overlay" id="loader">
    <div class="loader-spinner"></div>
    <div class="loader-text">Analizando mercado...</div>
</div>

<!-- ─── Toast de errores ───────────────────────────────────── -->
<div class="toast" id="toast"></div>

<!-- ─── Contenido principal ────────────────────────────────── -->
<div class="container">

    <!-- Alerta de token expirado -->
    <div class="token-alert" id="tokenAlert">
        El token de Mercado Libre expiró (duración: 6 horas). Renovalo en el panel de desarrolladores de ML y actualizá ML_TOKEN en api.php.
    </div>

    <!-- Selector de categorías -->
    <div class="category-selector">
        <h2>Seleccionar Categoría</h2>
        <div class="selector-row">
            <div class="selector-group">
                <label>Categoría Principal</label>
                <select id="catLevel0">
                    <option value="">Cargando categorías...</option>
                </select>
            </div>
            <div class="selector-group" id="subCatGroup1" style="display:none;">
                <label>Subcategoría</label>
                <select id="catLevel1">
                    <option value="">Seleccionar...</option>
                </select>
            </div>
            <div class="selector-group" id="subCatGroup2" style="display:none;">
                <label>Sub-subcategoría</label>
                <select id="catLevel2">
                    <option value="">Seleccionar...</option>
                </select>
            </div>
            <div>
                <button class="btn btn-primary" id="btnAnalyze" disabled>Analizar</button>
            </div>
        </div>
        <div class="breadcrumb" id="breadcrumb"></div>
    </div>

    <!-- Estado vacío -->
    <div class="empty-state" id="emptyState">
        <div class="icon">📊</div>
        <h3>Seleccioná una categoría para comenzar</h3>
        <p>Elegí una categoría de Mercado Libre y hacé clic en Analizar para obtener inteligencia de mercado.</p>
    </div>

    <!-- Dashboard (se muestra después del primer análisis) -->
    <div id="dashboard">

        <!-- Barra de acciones -->
        <div class="actions-bar">
            <button class="btn btn-secondary" id="btnExport">Exportar CSV</button>
            <button class="btn btn-secondary" id="btnHistory">Ver Historial</button>
        </div>

        <!-- Métricas principales -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-label">Total Publicaciones</div>
                <div class="metric-value accent" id="mTotalPubs">—</div>
                <div class="metric-sub">Oferta disponible</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Precio Promedio</div>
                <div class="metric-value" id="mPrecioAvg">—</div>
                <div class="metric-sub" id="mPrecioRange">Min — Max</div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Nuevos vs Usados</div>
                <div class="metric-value" id="mRatioNuevos">—</div>
                <div class="metric-sub" id="mRatioDetail">—</div>
            </div>
            <div class="metric-card temp-card">
                <div class="metric-label">Temperatura de Mercado</div>
                <div class="temp-indicator" id="mTempIcon">—</div>
                <div class="temp-label" id="mTempLabel">—</div>
            </div>
        </div>

        <!-- Insights automáticos -->
        <div class="insights-section">
            <h3>Insights de Mercado</h3>
            <div id="insightsContainer"></div>
        </div>

        <!-- Detalle: keywords, vendedores, distribución -->
        <div class="detail-grid">
            <div class="detail-card">
                <h3>Top 10 Keywords Trending</h3>
                <ul class="keyword-list" id="keywordsList"></ul>
            </div>
            <div class="detail-card">
                <h3>Top 5 Vendedores</h3>
                <table class="seller-table">
                    <thead>
                        <tr><th>Vendedor</th><th>Publicaciones</th></tr>
                    </thead>
                    <tbody id="sellersBody"></tbody>
                </table>
            </div>
            <div class="detail-card">
                <h3>Distribución de Precios</h3>
                <div class="chart-container">
                    <canvas id="priceChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Historial -->
        <div class="history-section" id="historySection">
            <h3>Historial de Análisis</h3>
            <div class="chart-container" style="margin-bottom:1.5rem;">
                <canvas id="historyChart"></canvas>
            </div>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Publicaciones</th>
                        <th>Precio Prom.</th>
                        <th>Temp.</th>
                    </tr>
                </thead>
                <tbody id="historyBody"></tbody>
            </table>
        </div>
    </div>
</div>

<script>
/**
 * ArgConsumer Intelligence - Frontend
 * Maneja la interacción del usuario, consumo de API local y renderizado de datos
 */

// ─── Estado global ────────────────────────────────────────────
const state = {
    selectedCategory: { id: '', name: '' },
    breadcrumb: [],
    lastConsultaId: null,
    priceChart: null,
    historyChart: null
};

// ─── Elementos DOM ────────────────────────────────────────────
const $ = id => document.getElementById(id);

// ─── Inicialización ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    setupEvents();
});

/**
 * Carga las categorías raíz de MLA
 */
async function loadCategories() {
    try {
        const data = await apiCall('categories');
        if (data.error) { showToast(data.mensaje); return; }

        const sel = $('catLevel0');
        sel.innerHTML = '<option value="">— Seleccionar categoría —</option>';
        data.categories.forEach(cat => {
            sel.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
        });
    } catch (e) {
        showToast('No se pudieron cargar las categorías. Verificá que XAMPP esté corriendo.');
    }
}

/**
 * Carga subcategorías para un nivel dado
 */
async function loadSubcategories(categoryId, level) {
    try {
        const data = await apiCall('subcategories', { id: categoryId });
        if (data.error) { showToast(data.mensaje); return; }

        // Ocultar niveles posteriores
        for (let i = level + 1; i <= 2; i++) {
            $('subCatGroup' + i).style.display = 'none';
        }

        // Si tiene hijos, mostrar siguiente selector
        if (data.has_children && data.children.length > 0 && level < 2) {
            const nextLevel = level + 1;
            const group = $('subCatGroup' + nextLevel);
            const sel = $('catLevel' + nextLevel);

            sel.innerHTML = '<option value="">— Seleccionar —</option>';
            data.children.forEach(child => {
                const itemCount = child.total_items > 0 ? ` (${formatNumber(child.total_items)})` : '';
                sel.innerHTML += `<option value="${child.id}">${child.name}${itemCount}</option>`;
            });
            group.style.display = 'block';
        }

        // Actualizar categoría seleccionada
        state.selectedCategory = { id: categoryId, name: data.category.name };
        updateBreadcrumb(data.category, level);
        $('btnAnalyze').disabled = false;

    } catch (e) {
        showToast('Error al cargar subcategorías');
    }
}

/**
 * Configura los event listeners
 */
function setupEvents() {
    // Selectores jerárquicos
    $('catLevel0').addEventListener('change', function() {
        if (this.value) {
            state.breadcrumb = [{ id: this.value, name: this.options[this.selectedIndex].text }];
            loadSubcategories(this.value, 0);
        } else {
            $('btnAnalyze').disabled = true;
            for (let i = 1; i <= 2; i++) $('subCatGroup' + i).style.display = 'none';
        }
    });

    $('catLevel1').addEventListener('change', function() {
        if (this.value) {
            state.breadcrumb = state.breadcrumb.slice(0, 1);
            state.breadcrumb.push({ id: this.value, name: this.options[this.selectedIndex].text.replace(/\s*\([\d.,]+\)$/, '') });
            loadSubcategories(this.value, 1);
        }
    });

    $('catLevel2').addEventListener('change', function() {
        if (this.value) {
            state.breadcrumb = state.breadcrumb.slice(0, 2);
            const name = this.options[this.selectedIndex].text.replace(/\s*\([\d.,]+\)$/, '');
            state.breadcrumb.push({ id: this.value, name: name });
            state.selectedCategory = { id: this.value, name: name };
            updateBreadcrumb(state.selectedCategory, 2);
        }
    });

    // Botón analizar
    $('btnAnalyze').addEventListener('click', runAnalysis);

    // Botón exportar CSV
    $('btnExport').addEventListener('click', () => {
        if (state.lastConsultaId) {
            window.location.href = `export.php?consulta_id=${state.lastConsultaId}`;
        }
    });

    // Botón historial
    $('btnHistory').addEventListener('click', toggleHistory);
}

/**
 * Ejecuta el análisis completo de la categoría seleccionada
 */
async function runAnalysis() {
    if (!state.selectedCategory.id) return;

    showLoader(true);
    $('historySection').style.display = 'none';

    try {
        const data = await apiCall('analyze', {
            category_id: state.selectedCategory.id,
            category_name: state.selectedCategory.name
        });

        if (data.error) {
            if (data.token_expired) $('tokenAlert').style.display = 'block';
            showToast(data.mensaje);
            showLoader(false);
            return;
        }

        state.lastConsultaId = data.consulta_id;
        renderDashboard(data);
        $('emptyState').style.display = 'none';
        $('dashboard').style.display = 'block';

    } catch (e) {
        showToast('Error al analizar la categoría. Reintentá en unos segundos.');
    }

    showLoader(false);
}

/**
 * Renderiza todos los componentes del dashboard con los datos del análisis
 */
function renderDashboard(data) {
    const m = data.metricas;

    // Métricas principales
    $('mTotalPubs').textContent = formatNumber(m.total_pubs);
    $('mPrecioAvg').textContent = formatPrice(m.precio_avg);
    $('mPrecioRange').textContent = `${formatPrice(m.precio_min)} — ${formatPrice(m.precio_max)}`;
    $('mRatioNuevos').textContent = `${m.ratio_nuevos}%`;
    $('mRatioDetail').textContent = `Nuevos ${m.ratio_nuevos}% · Usados ${m.ratio_usados}%`;

    // Temperatura de mercado
    const tempMap = {
        caliente: { icon: '🔥', label: 'Caliente', class: 'temp-caliente' },
        templado: { icon: '😐', label: 'Templado', class: 'temp-templado' },
        frio:     { icon: '❄️', label: 'Frío', class: 'temp-frio' }
    };
    const temp = tempMap[data.temperatura] || tempMap.templado;
    $('mTempIcon').textContent = temp.icon;
    $('mTempLabel').textContent = temp.label;
    $('mTempLabel').className = 'temp-label ' + temp.class;

    // Insights
    const insContainer = $('insightsContainer');
    insContainer.innerHTML = '';
    data.insights.forEach(insight => {
        const div = document.createElement('div');
        div.className = 'insight-item';
        div.textContent = insight;
        insContainer.appendChild(div);
    });

    // Keywords
    const kwList = $('keywordsList');
    kwList.innerHTML = '';
    data.keywords.forEach(kw => {
        kwList.innerHTML += `
            <li class="keyword-item">
                <span class="keyword-rank">#${kw.posicion}</span>
                <span class="keyword-name">${escapeHtml(kw.keyword)}</span>
                <span class="keyword-count">${kw.frecuencia}</span>
            </li>`;
    });

    // Vendedores
    const selBody = $('sellersBody');
    selBody.innerHTML = '';
    data.top_vendedores.forEach(v => {
        selBody.innerHTML += `
            <tr>
                <td>${escapeHtml(v.nickname)}</td>
                <td>${v.count}</td>
            </tr>`;
    });

    // Gráfico de distribución de precios
    renderPriceChart(data.distribucion);
}

/**
 * Renderiza el gráfico de distribución de precios
 */
function renderPriceChart(dist) {
    if (state.priceChart) state.priceChart.destroy();

    const ctx = $('priceChart').getContext('2d');
    state.priceChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Rango Bajo', 'Rango Medio', 'Rango Alto'],
            datasets: [{
                label: 'Publicaciones',
                data: [dist.bajo, dist.medio, dist.alto],
                backgroundColor: ['#22c55e', '#00d4ff', '#ef4444'],
                borderRadius: 6,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { color: '#64748b', font: { family: 'JetBrains Mono', size: 11 } },
                    grid: { color: 'rgba(42,52,65,0.5)' }
                },
                x: {
                    ticks: { color: '#94a3b8', font: { family: 'JetBrains Mono', size: 11 } },
                    grid: { display: false }
                }
            }
        }
    });
}

/**
 * Muestra u oculta la sección de historial y carga los datos
 */
async function toggleHistory() {
    const section = $('historySection');
    if (section.style.display === 'block') {
        section.style.display = 'none';
        return;
    }

    try {
        const data = await apiCall('history', { category_id: state.selectedCategory.id });
        if (data.error) { showToast(data.mensaje); return; }

        if (!data.history || data.history.length === 0) {
            showToast('No hay historial para esta categoría todavía.');
            return;
        }

        renderHistory(data.history);
        section.style.display = 'block';
    } catch (e) {
        showToast('Error al cargar historial');
    }
}

/**
 * Renderiza tabla y gráfico de historial
 */
function renderHistory(history) {
    // Tabla
    const body = $('historyBody');
    body.innerHTML = '';
    history.forEach(h => {
        const tempEmoji = { caliente: '🔥', templado: '😐', frio: '❄️' };
        body.innerHTML += `
            <tr>
                <td>${formatDate(h.fecha)}</td>
                <td>${formatNumber(h.total_pubs)}</td>
                <td>${formatPrice(h.precio_avg)}</td>
                <td>${tempEmoji[h.temp_mercado] || '—'} ${h.temp_mercado}</td>
            </tr>`;
    });

    // Gráfico de evolución
    if (state.historyChart) state.historyChart.destroy();

    const reversed = [...history].reverse();
    const ctx = $('historyChart').getContext('2d');
    state.historyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: reversed.map(h => formatDate(h.fecha)),
            datasets: [
                {
                    label: 'Precio Promedio',
                    data: reversed.map(h => h.precio_avg),
                    borderColor: '#00d4ff',
                    backgroundColor: 'rgba(0,212,255,0.1)',
                    tension: 0.3,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    label: 'Total Publicaciones',
                    data: reversed.map(h => h.total_pubs),
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.1)',
                    tension: 0.3,
                    fill: false,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    labels: { color: '#94a3b8', font: { family: 'JetBrains Mono', size: 11 } }
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    position: 'left',
                    ticks: { color: '#00d4ff', font: { family: 'JetBrains Mono', size: 10 } },
                    grid: { color: 'rgba(42,52,65,0.5)' },
                    title: { display: true, text: 'Precio ($)', color: '#00d4ff' }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    ticks: { color: '#22c55e', font: { family: 'JetBrains Mono', size: 10 } },
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Publicaciones', color: '#22c55e' }
                },
                x: {
                    ticks: { color: '#64748b', font: { family: 'JetBrains Mono', size: 10 }, maxRotation: 45 },
                    grid: { display: false }
                }
            }
        }
    });
}

// ─── Utilidades ───────────────────────────────────────────────

/**
 * Llama al backend api.php con los parámetros dados
 */
async function apiCall(action, params = {}) {
    const query = new URLSearchParams({ action, ...params });
    const response = await fetch(`api.php?${query}`);
    return response.json();
}

/**
 * Formatea un número con separador de miles
 */
function formatNumber(n) {
    return Number(n).toLocaleString('es-AR');
}

/**
 * Formatea un precio en pesos argentinos
 */
function formatPrice(n) {
    return '$' + Number(n).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

/**
 * Formatea una fecha ISO a formato legible
 */
function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' });
}

/**
 * Escapa HTML para prevenir XSS
 */
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

/**
 * Actualiza el breadcrumb de navegación de categorías
 */
function updateBreadcrumb(category, level) {
    const bc = $('breadcrumb');
    bc.innerHTML = state.breadcrumb.map((c, i) =>
        `<span onclick="navigateBreadcrumb(${i})">${c.name}</span>`
    ).join(' › ');
}

/**
 * Navega a un nivel del breadcrumb (resetea los niveles inferiores)
 */
function navigateBreadcrumb(level) {
    state.breadcrumb = state.breadcrumb.slice(0, level + 1);
    const cat = state.breadcrumb[level];
    state.selectedCategory = { id: cat.id, name: cat.name };

    // Resetear selectores de niveles inferiores
    for (let i = level + 1; i <= 2; i++) {
        $('subCatGroup' + i).style.display = 'none';
    }

    updateBreadcrumb(cat, level);
}

/**
 * Muestra u oculta el loader
 */
function showLoader(show) {
    $('loader').classList.toggle('active', show);
}

/**
 * Muestra un toast de error temporalmente
 */
function showToast(message) {
    const toast = $('toast');
    toast.textContent = message;
    toast.style.display = 'block';
    setTimeout(() => { toast.style.display = 'none'; }, 5000);
}
</script>

</body>
</html>
