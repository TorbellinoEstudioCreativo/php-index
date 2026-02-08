<?php
/**
 * PAC SOAP Client for CFDI360
 * Handles all communication with the PAC webservice
 */

require_once dirname(__DIR__) . '/config/config.php';

/**
 * Login object for SOAP header authentication
 */
class LoginObject
{
    /** @var string */
    public $userName;
    /** @var string */
    public $password;

    public function __construct($username, $password)
    {
        $this->userName = $username;
        $this->password = $password;
    }
}

/**
 * PAC Client class for CFDI360 webservice
 */
class PacClient
{
    private $client;
    private $lastRequest;
    private $lastResponse;

    // Content field order for building request string
    const FIELD_UUID = 0;
    const FIELD_SERIE = 1;
    const FIELD_FOLIO = 2;
    const FIELD_RFC = 3;
    const FIELD_NAME = 4;
    const FIELD_TOTAL = 5;
    const FIELD_DATE = 6;

    /**
     * Initialize the SOAP client with credentials from config
     */
    public function __construct()
    {
        try {
            $this->client = new SoapClient(PAC_WSDL_URL, [
                'trace' => true,
                'exceptions' => true,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'connection_timeout' => 30,
                'default_socket_timeout' => 60
            ]);

            $header = new LoginObject(PAC_USERNAME, PAC_PASSWORD);
            $soapHeader = new SoapHeader(PAC_NAMESPACE, 'Auth', $header);
            $this->client->__setSoapHeaders([$soapHeader]);
        }
        catch (Exception $e) {
            throw new Exception("Failed to initialize SOAP client: " . $e->getMessage());
        }
    }

    /**
     * Build content string for SOAP request
     * Format: UUID|#|SERIE|#|FOLIO|#|RFC|#|NAME|#|TOTAL|#|DATE|##|
     */
    private function buildContentString($params)
    {
        $fields = [
            $params['uuid'] ?? '',
            $params['serie'] ?? '',
            $params['folio'] ?? '',
            $params['rfc'] ?? '',
            $params['name'] ?? '',
            $params['total'] ?? '',
            $params['date'] ?? ''
        ];

        return implode('|#|', $fields) . '|##|';
    }

    /**
     * Search by UUID
     * 
     * @param string $uuid The document UUID
     * @param int $type Document type (1=Invoice, 2=Payroll, 3=Retention)
     * @return array Parsed response with PDF and XML URLs
     */
    public function searchByUUID($uuid, $type = DOC_TYPE_INVOICE)
    {
        $content = $this->buildContentString(['uuid' => $uuid]);
        return $this->downloadContent($content, $type);
    }

    /**
     * Search by data fields
     * 
     * @param array $params Search parameters (rfc, name, serie, folio, total, date)
     * @param int $type Document type (1=Invoice, 2=Payroll, 3=Retention)
     * @return array Parsed response with PDF and XML URLs
     */
    public function searchByData($params, $type = DOC_TYPE_INVOICE)
    {
        $content = $this->buildContentString($params);
        return $this->downloadContent($content, $type);
    }

    /**
     * Call the downloadContent SOAP method
     * 
     * @param string $content The formatted content string
     * @param int $type Document type
     * @return array Parsed response
     */
    private function downloadContent($content, $type)
    {
        try {
            $response = $this->client->downloadContent($content, $type);
            $this->lastRequest = $this->client->__getLastRequest();
            $this->lastResponse = $this->client->__getLastResponse();

            return $this->parseResponse($this->lastResponse);
        }
        catch (SoapFault $e) {
            $this->lastRequest = $this->client->__getLastRequest();
            $this->lastResponse = $this->client->__getLastResponse();

            throw new Exception("SOAP Error: " . $e->getMessage());
        }
    }

    /**
     * Parse SOAP response to extract document URLs
     * This method is flexible to handle different response formats
     * 
     * @param string $xmlResponse Raw XML response
     * @return array Parsed data
     */
    private function parseResponse($xmlResponse)
    {
        if (empty($xmlResponse)) {
            throw new Exception("Empty response from PAC");
        }

        $result = [
            'success' => false,
            'uuid' => null,
            'pdf_url' => null,
            'xml_url' => null,
            'raw_response' => $xmlResponse,
            'error' => null
        ];

        try {
            // Remove SOAP envelope namespaces for easier parsing
            $cleanXml = preg_replace('/(<\/?)(\w+):([^>]*>)/', '$1$2_$3', $xmlResponse);
            $xml = @simplexml_load_string($cleanXml);

            if ($xml === false) {
                $result['error'] = 'Failed to parse XML response';
                return $result;
            }

            // Convert to string for regex extraction as fallback
            $responseStr = (string)$xmlResponse;

            // Try to find URLs in the response using common patterns
            // Pattern 1: Look for URL tags
            if (preg_match('/<pdf[^>]*>([^<]+)<\/pdf>/i', $responseStr, $matches)) {
                $result['pdf_url'] = trim($matches[1]);
            }
            if (preg_match('/<xml[^>]*>([^<]+)<\/xml>/i', $responseStr, $matches)) {
                $result['xml_url'] = trim($matches[1]);
            }

            // Pattern 2: Look for URLs with pdf/xml in the path
            if (!$result['pdf_url'] && preg_match('/https?:\/\/[^\s<>"]+\.pdf/i', $responseStr, $matches)) {
                $result['pdf_url'] = $matches[0];
            }
            if (!$result['xml_url'] && preg_match('/https?:\/\/[^\s<>"]+\.xml/i', $responseStr, $matches)) {
                $result['xml_url'] = $matches[0];
            }

            // Pattern 3: Look for generic URLs that might be the files
            if (!$result['pdf_url'] || !$result['xml_url']) {
                preg_match_all('/https?:\/\/[^\s<>"]+/i', $responseStr, $urlMatches);
                foreach ($urlMatches[0] as $url) {
                    if (!$result['pdf_url'] && (stripos($url, 'pdf') !== false || stripos($url, 'acuse') !== false)) {
                        $result['pdf_url'] = $url;
                    }
                    if (!$result['xml_url'] && stripos($url, 'xml') !== false) {
                        $result['xml_url'] = $url;
                    }
                }
            }

            // Try to extract UUID
            if (preg_match('/[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}/i', $responseStr, $matches)) {
                $result['uuid'] = strtoupper($matches[0]);
            }

            // Check for error messages in response
            if (preg_match('/<error[^>]*>([^<]+)<\/error>/i', $responseStr, $matches)) {
                $result['error'] = trim($matches[1]);
            }
            if (preg_match('/<message[^>]*>([^<]+)<\/message>/i', $responseStr, $matches)) {
                if (stripos($matches[1], 'error') !== false || stripos($matches[1], 'no encontr') !== false) {
                    $result['error'] = trim($matches[1]);
                }
            }

            // Determine success
            $result['success'] = ($result['pdf_url'] || $result['xml_url']) && !$result['error'];

        }
        catch (Exception $e) {
            $result['error'] = 'Parse error: ' . $e->getMessage();
        }

        return $result;
    }

    /**
     * Get the last SOAP request
     */
    public function getLastRequest()
    {
        return $this->lastRequest;
    }

    /**
     * Get the last SOAP response
     */
    public function getLastResponse()
    {
        return $this->lastResponse;
    }
}