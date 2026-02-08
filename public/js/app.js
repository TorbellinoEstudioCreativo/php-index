/**
 * PAC Invoice Recovery - Frontend Application
 * Version 2.0 - Premium UI
 */

const API_BASE = '../api';

// State
let currentResult = null;
let searchMethod = 'uuid';
let documentType = 1;

// DOM Ready
document.addEventListener('DOMContentLoaded', () => {
    initializeApp();
});

function initializeApp() {
    // Navigation
    initNavigation();

    // Search Methods (UUID vs Data)
    initSearchMethodTabs();

    // Document Type Logic (Radio buttons)
    initDocumentTypeInputs();

    // Form Submission
    const form = document.getElementById('searchForm');
    if (form) form.addEventListener('submit', handleSearch);

    // Initial Data Load
    loadStats();

    // Mobile Menu
    initMobileMenu();

    // Date inputs default
    const today = new Date().toISOString().split('T')[0];
    const dateFrom = document.getElementById('filterDateFrom');
    const dateTo = document.getElementById('filterDateTo');
    if (dateFrom) dateFrom.value = today;
    if (dateTo) dateTo.value = today;
}

// Navigation Logic (SPA behavior)
function initNavigation() {
    const navItems = document.querySelectorAll('.nav-item');

    navItems.forEach(item => {
        item.addEventListener('click', (e) => {
            e.preventDefault();

            // Update active state in nav
            navItems.forEach(nav => nav.classList.remove('active'));
            item.classList.add('active');

            // Show target section
            const targetId = item.dataset.target;
            document.querySelectorAll('.app-section').forEach(section => {
                section.classList.remove('active');
            });

            const targetSection = document.getElementById(targetId);
            if (targetSection) {
                targetSection.classList.add('active');
            }

            // Specific actions when entering sections
            if (targetId === 'history-section') {
                loadHistory(); // Reload history when entering tab
            }
        });
    });
}

// Mobile Menu Toggle
function initMobileMenu() {
    const toggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.sidebar');

    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            sidebar.style.display = sidebar.style.display === 'flex' ? 'none' : 'flex';
            sidebar.style.position = 'fixed';
            sidebar.style.top = '0';
            sidebar.style.left = '0';
            sidebar.style.height = '100%';
            sidebar.style.zIndex = '1000';
            sidebar.style.width = '80%';
        });
    }
}

// Search Method Tabs
function initSearchMethodTabs() {
    const tabs = document.querySelectorAll('.tab-btn');

    tabs.forEach(tab => {
        tab.addEventListener('click', (e) => {
            e.preventDefault(); // Prevent form submit if inside form

            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            searchMethod = tab.dataset.method;

            // Show appropriate fields
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });

            const targetContent = document.getElementById(searchMethod === 'uuid' ? 'uuidFields' : 'dataFields');
            if (targetContent) {
                targetContent.classList.add('active');
            }
        });
    });
}

// Document Type Inputs (Radio buttons)
function initDocumentTypeInputs() {
    const radios = document.querySelectorAll('input[name="docType"]');
    radios.forEach(radio => {
        radio.addEventListener('change', (e) => {
            documentType = parseInt(e.target.value);
        });
    });
}

// Stats Loading
async function loadStats() {
    try {
        const response = await fetch(`${API_BASE}/history.php?stats=1`);
        const result = await response.json();

        if (result.success && result.data) {
            animateValue('statTotal', 0, result.data.total, 1000);
            animateValue('statToday', 0, result.data.today, 1000);
            animateValue('statWeek', 0, result.data.this_week, 1000);
        }
    } catch (error) {
        console.error('Failed to load stats', error);
    }
}

// Number animation
function animateValue(id, start, end, duration) {
    const obj = document.getElementById(id);
    if (!obj) return;

    let startTimestamp = null;
    const step = (timestamp) => {
        if (!startTimestamp) startTimestamp = timestamp;
        const progress = Math.min((timestamp - startTimestamp) / duration, 1);
        obj.innerHTML = Math.floor(progress * (end - start) + start);
        if (progress < 1) {
            window.requestAnimationFrame(step);
        }
    };
    window.requestAnimationFrame(step);
}

// Search Handler
async function handleSearch(e) {
    e.preventDefault();
    showLoading(true);

    try {
        const payload = {
            method: searchMethod,
            type: documentType
        };

        // Validation & Data collection
        if (searchMethod === 'uuid') {
            const uuidVal = document.getElementById('uuid').value.trim();
            if (!uuidVal) throw new Error('Por favor ingresa un UUID válido.');
            payload.uuid = uuidVal;
        } else {
            payload.rfc = document.getElementById('rfc').value.trim();
            payload.name = document.getElementById('name').value.trim();
            payload.serie = document.getElementById('serie').value.trim();
            payload.folio = document.getElementById('folio').value.trim();
            payload.total = document.getElementById('total').value.trim();
            payload.date = document.getElementById('date').value;

            const hasData = Object.values(payload).some(val => val && val !== searchMethod && val !== documentType);
            if (!hasData) throw new Error('Ingresa al menos un dato para buscar.');
        }

        // API Call
        const response = await fetch(`${API_BASE}/search.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.success) {
            currentResult = result.data;
            renderResult(result.data);
            showToast('Documento encontrado exitosamente', 'success');
            loadStats(); // Update stats
        } else {
            throw new Error(result.error || 'No se encontró el documento.');
        }

    } catch (error) {
        showToast(error.message, 'error');
        document.getElementById('resultContainer').classList.add('hidden');
    } finally {
        showLoading(false);
    }
}

// Render Search Result
function renderResult(data) {
    const container = document.getElementById('resultContainer');
    const typeName = getTypeName(data.type);

    container.innerHTML = `
        <div class="result-card-item">
            <div class="result-header">
                <div class="result-title">
                    <h3>${data.uuid || 'Documento sin UUID'}</h3>
                    <span class="badge ${getTypeBadgeClass(data.type)}">${typeName}</span>
                </div>
                <div class="result-actions">
                    ${data.pdf_url ? `
                        <button class="btn btn-secondary btn-sm" onclick="downloadFile('pdf')">
                            <i class="ri-file-pdf-line"></i> PDF
                        </button>
                    ` : ''}
                    ${data.xml_url ? `
                        <button class="btn btn-secondary btn-sm" onclick="downloadFile('xml')">
                            <i class="ri-file-code-line"></i> XML
                        </button>
                    ` : ''}
                </div>
            </div>
            
            <div class="grid-3">
                <div class="stat-info">
                    <span class="stat-label">Fecha Timbrado</span>
                    <span class="text-primary">${data.timestamp ? formatDate(data.timestamp) : 'N/A'}</span>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Estado PDF</span>
                    <span class="${data.pdf_url ? 'text-success' : 'text-muted'}">
                        <i class="${data.pdf_url ? 'ri-checkbox-circle-line' : 'ri-close-circle-line'}"></i>
                        ${data.pdf_url ? 'Disponible' : 'No disponible'}
                    </span>
                </div>
                <div class="stat-info">
                    <span class="stat-label">Estado XML</span>
                    <span class="${data.xml_url ? 'text-success' : 'text-muted'}">
                        <i class="${data.xml_url ? 'ri-checkbox-circle-line' : 'ri-close-circle-line'}"></i>
                        ${data.xml_url ? 'Disponible' : 'No disponible'}
                    </span>
                </div>
            </div>
            
            ${data.pdf_url && data.xml_url ? `
                <div style="margin-top: 1.5rem; text-align: center;">
                    <button class="btn btn-primary btn-block" onclick="downloadFile('zip')">
                        <i class="ri-folder-zip-line"></i> Descargar Todo (ZIP)
                    </button>
                </div>
            ` : ''}
        </div>
    `;

    container.classList.remove('hidden');
}

// Download Trigger
function downloadFile(format) {
    if (!currentResult) return;

    const params = new URLSearchParams({
        format: format,
        uuid: currentResult.uuid || 'doc',
        type: currentResult.type || 1,
        save_history: 1
    });

    if (currentResult.pdf_url) params.append('pdf_url', currentResult.pdf_url);
    if (currentResult.xml_url) params.append('xml_url', currentResult.xml_url);

    // Add extra metadata if available
    const rfc = document.getElementById('rfc');
    if (rfc && rfc.value) params.append('rfc', rfc.value);

    window.open(`${API_BASE}/download.php?${params.toString()}`, '_blank');

    // Refresh history after delay
    setTimeout(loadHistory, 1500);
}

// Load History
async function loadHistory() {
    const table = document.getElementById('historyTable');
    if (!table) return;

    table.innerHTML = '<tr><td colspan="4" style="text-align:center;">Cargando historial...</td></tr>';

    try {
        const response = await fetch(`${API_BASE}/history.php`);
        const result = await response.json();

        if (result.success && result.data.length > 0) {
            let html = `
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Identificador</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
            `;

            result.data.slice(0, 20).forEach(item => {
                html += `
                    <tr>
                        <td>${formatDate(item.downloaded_at)}</td>
                        <td><span class="badge ${getTypeBadgeClass(item.type)}">${getTypeName(item.type)}</span></td>
                        <td style="font-family: monospace; font-size: 0.85rem;">
                            ${item.uuid || item.rfc || 'Sin identificador'}
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                ${item.pdf_url ? `<a href="${API_BASE}/download.php?format=pdf&pdf_url=${encodeURIComponent(item.pdf_url)}&save_history=0" target="_blank" class="btn-icon-sm" title="PDF">📄</a>` : ''}
                                ${item.xml_url ? `<a href="${API_BASE}/download.php?format=xml&xml_url=${encodeURIComponent(item.xml_url)}&save_history=0" target="_blank" class="btn-icon-sm" title="XML">📋</a>` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            });

            html += '</tbody>';
            table.innerHTML = html;
        } else {
            table.innerHTML = `
                <tr>
                    <td colspan="4" style="text-align:center; padding: 2rem;">
                        <i class="ri-inbox-archive-line" style="font-size: 2rem; color: var(--text-muted);"></i>
                        <p>No hay descargas registradas aún.</p>
                    </td>
                </tr>
            `;
        }
    } catch (e) {
        table.innerHTML = '<tr><td colspan="4" style="text-align:center; color: var(--danger);">Error al cargar historial</td></tr>';
    }
}

// Helpers
function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;

    const icon = type === 'success' ? 'ri-checkbox-circle-line' :
        type === 'error' ? 'ri-error-warning-line' : 'ri-information-line';

    toast.innerHTML = `
        <i class="${icon} toast-icon"></i>
        <span>${message}</span>
    `;

    container.appendChild(toast);

    // Remove after 4s
    setTimeout(() => {
        toast.classList.add('slide-out');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

function showLoading(show) {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        if (show) overlay.classList.add('active');
        else overlay.classList.remove('active');
    }
}

function getTypeName(type) {
    const types = { 1: 'Factura', 2: 'Nómina', 3: 'Retención' };
    return types[type] || 'Doc';
}

function getTypeBadgeClass(type) {
    const classes = { 1: 'badge-invoice', 2: 'badge-payroll', 3: 'badge-retention' };
    return classes[type] || 'badge-invoice';
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleString('es-MX', {
        month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
}
