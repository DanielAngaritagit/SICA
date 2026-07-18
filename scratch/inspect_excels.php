<?php
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$files = [
    'ARCHIVOS/2610_Formato horarios permanencia_Diigenciado.xlsx',
    'ARCHIVOS/HORARIOS PERSONAL ADMINISTRATIVO.xlsx'
];

class MyReadFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
    public function readCell($columnAddress, $row, $worksheetName = '')
    {
        if ($row <= 10) {
            return true;
        }
        return false;
    }
}

$filter = new MyReadFilter();

foreach ($files as $file) {
    echo "--- File: $file ---\n";
    try {
        $reader = IOFactory::createReaderForFile(__DIR__ . '/' . $file);
        $reader->setReadFilter($filter);
        $spreadsheet = $reader->load(__DIR__ . '/' . $file);
        $sheet = $spreadsheet->getActiveSheet();
        
        $count = 0;
        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $rowData = [];
            foreach ($cellIterator as $cell) {
                $rowData[] = $cell->getValue();
            }
            print_r($rowData);
            $count++;
            if ($count >= 10) break;
        }
    } catch (Exception $e) {
        echo "Error loading $file: " . $e->getMessage() . "\n";
    }
}

