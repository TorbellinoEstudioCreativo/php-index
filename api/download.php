<?php
/**
 * API Endpoint: Download document (PDF, XML, or ZIP)
 * 
 * GET /api/download.php?pdf_url=...&xml_url=...&format=pdf|xml|zip&uuid=...
 * 
 * Query parameters:
 * - pdf_url: URL of the PDF file
 * - xml_url: URL of the XML file
 * - format: pdf, xml, or zip
 * - uuid: Document UUID (for filename)
 * - type: Document type (1, 2, 3)
 * - save_history: 1 to save to download history
 */

require_once dirname(__DIR__) . '/src/DownloadHistory.php';
require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/config/config.php';

// Handle CORS
handleCors();

// Validate API key for external requests
validateApiKey();

// Get parameters
$pdfUrl = $_GET['pdf_url'] ?? '';
$xmlUrl = $_GET['xml_url'] ?? '';
$format = strtolower($_GET['format'] ?? 'pdf');
$uuid = $_GET['uuid'] ?? 'document';
$type = (int)($_GET['type'] ?? 1);
$saveHistory = (bool)($_GET['save_history'] ?? true);
$rfc = $_GET['rfc'] ?? '';
$name = $_GET['name'] ?? '';

// Validate format
if (!in_array($format, ['pdf', 'xml', 'zip'])) {
    jsonError('Invalid format. Use pdf, xml, or zip.');
}

// Validate URLs based on format
if ($format === 'pdf' && empty($pdfUrl)) {
    jsonError('pdf_url is required for PDF download.');
}
if ($format === 'xml' && empty($xmlUrl)) {
    jsonError('xml_url is required for XML download.');
}
if ($format === 'zip' && (empty($pdfUrl) || empty($xmlUrl))) {
    jsonError('Both pdf_url and xml_url are required for ZIP download.');
}

// Sanitize UUID for filename
$safeUuid = sanitizeFilename($uuid);

try {
    $files = [];

    // Download PDF if needed
    if (in_array($format, ['pdf', 'zip'])) {
        $pdfContent = downloadFile($pdfUrl);
        $files[] = [
            'name' => "{$safeUuid}.pdf",
            'content' => $pdfContent,
            'type' => 'application/pdf'
        ];
    }

    // Download XML if needed
    if (in_array($format, ['xml', 'zip'])) {
        $xmlContent = downloadFile($xmlUrl);
        $files[] = [
            'name' => "{$safeUuid}.xml",
            'content' => $xmlContent,
            'type' => 'application/xml'
        ];
    }

    // Save to history if requested
    if ($saveHistory) {
        $history = new DownloadHistory();
        $history->add([
            'uuid' => $uuid,
            'pdf_url' => $pdfUrl,
            'xml_url' => $xmlUrl,
            'type' => $type,
            'type_name' => getDocTypeName($type),
            'format' => $format,
            'rfc' => $rfc,
            'name' => $name
        ]);
    }

    // Send response based on format
    if ($format === 'zip') {
        $zipContent = createZipFromFiles($files);
        sendFileDownload($zipContent, "{$safeUuid}.zip", 'application/zip');
    }
    else {
        $file = $files[0];
        sendFileDownload($file['content'], $file['name'], $file['type']);
    }

}
catch (Exception $e) {
    jsonError('Download failed: ' . $e->getMessage(), 500);
}