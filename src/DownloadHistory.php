<?php
/**
 * Download History Manager
 * Handles storage and retrieval of download records
 */

require_once dirname(__DIR__) . '/config/config.php';

class DownloadHistory
{
    private $dataFile;

    public function __construct()
    {
        $this->dataFile = DOWNLOADS_FILE;
        $this->ensureFileExists();
    }

    /**
     * Ensure the data file exists
     */
    private function ensureFileExists()
    {
        if (!file_exists($this->dataFile)) {
            file_put_contents($this->dataFile, json_encode([]));
        }
    }

    /**
     * Load all download records
     */
    private function loadData()
    {
        $content = file_get_contents($this->dataFile);
        return json_decode($content, true) ?: [];
    }

    /**
     * Save all download records
     */
    private function saveData($data)
    {
        file_put_contents($this->dataFile, json_encode($data, JSON_PRETTY_PRINT));
    }

    /**
     * Add a new download record
     * 
     * @param array $record Download record data
     * @return string The record ID
     */
    public function add($record)
    {
        $data = $this->loadData();

        $id = uniqid('dl_', true);
        $record['id'] = $id;
        $record['downloaded_at'] = date('Y-m-d H:i:s');
        $record['downloaded_date'] = date('Y-m-d');

        $data[] = $record;
        $this->saveData($data);

        return $id;
    }

    /**
     * Get all download records
     */
    public function getAll()
    {
        return $this->loadData();
    }

    /**
     * Get download records filtered by date range
     * 
     * @param string $dateFrom Start date (Y-m-d)
     * @param string $dateTo End date (Y-m-d)
     * @return array Filtered records
     */
    public function getByDateRange($dateFrom, $dateTo)
    {
        $data = $this->loadData();

        return array_filter($data, function ($record) use ($dateFrom, $dateTo) {
            $recordDate = $record['downloaded_date'] ?? '';
            return $recordDate >= $dateFrom && $recordDate <= $dateTo;
        });
    }

    /**
     * Get a single record by ID
     */
    public function getById($id)
    {
        $data = $this->loadData();

        foreach ($data as $record) {
            if ($record['id'] === $id) {
                return $record;
            }
        }

        return null;
    }

    /**
     * Get records by UUID
     */
    public function getByUUID($uuid)
    {
        $data = $this->loadData();

        return array_filter($data, function ($record) use ($uuid) {
            return ($record['uuid'] ?? '') === $uuid;
        });
    }

    /**
     * Delete a record by ID
     */
    public function delete($id)
    {
        $data = $this->loadData();

        $data = array_filter($data, function ($record) use ($id) {
            return $record['id'] !== $id;
        });

        $this->saveData(array_values($data));
    }

    /**
     * Clear all records
     */
    public function clearAll()
    {
        $this->saveData([]);
    }

    /**
     * Get statistics
     */
    public function getStats()
    {
        $data = $this->loadData();

        $stats = [
            'total' => count($data),
            'today' => 0,
            'this_week' => 0,
            'by_type' => [
                1 => 0, // Invoice
                2 => 0, // Payroll
                3 => 0 // Retention
            ]
        ];

        $today = date('Y-m-d');
        $weekAgo = date('Y-m-d', strtotime('-7 days'));

        foreach ($data as $record) {
            $date = $record['downloaded_date'] ?? '';

            if ($date === $today) {
                $stats['today']++;
            }
            if ($date >= $weekAgo) {
                $stats['this_week']++;
            }

            $type = $record['type'] ?? 1;
            if (isset($stats['by_type'][$type])) {
                $stats['by_type'][$type]++;
            }
        }

        return $stats;
    }
}