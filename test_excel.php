<?php
echo "<h2>Test Pembacaan Excel</h2>";

echo "<h3>1. Cek File Excel:</h3>";
$filename = 'Data Curah Hujan.xlsx';
if (file_exists($filename)) {
    echo "✅ File ditemukan: " . $filename . "<br>";
    echo "📁 Ukuran: " . filesize($filename) . " bytes<br>";
} else {
    echo "❌ File tidak ditemukan<br>";
    echo "📁 Current directory: " . getcwd() . "<br>";
    echo "📄 Files in directory:<br>";
    $files = scandir('.');
    foreach ($files as $file) {
        echo "- " . $file . "<br>";
    }
    exit;
}

echo "<h3>2. Cek Composer Vendor:</h3>";
if (file_exists('vendor/autoload.php')) {
    echo "✅ Vendor ditemukan<br>";
    require_once 'vendor/autoload.php';
} else {
    echo "❌ Vendor tidak ditemukan. Jalankan: composer install<br>";
    exit;
}

echo "<h3>3. Cek PhpSpreadsheet:</h3>";
if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
    echo "✅ PhpSpreadsheet loaded<br>";
} else {
    echo "❌ PhpSpreadsheet tidak ditemukan<br>";
    exit;
}

echo "<h3>4. Membaca Excel:</h3>";
try {
    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filename);
    $worksheet = $spreadsheet->getActiveSheet();
    $highestRow = $worksheet->getHighestRow();
    $highestColumn = $worksheet->getHighestColumn();

    echo "✅ Excel berhasil dibuka<br>";
    echo "📊 Total rows: " . $highestRow . "<br>";
    echo "📊 Highest column: " . $highestColumn . "<br><br>";

    echo "<h3>5. Sample Data (5 baris pertama):</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Row</th><th>Bulan (A)</th><th>Tahun (B)</th><th>Curah Hujan (C)</th></tr>";

    for ($row = 1; $row <= min(8, $highestRow); $row++) {
        $bulan = $worksheet->getCell('A' . $row)->getValue();
        $tahun = $worksheet->getCell('B' . $row)->getValue();
        $curah = $worksheet->getCell('C' . $row)->getValue();

        echo "<tr>";
        echo "<td>" . $row . "</td>";
        echo "<td>" . ($bulan ?? 'null') . "</td>";
        echo "<td>" . ($tahun ?? 'null') . "</td>";
        echo "<td>" . ($curah ?? 'null') . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<h3>6. Proses Data dari Row 4:</h3>";
    $data = [];
    $processedRows = 0;

    for ($row = 4; $row <= $highestRow; $row++) {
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
            $processedRows++;
        }
    }

    echo "✅ Data berhasil diproses<br>";
    echo "📊 Total rows processed: " . $processedRows . "<br><br>";

    echo "<h3>7. Hasil Data per Tahun:</h3>";
    echo "<pre>";
    print_r($data);
    echo "</pre>";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
}
?>
