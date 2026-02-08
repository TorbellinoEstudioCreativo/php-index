/**
 * PAC Invoice Recovery - Frontend JavaScript
 */

// API Base URL
const API_BASE = '../api';

// State
let currentResult = null;
let searchMethod = 'uuid';
let documentType = 1;

// DOM Elements
document.addEventListener('DOMContentLoaded', () => {
    initializeApp();
});

function initializeApp() {
    // Initialize toggle buttons
    initSearchMethodToggle();
    initDocumentTypeToggle();

    // Initialize form
    document.getElementById('searchForm').addEventListener('submit', handleSearch);

    // Initialize history
    loadHistory();

    // Initialize date filters
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('filterDateFrom').value = today;
    document.getElementById('filterDateTo').value = today;
}

// Toggle search method (UUID vs Data)
function initSearchMethodToggle() {
    const buttons = document.querySelectorAll('[data-method]');
    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            searchMethod = btn.dataset.method;

            // Show/hide appropriate fields
            document.getElementById('uuidFields').classList.toggle('active', searchMethod === 'uuid');
            document.getElementById('dataFields').classList.toggle('active', searchMethod === 'data');
        });
    });
}

// Toggle document type
function initDocumentTypeToggle() {
    const buttons = document.querySelectorAll('[data-type]');
    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            buttons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            documentType = parseInt(btn.dataset.type);
        });
    });
}

// Handle search form submission
async function handleSearch(e) {
    e.preventDefault();

    showLoading(true);

    try {
        const payload = {
            method: searchMethod,
            type: documentType
        };

        if (searchMethod === 'uuid') {
            payload.uuid = document.getElementById('uuid').value.trim();
            if (!payload.uuid) {
                throw new Error('UUID es requerido');
            }
        } else {
            payload.rfc = document.getElementById('rfc').value.trim();
            payload.name = document.getElementById('name').value.trim();
            payload.serie = document.getElementById('serie').value.trim();
            payload.folio = document.getElementById('folio').value.trim();
            payload.total = document.getElementById('total').value.trim();
            payload.date = document.getElementById('date').value;

            // Check at least one field is filled
            if (!Object.values(payload).some(v => v && v !== searchMethod && v !== documentType)) {
                throw new Error('Al menos un campo de búsqueda es requerido');
            }
        }

        const response = await fetch(`${API_BASE}/search.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.success) {
            currentResult = result.data;
            showResult(result.data);
            showAlert('Documento encontrado', 'success');
        } else {
            throw new Error(result.error || 'Documento no encontrado');
        }

    } catch (error) {
        showAlert(error.message, 'error');
        hideResult();
    } finally {
        showLoading(false);
    }
}

// Show search result
function showResult(data) {
    const container = document.getElementById('resultContainer');
    const typeName = getTypeName(data.type);
    const typeBadgeClass = getTypeBadgeClass(data.type);

    container.innerHTML = `
        <div class="result-card">
            <div class="result-header">
                <div>
                    <span class="badge ${typeBadgeClass}">${typeName}</span>
                    <h4 class="result-title" style="margin-top: 8px;">UUID: ${data.uuid || 'N/A'}</h4>
                </div>
                <div class="download-icons">
                    ${data.pdf_url ? `
                        <button class="download-btn pdf" onclick="downloadFile('pdf')" title="Descargar PDF">
                            📄
                        </button>
                    ` : ''}
                    ${data.xml_url ? `
                        <button class="download-btn xml" onclick="downloadFile('xml')" title="Descargar XML">
                            📋
                        </button>
                    ` : ''}
                    ${data.pdf_url && data.xml_url ? `
                        <button class="download-btn zip" onclick="downloadFile('zip')" title="Descargar ZIP">
                            📦
                        </button>
                    ` : ''}
                </div>
            </div>
            <div class="result-meta">
                <span><strong>PDF:</strong> ${data.pdf_url ? '✅ Disponible' : '❌ No disponible'}</span>
                <span><strong>XML:</strong> ${data.xml_url ? '✅ Disponible' : '❌ No disponible'}</span>
                <span><strong>Fecha:</strong> ${data.timestamp || new Date().toLocaleString()}</span>
            </div>
        </div>
    `;

    container.style.display = 'block';
}

// Hide result
function hideResult() {
    document.getElementById('resultContainer').style.display = 'none';
    currentResult = null;
}

// Download file
function downloadFile(format) {
    if (!currentResult) return;

    const params = new URLSearchParams({
        format: format,
        uuid: currentResult.uuid || 'document',
        type: currentResult.type || 1,
        save_history: 1
    });

    if (currentResult.pdf_url) {
        params.append('pdf_url', currentResult.pdf_url);
    }
    if (currentResult.xml_url) {
        params.append('xml_url', currentResult.xml_url);
    }

    // Also add RFC and name if available
    const rfcField = document.getElementById('rfc');
    const nameField = document.getElementById('name');
    if (rfcField && rfcField.value) {
        params.append('rfc', rfcField.value);
    }
    if (nameField && nameField.value) {
        params.append('name', nameField.value);
    }

    // Open download in new window/tab
    window.open(`${API_BASE}/download.php?${params.toString()}`, '_blank');

    // Reload history after a short delay
    setTimeout(loadHistory, 1000);
}

// Load download history
async function loadHistory() {
    try {
        const response = await fetch(`${API_BASE}/history.php?stats=1`);
        const statsResult = await response.json();

        if (statsResult.success) {
            updateStats(statsResult.data);
        }

        // Load recent history
        const historyResponse = await fetch(`${API_BASE}/history.php`);
        const historyResult = await historyResponse.json();

        if (historyResult.success) {
            renderHistoryTable(historyResult.data);
        }

    } catch (error) {
        console.error('Error loading history:', error);
    }
}

// Update stats display
function updateStats(stats) {
    document.getElementById('statTotal').textContent = stats.total || 0;
    document.getElementById('statToday').textContent = stats.today || 0;
    document.getElementById('statWeek').textContent = stats.this_week || 0;
}

// Render history table
function renderHistoryTable(records) {
    const container = document.getElementById('historyTable');

    if (!records || records.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="icon">📭</div>
                <p>No hay descargas en el historial</p>
            </div>
        `;
        return;
    }

    // Only show last 20 records
    const recentRecords = records.slice(0, 20);

    let html = `
        <table class="history-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>UUID / RFC</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
    `;

    recentRecords.forEach(record => {
        const typeBadgeClass = getTypeBadgeClass(record.type);
        const typeName = record.type_name || getTypeName(record.type);
        const identifier = record.uuid || record.rfc || 'N/A';

        html += `
            <tr>
                <td>${formatDate(record.downloaded_at)}</td>
                <td><span class="badge ${typeBadgeClass}">${typeName}</span></td>
                <td title="${identifier}">${truncate(identifier, 20)}</td>
                <td>
                    <div class="download-icons">
                        ${record.pdf_url ? `
                            <a href="${API_BASE}/download.php?format=pdf&pdf_url=${encodeURIComponent(record.pdf_url)}&uuid=${encodeURIComponent(record.uuid || 'doc')}&save_history=0" 
                               class="download-btn pdf" title="PDF" target="_blank">📄</a>
                        ` : ''}
                        ${record.xml_url ? `
                            <a href="${API_BASE}/download.php?format=xml&xml_url=${encodeURIComponent(record.xml_url)}&uuid=${encodeURIComponent(record.uuid || 'doc')}&save_history=0" 
                               class="download-btn xml" title="XML" target="_blank">📋</a>
                        ` : ''}
                    </div>
                </td>
            </tr>
        `;
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

// Filter history by date
async function filterHistory() {
    const dateFrom = document.getElementById('filterDateFrom').value;
    const dateTo = document.getElementById('filterDateTo').value;

    if (!dateFrom || !dateTo) {
        showAlert('Selecciona ambas fechas', 'warning');
        return;
    }

    try {
        const response = await fetch(`${API_BASE}/history.php?date_from=${dateFrom}&date_to=${dateTo}`);
        const result = await response.json();

        if (result.success) {
            renderHistoryTable(result.data);

            if (result.count > 0) {
                document.getElementById('batchDownloadBtn').style.display = 'inline-flex';
            } else {
                document.getElementById('batchDownloadBtn').style.display = 'none';
            }
        }

    } catch (error) {
        showAlert('Error al filtrar historial', 'error');
    }
}

// Batch download filtered records
function batchDownload() {
    const dateFrom = document.getElementById('filterDateFrom').value;
    const dateTo = document.getElementById('filterDateTo').value;

    if (!dateFrom || !dateTo) {
        showAlert('Selecciona ambas fechas primero', 'warning');
        return;
    }

    window.open(`${API_BASE}/batch-download.php?date_from=${dateFrom}&date_to=${dateTo}`, '_blank');
}

// Utility functions
function getTypeName(type) {
    const types = {
        1: 'Factura',
        2: 'Nómina',
        3: 'Retención'
    };
    return types[type] || 'Desconocido';
}

function getTypeBadgeClass(type) {
    const classes = {
        1: 'badge-invoice',
        2: 'badge-payroll',
        3: 'badge-retention'
    };
    return classes[type] || 'badge-invoice';
}

function formatDate(dateStr) {
    if (!dateStr) return 'N/A';
    const date = new Date(dateStr);
    return date.toLocaleDateString('es-MX', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function truncate(str, length) {
    if (!str) return '';
    return str.length > length ? str.substring(0, length) + '...' : str;
}

function showLoading(show) {
    document.getElementById('loadingOverlay').classList.toggle('active', show);
}

function showAlert(message, type = 'info') {
    const container = document.getElementById('alertContainer');
    const alertEl = document.createElement('div');
    alertEl.className = `alert alert-${type} fade-in`;
    alertEl.textContent = message;

    container.innerHTML = '';
    container.appendChild(alertEl);

    // Auto-hide after 5 seconds
    setTimeout(() => {
        alertEl.style.opacity = '0';
        setTimeout(() => alertEl.remove(), 300);
    }, 5000);
}
