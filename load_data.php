<?php
header('Content-Type: application/json');

$filename = 'Data Curah Hujan.xlsx';

if (!file_exists($filename)) {
    echo json_encode([
        'success' => false,
        'message' => 'File tidak ditemukan: ' . $filename . ' di ' . getcwd()
    ]);
    exit;
}

if (!file_exists('vendor/autoload.php')) {
    echo json_encode([
        'success' => false,
        'message' => 'Vendor tidak ditemukan. Jalankan: composer install'
    ]);
    exit;
}

require_once 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

try {
    $spreadsheet = IOFactory::load($filename);
    $worksheet = $spreadsheet->getActiveSheet();
    $highestRow = $worksheet->getHighestRow();

    $data = [];
    $debugInfo = [];

    for ($row = 2; $row <= $highestRow; $row++) {
        $bulan = $worksheet->getCell('A' . $row)->getValue();
        $tahun = $worksheet->getCell('B' . $row)->getValue();
        $curahHujan = $worksheet->getCell('C' . $row)->getValue();

        if (empty($bulan) || empty($tahun) || $curahHujan === null) {
            continue;
        }

        $tahun = intval($tahun);
        $bulan = intval($bulan);

        if (!isset($data[$tahun])) {
            $data[$tahun] = array_fill(0, 12, 0);
        }

        if ($bulan >= 1 && $bulan <= 12) {
            $data[$tahun][$bulan - 1] = floatval($curahHujan);
        }
    }

    foreach ($data as $year => $months) {
        $data[$year] = array_values($months);
    }

    if (empty($data)) {
        echo json_encode([
            'success' => false,
            'message' => 'Tidak ada data yang terbaca. Cek format Excel (row mulai dari 4, kolom A=Bulan, B=Tahun, C=Curah Hujan)'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'data' => $data,
        'filename' => basename($filename),
        'totalRows' => $highestRow - 3
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
