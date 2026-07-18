<?php
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

class ChunkReadFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    private $startRow = 0;
    private $endRow = 0;

    public function __construct($startRow, $endRow)
    {
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        if ($row >= $this->startRow && $row <= $this->endRow) {
            return true;
        }
        return false;
    }
}

ini_set('memory_limit', '2048M');

function peekExcel($file, $limit = 10) {
    echo "\n--- Peeking into $file ---\n";
    if (!file_exists($file)) {
        echo "File NOT FOUND\n";
        return;
    }
    try {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $reader->setReadFilter(new ChunkReadFilter(1, $limit));
        $spreadsheet = $reader->load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $idx = 0;
        foreach ($worksheet->getRowIterator() as $row) {
            $idx++;
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowData = [];
            foreach ($cellIterator as $cell) {
                $rowData[] = $cell->getValue();
            }
            echo "Row $idx: " . implode(" | ", array_map(function($v) { return substr((string)$v, 0, 30); }, $rowData)) . "\n";
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

peekExcel('ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx', 10);
peekExcel('ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx', 10);
