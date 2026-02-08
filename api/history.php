<?php
/**
 * API Endpoint: Get download history
 * 
 * GET /api/history.php
 * GET /api/history.php?date_from=YYYY-MM-DD&date_to=YYYY-MM-DD
 * GET /api/history.php?stats=1
 */

require_once dirname(__DIR__) . '/src/DownloadHistory.php';
require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/config/config.php';

// Handle CORS
handleCors();

// Validate API key for external requests
validateApiKey();

try {
    $history = new DownloadHistory();

    // Check if stats requested
    if (isset($_GET['stats']) && $_GET['stats']) {
        jsonResponse([
            'success' => true,
            'data' => $history->getStats()
        ]);
    }

    // Get date filters
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo = $_GET['date_to'] ?? '';

    if (!empty($dateFrom) && !empty($dateTo)) {
        $records = $history->getByDateRange($dateFrom, $dateTo);
    }
    else {
        $records = $history->getAll();
    }

    // Sort by date descending (most recent first)
    usort($records, function ($a, $b) {
        return strcmp($b['downloaded_at'] ?? '', $a['downloaded_at'] ?? '');
    });

    jsonResponse([
        'success' => true,
        'count' => count($records),
        'data' => array_values($records)
    ]);

}
catch (Exception $e) {
    jsonError('Failed to get history: ' . $e->getMessage(), 500);
}