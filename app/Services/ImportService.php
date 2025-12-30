<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class ImportService
{
    /**
     * Parse uploaded file (CSV or Excel) and return array of rows
     * 
     * @param UploadedFile $file
     * @return array
     */
    public static function parseFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        
        try {
            if (in_array($extension, ['csv', 'txt'])) {
                return self::parseCsv($file);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                return self::parseExcel($file);
            } else {
                throw new \Exception("Format file tidak didukung. Gunakan CSV atau Excel.");
            }
        } catch (\Exception $e) {
            Log::error('ImportService parseFile error', [
                'file' => $file->getClientOriginalName(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Parse CSV file
     * 
     * @param UploadedFile $file
     * @return array
     */
    protected static function parseCsv(UploadedFile $file): array
    {
        $rows = [];
        $handle = fopen($file->getRealPath(), 'r');
        
        if ($handle === false) {
            throw new \Exception("Tidak dapat membaca file CSV.");
        }

        // Read header row
        $header = fgetcsv($handle);
        
        if ($header === false) {
            fclose($handle);
            throw new \Exception("File CSV kosong atau tidak valid.");
        }

        // Clean header - remove BOM if present and trim whitespace
        $header = array_map(function($col) {
            $col = trim($col);
            // Remove BOM (Byte Order Mark) if present
            $col = preg_replace('/^\xEF\xBB\xBF/', '', $col);
            return $col;
        }, $header);

        // Read data rows
        $rowNumber = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $rowNumber++;
            
            // Skip empty rows
            if (empty(array_filter($data))) {
                continue;
            }

            // Combine header with data
            $row = [];
            foreach ($header as $index => $key) {
                // Handle cases where data row has fewer columns than header
                $row[$key] = isset($data[$index]) ? trim($data[$index]) : '';
            }
            
            $rows[] = $row;
        }

        fclose($handle);
        return $rows;
    }

    /**
     * Parse Excel file (XLSX/XLS)
     * 
     * @param UploadedFile $file
     * @return array
     */
    protected static function parseExcel(UploadedFile $file): array
    {
        // Check if PhpSpreadsheet is available
        if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            // Fallback: try to read as CSV if it's actually a CSV file renamed as XLSX
            // Or throw an error asking user to install PhpSpreadsheet
            throw new \Exception(
                "Library PhpSpreadsheet tidak tersedia. " .
                "Silakan install dengan: composer require phpoffice/phpspreadsheet " .
                "atau gunakan format CSV."
            );
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = [];
            
            // Get header row
            $header = [];
            $highestColumn = $worksheet->getHighestColumn();
            $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
            
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $cellValue = $worksheet->getCellByColumnAndRow($col, 1)->getValue();
                $header[] = trim($cellValue ?? '');
            }

            // Remove BOM if present
            if (!empty($header[0])) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }

            // Get data rows
            $highestRow = $worksheet->getHighestRow();
            for ($row = 2; $row <= $highestRow; $row++) {
                $rowData = [];
                $isEmpty = true;
                
                for ($col = 1; $col <= $highestColumnIndex; $col++) {
                    $cellValue = $worksheet->getCellByColumnAndRow($col, $row)->getValue();
                    $rowData[$header[$col - 1] ?? ''] = trim($cellValue ?? '');
                    
                    if (!empty($cellValue)) {
                        $isEmpty = false;
                    }
                }
                
                // Skip empty rows
                if (!$isEmpty) {
                    $rows[] = $rowData;
                }
            }
            
            return $rows;
        } catch (\Exception $e) {
            throw new \Exception("Error membaca file Excel: " . $e->getMessage());
        }
    }
}
