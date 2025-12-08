<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$bulan = isset($_POST['bulan']) ? intval($_POST['bulan']) : 0;
$tahun = isset($_POST['tahun']) ? intval($_POST['tahun']) : 0;

if ($bulan < 1 || $bulan > 12 || $tahun < 2000) {
    echo json_encode(['success' => false, 'message' => 'Input tidak valid']);
    exit;
}

if (!file_exists('vendor/autoload.php')) {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak ditemukan. Jalankan: composer install']);
    exit;
}

require_once 'vendor/autoload.php';
require_once 'fuzzy_engine.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

try {
    $filename = 'Data Curah Hujan.xlsx';

    if (!file_exists($filename)) {
        echo json_encode(['success' => false, 'message' => 'File tidak ditemukan']);
        exit;
    }

    $spreadsheet = IOFactory::load($filename);
    $worksheet = $spreadsheet->getActiveSheet();
    $highestRow = $worksheet->getHighestRow();

    $data = [];

    for ($row = 4; $row <= $highestRow; $row++) {
        $bulanData = $worksheet->getCell('A' . $row)->getValue();
        $tahunData = $worksheet->getCell('B' . $row)->getValue();
        $curahHujan = $worksheet->getCell('C' . $row)->getValue();

        if (empty($bulanData) || empty($tahunData) || $curahHujan === null) {
            continue;
        }

        $tahunData = intval($tahunData);
        $bulanData = intval($bulanData);

        if (!isset($data[$tahunData])) {
            $data[$tahunData] = array_fill(0, 12, 0);
        }

        if ($bulanData >= 1 && $bulanData <= 12) {
            $data[$tahunData][$bulanData - 1] = floatval($curahHujan);
        }
    }

    foreach ($data as $year => $months) {
        $data[$year] = array_values($months);
    }

    if (empty($data)) {
        echo json_encode(['success' => false, 'message' => 'Tidak ada data yang terbaca dari Excel']);
        exit;
    }

    $fuzzyEngine = new FuzzyEngine($data);
    $result = $fuzzyEngine->predict($bulan, $tahun);

    echo json_encode([
        'success' => true,
        'prediction' => $result['prediction'],
        'category' => $result['category'],
        'membership' => $result['membership'],
        'rules' => $result['rules'],
        'sumAlpha' => $result['sumAlpha']
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
