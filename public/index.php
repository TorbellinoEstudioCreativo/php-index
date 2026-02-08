<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de recuperación de facturas timbradas (CFDI) desde PAC">
    <title>Recuperación CFDI | PAC Invoice</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet">

    <!-- Remix Icons -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">

    <!-- Styles -->
    <link rel="stylesheet" href="css/styles.css">
</head>

<body>
    <!-- Background Elements -->
    <div class="bg-glow bg-glow-1"></div>
    <div class="bg-glow bg-glow-2"></div>

    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-content">
            <div class="spinner"></div>
            <p>Procesando solicitud...</p>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <div class="app-layout">
        <!-- Sidebar / Navigation -->
        <aside class="sidebar">
            <div class="brand">
                <div class="logo-icon">
                    <i class="ri-file-search-line"></i>
                </div>
                <div class="brand-text">
                    <h1>PAC Invoice</h1>
                    <span>Recuperación CFDI</span>
                </div>
            </div>

            <nav class="nav-menu">
                <a href="#search" class="nav-item active" data-target="search-section">
                    <i class="ri-search-2-line"></i>
                    <span>Buscar Documento</span>
                </a>
                <a href="#history" class="nav-item" data-target="history-section">
                    <i class="ri-history-line"></i>
                    <span>Historial</span>
                </a>
                <a href="#api" class="nav-item" data-target="api-section">
                    <i class="ri-code-s-slash-line"></i>
                    <span>API Docs</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="connection-status online">
                    <span class="status-dot"></span>
                    <span>Sistema en línea</span>
                </div>
                <p class="copyright">&copy; 2024 Torbellino</p>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header Mobile -->
            <header class="mobile-header">
                <div class="brand-mobile">
                    <i class="ri-file-search-line"></i>
                    <span>PAC Invoice</span>
                </div>
                <button class="menu-toggle">
                    <i class="ri-menu-line"></i>
                </button>
            </header>

            <div class="content-wrapper">
                <!-- Stats Row -->
                <div class="stats-row fade-in">
                    <div class="stat-card">
                        <div class="stat-icon icon-primary">
                            <i class="ri-download-cloud-2-line"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-label">Total Descargas</span>
                            <span class="stat-value" id="statTotal">--</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon icon-success">
                            <i class="ri-calendar-check-line"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-label">Hoy</span>
                            <span class="stat-value" id="statToday">--</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon icon-warning">
                            <i class="ri-bar-chart-box-line"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-label">Esta Semana</span>
                            <span class="stat-value" id="statWeek">--</span>
                        </div>
                    </div>
                </div>

                <!-- Section: Search -->
                <section id="search-section" class="app-section active fade-in-up">
                    <div class="section-header">
                        <h2>Búsqueda de Documentos</h2>
                        <p>Recupera tus facturas, nóminas y retenciones directamente del PAC.</p>
                    </div>

                    <div class="card search-card">
                        <div class="card-body">
                            <!-- Type Selection -->
                            <div class="selection-group">
                                <label class="group-label">Tipo de Documento</label>
                                <div class="radio-cards">
                                    <label class="radio-card">
                                        <input type="radio" name="docType" value="1" checked>
                                        <div class="card-content">
                                            <i class="ri-file-text-line"></i>
                                            <span>Factura</span>
                                        </div>
                                    </label>
                                    <label class="radio-card">
                                        <input type="radio" name="docType" value="2">
                                        <div class="card-content">
                                            <i class="ri-wallet-3-line"></i>
                                            <span>Nómina</span>
                                        </div>
                                    </label>
                                    <label class="radio-card">
                                        <input type="radio" name="docType" value="3">
                                        <div class="card-content">
                                            <i class="ri-safe-2-line"></i>
                                            <span>Retención</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Method Tabs -->
                            <div class="tabs-container">
                                <div class="tabs-header">
                                    <button class="tab-btn active" data-method="uuid">
                                        <i class="ri-qr-code-line"></i> Por UUID
                                    </button>
                                    <button class="tab-btn" data-method="data">
                                        <i class="ri-input-method-line"></i> Por Datos
                                    </button>
                                </div>

                                <form id="searchForm" class="search-form">
                                    <!-- UUID Tab -->
                                    <div id="uuidFields" class="tab-content active">
                                        <div class="input-group">
                                            <div class="input-icon">
                                                <i class="ri-key-2-line"></i>
                                            </div>
                                            <input type="text" id="uuid" class="form-input"
                                                placeholder="Ingresa el UUID del documento (Ej: 0671B04F-...)">
                                        </div>
                                    </div>

                                    <!-- Data Tab -->
                                    <div id="dataFields" class="tab-content">
                                        <div class="grid-2">
                                            <div class="input-group">
                                                <label class="input-label">RFC</label>
                                                <input type="text" id="rfc" class="form-input"
                                                    placeholder="XAXX010101000" maxlength="13">
                                            </div>
                                            <div class="input-group">
                                                <label class="input-label">Nombre / Razón Social</label>
                                                <input type="text" id="name" class="form-input"
                                                    placeholder="EMPRESA SA DE CV">
                                            </div>
                                        </div>
                                        <div class="grid-3">
                                            <div class="input-group">
                                                <label class="input-label">Serie</label>
                                                <input type="text" id="serie" class="form-input" placeholder="A">
                                            </div>
                                            <div class="input-group">
                                                <label class="input-label">Folio</label>
                                                <input type="text" id="folio" class="form-input" placeholder="12345">
                                            </div>
                                            <div class="input-group">
                                                <label class="input-label">Total</label>
                                                <input type="text" id="total" class="form-input" placeholder="0.00">
                                            </div>
                                        </div>
                                        <div class="input-group">
                                            <label class="input-label">Fecha de Timbrado</label>
                                            <input type="date" id="date" class="form-input">
                                        </div>
                                    </div>

                                    <div class="form-actions">
                                        <button type="submit" class="btn btn-primary btn-lg btn-block">
                                            <i class="ri-search-line"></i>
                                            <span>Buscar Documento</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Result Container -->
                    <div id="resultContainer" class="result-container hidden">
                        <!-- Content injected via JS -->
                    </div>
                </section>

                <!-- Section: History -->
                <section id="history-section" class="app-section">
                    <div class="section-header">
                        <div class="header-row">
                            <div>
                                <h2>Historial de Descargas</h2>
                                <p>Registro de todos los documentos recuperados.</p>
                            </div>
                            <div class="header-actions">
                                <button class="btn btn-secondary btn-sm" onclick="loadHistory()">
                                    <i class="ri-refresh-line"></i> Actualizar
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="filter-bar">
                            <div class="date-range">
                                <div class="input-group compact">
                                    <span class="icon-prefix"><i class="ri-calendar-line"></i></span>
                                    <input type="date" id="filterDateFrom" class="form-input">
                                </div>
                                <span class="separator">a</span>
                                <div class="input-group compact">
                                    <span class="icon-prefix"><i class="ri-calendar-line"></i></span>
                                    <input type="date" id="filterDateTo" class="form-input">
                                </div>
                            </div>
                            <div class="filter-actions">
                                <button class="btn btn-primary" onclick="filterHistory()">
                                    <i class="ri-filter-3-line"></i> Filtrar
                                </button>
                                <button class="btn btn-outline" id="batchDownloadBtn" onclick="batchDownload()"
                                    style="display: none;">
                                    <i class="ri-file-zip-line"></i> Descargar ZIP
                                </button>
                            </div>
                        </div>

                        <div class="table-container">
                            <table class="data-table" id="historyTable">
                                <!-- Content injected via JS -->
                            </table>
                        </div>
                    </div>
                </section>

                <!-- Section: API Docs -->
                <section id="api-section" class="app-section">
                    <div class="section-header">
                        <h2>Documentación API</h2>
                        <p>Integra este servicio con tus aplicaciones externas.</p>
                    </div>

                    <div class="grid-2">
                        <div class="card api-card">
                            <div class="api-header">
                                <span class="method post">POST</span>
                                <code class="endpoint">/api/search.php</code>
                            </div>
                            <p class="api-desc">Busca documentos por UUID o metadata.</p>
                            <div class="code-block">
                                <pre>{
  "method": "data",
  "type": 2,
  "rfc": "XAXX010101000",
  "date": "2025-01-31"
}</pre>
                            </div>
                        </div>

                        <div class="card api-card">
                            <div class="api-header">
                                <span class="method get">GET</span>
                                <code class="endpoint">/api/download.php</code>
                            </div>
                            <p class="api-desc">Descarga archivos individuales o ZIP.</p>
                            <div class="code-block">
                                <pre>/api/download.php?format=zip&pdf_url=...&xml_url=...</pre>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-4">
                        <i class="ri-information-line"></i>
                        <span>Para ver la documentación completa, revisa el archivo <code>walkthrough.md</code> incluido
                            en el proyecto.</span>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- JavaScript -->
    <script src="js/app.js"></script>
</body>

</html>