<?php
/**
 * API Endpoint: Batch download documents as ZIP
 * 
 * POST /api/batch-download.php
 * 
 * Request body:
 * {
 *   "date_from": "YYYY-MM-DD",
 *   "date_to": "YYYY-MM-DD"
 * }
 * 
 * Or GET /api/batch-download.php?date_from=YYYY-MM-DD&date_to=YYYY-MM-DD
 */

require_once dirname(__DIR__) . '/src/DownloadHistory.php';
require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/config/config.php';

// Handle CORS
handleCors();

// Validate API key for external requests
validateApiKey();

// Get parameters from POST or GET
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = getJsonBody();
    $dateFrom = $body['date_from'] ?? '';
    $dateTo = $body['date_to'] ?? '';
}
else {
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';
}

// Default to today if no dates provided
if (empty($dateFrom)) {
    $dateFrom = date('Y-m-d');
}
if (empty($dateTo)) {
    $dateTo = date('Y-m-d');
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    jsonError('Invalid date format. Use YYYY-MM-DD.');
}

try {
    $history = new DownloadHistory();
    $records = $history->getByDateRange($dateFrom, $dateTo);

    if (empty($records)) {
        jsonError('No downloads found in the specified date range.', 404);
    }

    $files = [];
    $errors = [];

    foreach ($records as $record) {
        $uuid = sanitizeFilename($record['uuid'] ?? 'unknown');
        $typeName = sanitizeFilename($record['type_name'] ?? 'doc');

        // Try to download PDF
        if (!empty($record['pdf_url'])) {
            try {
                $pdfContent = downloadFile($record['pdf_url']);
                $files[] = [
                    'name' => "{$typeName}_{$uuid}.pdf",
                    'content' => $pdfContent
                ];
            }
            catch (Exception $e) {
                $errors[] = "Failed to download PDF for {$uuid}: " . $e->getMessage();
            }
        }

        // Try to download XML
        if (!empty($record['xml_url'])) {
            try {
                $xmlContent = downloadFile($record['xml_url']);
                $files[] = [
                    'name' => "{$typeName}_{$uuid}.xml",
                    'content' => $xmlContent
                ];
            }
            catch (Exception $e) {
                $errors[] = "Failed to download XML for {$uuid}: " . $e->getMessage();
            }
        }
    }

    if (empty($files)) {
        jsonError('Could not download any files. Errors: ' . implode('; ', $errors), 500);
    }

    // Add error log to ZIP if there were any errors
    if (!empty($errors)) {
        $files[] = [
            'name' => 'download_errors.txt',
            'content' => implode("\n", $errors)
        ];
    }

    // Create ZIP
    $zipContent = createZipFromFiles($files);
    $filename = "cfdi_batch_{$dateFrom}_to_{$dateTo}.zip";

    sendFileDownload($zipContent, $filename, 'application/zip');

}
catch (Exception $e) {
    jsonError('Batch download failed: ' . $e->getMessage(), 500);
}