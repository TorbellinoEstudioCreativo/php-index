<?php
/**
 * Helper functions for the PAC Invoice Recovery System
 */

/**
 * Send JSON response and exit
 */
function jsonResponse($data, $statusCode = 200)
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send error JSON response
 */
function jsonError($message, $statusCode = 400)
{
    jsonResponse(['success' => false, 'error' => $message], $statusCode);
}

/**
 * Validate API key if configured
 */
function validateApiKey()
{
    if (empty(API_KEY)) {
        return true; // No API key configured, allow all requests
    }

    $providedKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';

    if ($providedKey !== API_KEY) {
        jsonError('Invalid or missing API key', 401);
    }

    return true;
}

/**
 * Get JSON body from POST request
 */
function getJsonBody()
{
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonError('Invalid JSON body: ' . json_last_error_msg());
    }

    return $data ?: [];
}

/**
 * Download file from URL and return its contents
 */
function downloadFile($url)
{
    $context = stream_context_create([
        'http' => [
            'timeout' => 30,
            'user_agent' => 'PAC-Invoice-Recovery/1.0'
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true
        ]
    ]);

    $content = @file_get_contents($url, false, $context);

    if ($content === false) {
        throw new Exception("Failed to download file from: $url");
    }

    return $content;
}

/**
 * Create a ZIP file from multiple files
 * 
 * @param array $files Array of ['name' => 'filename', 'content' => 'file content']
 * @return string ZIP file content
 */
function createZipFromFiles($files)
{
    $tempFile = tempnam(sys_get_temp_dir(), 'cfdi_zip_');

    $zip = new ZipArchive();
    if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new Exception("Failed to create ZIP file");
    }

    foreach ($files as $file) {
        $zip->addFromString($file['name'], $file['content']);
    }

    $zip->close();

    $content = file_get_contents($tempFile);
    unlink($tempFile);

    return $content;
}

/**
 * Send file download response
 */
function sendFileDownload($content, $filename, $contentType)
{
    header('Content-Type: ' . $contentType);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($content));
    header('Cache-Control: no-cache, must-revalidate');

    echo $content;
    exit;
}

/**
 * Format document type name
 */
function getDocTypeName($type)
{
    $types = [
        1 => 'Factura',
        2 => 'Nómina',
        3 => 'Retención'
    ];

    return $types[$type] ?? 'Desconocido';
}

/**
 * Sanitize filename
 */
function sanitizeFilename($filename)
{
    // Remove any character that isn't alphanumeric, dash, underscore, or dot
    $filename = preg_replace('/[^a-zA-Z0-9\-_\.]/', '_', $filename);
    // Remove multiple underscores
    $filename = preg_replace('/_+/', '_', $filename);
    return $filename;
}

/**
 * Handle CORS preflight requests
 */
function handleCors()
{
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}