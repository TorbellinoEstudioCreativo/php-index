<?php
/**
 * API Endpoint: Search documents
 * 
 * POST /api/search.php
 * 
 * Request body:
 * {
 *   "method": "uuid" | "data",
 *   "type": 1 | 2 | 3,
 *   "uuid": "string",
 *   "rfc": "string",
 *   "name": "string",
 *   "serie": "string",
 *   "folio": "string",
 *   "total": "string",
 *   "date": "YYYY-MM-DD"
 * }
 */

require_once dirname(__DIR__) . '/src/PacClient.php';
require_once dirname(__DIR__) . '/src/DownloadHistory.php';
require_once dirname(__DIR__) . '/src/helpers.php';

// Handle CORS
handleCors();

// Validate API key for external requests
validateApiKey();

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed. Use POST.', 405);
}

// Get request body
$body = getJsonBody();

// Validate required fields
$method = $body['method'] ?? 'uuid';
$type = (int)($body['type'] ?? 1);

if (!in_array($type, [1, 2, 3])) {
    jsonError('Invalid document type. Use 1 (Invoice), 2 (Payroll), or 3 (Retention).');
}

try {
    $client = new PacClient();

    if ($method === 'uuid') {
        // Search by UUID
        $uuid = $body['uuid'] ?? '';
        if (empty($uuid)) {
            jsonError('UUID is required for UUID search method.');
        }

        $result = $client->searchByUUID($uuid, $type);
    }
    else {
        // Search by data fields
        $params = [
            'rfc' => $body['rfc'] ?? '',
            'name' => $body['name'] ?? '',
            'serie' => $body['serie'] ?? '',
            'folio' => $body['folio'] ?? '',
            'total' => $body['total'] ?? '',
            'date' => $body['date'] ?? ''
        ];

        // At least one parameter is required
        $hasParam = false;
        foreach ($params as $value) {
            if (!empty($value)) {
                $hasParam = true;
                break;
            }
        }

        if (!$hasParam) {
            jsonError('At least one search parameter is required (rfc, name, serie, folio, total, or date).');
        }

        $result = $client->searchByData($params, $type);
    }

    // Build response
    $response = [
        'success' => $result['success'],
        'data' => [
            'uuid' => $result['uuid'],
            'pdf_url' => $result['pdf_url'],
            'xml_url' => $result['xml_url'],
            'type' => $type,
            'type_name' => getDocTypeName($type),
            'timestamp' => date('Y-m-d\TH:i:s')
        ]
    ];

    if (!$result['success']) {
        $response['error'] = $result['error'] ?? 'Document not found or error in response';

        // Include debug info in development
        if (isset($body['debug']) && $body['debug']) {
            $response['debug'] = [
                'raw_response' => $result['raw_response']
            ];
        }
    }

    jsonResponse($response, $result['success'] ? 200 : 404);

}
catch (Exception $e) {
    jsonError('Server error: ' . $e->getMessage(), 500);
}