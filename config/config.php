<?php
/**
 * Configuration loader
 * Loads environment variables from .env file and defines application constants
 */

// Prevent direct access
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

/**
 * Load environment variables from .env file
 */
function loadEnv($path)
{
    if (!file_exists($path)) {
        throw new Exception("Environment file not found: $path. Please copy .env.example to .env and configure your credentials.");
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse key=value
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Remove quotes if present
            if (preg_match('/^["\'](.*)["\']\s*$/', $value, $matches)) {
                $value = $matches[1];
            }

            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Load environment variables
$envPath = APP_ROOT . '/.env';
if (!file_exists($envPath)) {
    $envPath = APP_ROOT . '/tecamachalco.env';
}
loadEnv($envPath);

// Define configuration constants
define('PAC_WSDL_URL', getenv('PAC_WSDL_URL') ?: 'https://cfdi360.com/webservice');
define('PAC_USERNAME', getenv('PAC_USERNAME'));
define('PAC_PASSWORD', getenv('PAC_PASSWORD'));
define('PAC_NAMESPACE', getenv('PAC_NAMESPACE') ?: 'namespace');
define('API_KEY', getenv('API_KEY') ?: '');

// Validate required credentials
if (empty(PAC_USERNAME) || empty(PAC_PASSWORD)) {
    throw new Exception("PAC credentials not configured. Please set PAC_USERNAME and PAC_PASSWORD in .env file.");
}

// Data storage paths
define('DATA_DIR', APP_ROOT . '/data');
define('DOWNLOADS_FILE', DATA_DIR . '/downloads.json');

// Ensure data directory exists
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}

// Document types
define('DOC_TYPE_INVOICE', 1);
define('DOC_TYPE_PAYROLL', 2);
define('DOC_TYPE_RETENTION', 3);

$DOC_TYPES = [
    DOC_TYPE_INVOICE => 'Factura',
    DOC_TYPE_PAYROLL => 'Nómina',
    DOC_TYPE_RETENTION => 'Retención'
];