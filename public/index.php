<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de recuperación de facturas timbradas (CFDI) desde PAC">
    <title>Recuperación CFDI - PAC Invoice</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-content">
            <div class="spinner"></div>
            <p>Buscando documento...</p>
        </div>
    </div>

    <div class="container">
        <!-- Header -->
        <header class="header">
            <h1>📄 Recuperación CFDI</h1>
            <p>Sistema de descarga de facturas timbradas desde PAC</p>
        </header>

        <!-- Alert Container -->
        <div id="alertContainer"></div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value" id="statTotal">0</div>
                <div class="stat-label">Total Descargas</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="statToday">0</div>
                <div class="stat-label">Hoy</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="statWeek">0</div>
                <div class="stat-label">Esta Semana</div>
            </div>
        </div>

        <!-- Search Card -->
        <div class="card">
            <h2 class="card-title">
                <span class="icon">🔍</span>
                Buscar Documento
            </h2>

            <!-- Document Type Toggle -->
            <div class="form-group">
                <label class="form-label">Tipo de Documento</label>
                <div class="toggle-group">
                    <button type="button" class="toggle-btn active" data-type="1">📑 Factura</button>
                    <button type="button" class="toggle-btn" data-type="2">💰 Nómina</button>
                    <button type="button" class="toggle-btn" data-type="3">📋 Retención</button>
                </div>
            </div>

            <!-- Search Method Toggle -->
            <div class="form-group">
                <label class="form-label">Método de Búsqueda</label>
                <div class="toggle-group">
                    <button type="button" class="toggle-btn active" data-method="uuid">Por UUID</button>
                    <button type="button" class="toggle-btn" data-method="data">Por Datos</button>
                </div>
            </div>

            <!-- Search Form -->
            <form id="searchForm">
                <!-- UUID Fields -->
                <div id="uuidFields" class="search-fields active">
                    <div class="form-group">
                        <label class="form-label" for="uuid">UUID del Documento</label>
                        <input type="text" id="uuid" class="form-input"
                            placeholder="Ej: 0671B04F-7E57-11F0-B3AE-51E20C06986E" pattern="[A-Fa-f0-9\-]{36}">
                    </div>
                </div>

                <!-- Data Fields -->
                <div id="dataFields" class="search-fields">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="rfc">RFC</label>
                            <input type="text" id="rfc" class="form-input" placeholder="Ej: XAXX010101000"
                                maxlength="13">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name">Nombre / Razón Social</label>
                            <input type="text" id="name" class="form-input" placeholder="Ej: EMPRESA SA DE CV">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="serie">Serie</label>
                            <input type="text" id="serie" class="form-input" placeholder="Ej: BXTEST">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="folio">Folio</label>
                            <input type="text" id="folio" class="form-input" placeholder="Ej: 12345">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="total">Total</label>
                            <input type="text" id="total" class="form-input" placeholder="Ej: 1234.56">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="date">Fecha de Timbrado</label>
                            <input type="date" id="date" class="form-input">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <span>🔍</span>
                    Buscar Documento
                </button>
            </form>

            <!-- Result Container -->
            <div id="resultContainer" style="display: none;"></div>
        </div>

        <!-- History Card -->
        <div class="card">
            <h2 class="card-title">
                <span class="icon">📜</span>
                Historial de Descargas
            </h2>

            <!-- Date Filter -->
            <div class="filter-row">
                <div class="form-group">
                    <label class="form-label" for="filterDateFrom">Desde</label>
                    <input type="date" id="filterDateFrom" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label" for="filterDateTo">Hasta</label>
                    <input type="date" id="filterDateTo" class="form-input">
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="filterHistory()">
                        🔍 Filtrar
                    </button>
                    <button type="button" class="btn btn-primary" id="batchDownloadBtn" onclick="batchDownload()"
                        style="display: none;">
                        📦 Descargar Todo
                    </button>
                </div>
            </div>

            <!-- History Table -->
            <div id="historyTable">
                <div class="empty-state">
                    <div class="icon">📭</div>
                    <p>No hay descargas en el historial</p>
                </div>
            </div>
        </div>

        <!-- API Documentation -->
        <div class="card">
            <h2 class="card-title">
                <span class="icon">🔌</span>
                API para Integración
            </h2>
            <p style="color: var(--text-secondary); margin-bottom: 1rem;">
                Usa estos endpoints para integrar con tu sistema Supabase/TypeScript:
            </p>
            <div
                style="background: var(--bg-input); padding: 1rem; border-radius: var(--radius-md); font-family: monospace; font-size: 0.875rem; overflow-x: auto;">
                <p><strong>POST /api/search.php</strong></p>
                <p style="color: var(--text-muted);">Buscar documento por UUID o datos</p>
                <br>
                <p><strong>GET /api/download.php</strong></p>
                <p style="color: var(--text-muted);">Descargar PDF, XML o ZIP</p>
                <br>
                <p><strong>GET /api/history.php</strong></p>
                <p style="color: var(--text-muted);">Obtener historial de descargas</p>
                <br>
                <p><strong>POST /api/batch-download.php</strong></p>
                <p style="color: var(--text-muted);">Descarga masiva por rango de fechas</p>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="js/app.js"></script>
</body>

</html>