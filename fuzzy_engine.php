<?php

class FuzzyEngine {
    private $data;
    private $minYear;
    private $maxYear;
    private $minRainfall;
    private $maxRainfall;

    public function __construct($data) {
        $this->data = $data;
        $this->calculateParameters();
    }

    private function calculateParameters() {
        $years = array_keys($this->data);
        $this->minYear = min($years);
        $this->maxYear = max($years);

        $allValues = [];
        foreach ($this->data as $yearData) {
            $allValues = array_merge($allValues, array_filter($yearData, function($v) {
                return $v !== null && $v !== '' && is_numeric($v);
            }));
        }

        if (empty($allValues)) {
            throw new Exception("Data curah hujan tidak valid atau kosong");
        }

        $this->minRainfall = min($allValues);
        $this->maxRainfall = max($allValues);
    }

    public function predict($bulan, $tahun) {
        if ($bulan < 1 || $bulan > 12) {
            throw new Exception("Bulan harus antara 1-12");
        }

        $historicalData = $this->getHistoricalData($bulan, $tahun);
        $membership = $this->fuzzification($bulan, $historicalData);
        $rules = $this->inference($membership, $historicalData);
        $prediction = $this->defuzzification($rules);
        $category = $this->categorize($prediction);

        return [
            'prediction' => round($prediction, 2),
            'category' => $category,
            'historical' => $historicalData,
            'membership' => $membership,
            'rules' => $rules,
            'sumAlpha' => $rules['ar1'] + $rules['ar2'] + $rules['ar3'] + $rules['ar4'],
            'details' => [
                'minRainfall' => $this->minRainfall,
                'maxRainfall' => $this->maxRainfall,
                'minYear' => $this->minYear,
                'maxYear' => $this->maxYear,
                'dataYearsUsed' => $historicalData['years_used']
            ]
        ];
    }

    private function getHistoricalData($bulan, $tahun) {
        $historicalValues = [];
        $yearsUsed = [];
        $yearsToCheck = 5;

        for ($y = $tahun - 1; $y >= $tahun - $yearsToCheck && $y >= $this->minYear; $y--) {
            if (isset($this->data[$y]) && isset($this->data[$y][$bulan - 1])) {
                $value = $this->data[$y][$bulan - 1];
                if (is_numeric($value)) {
                    $historicalValues[] = $value;
                    $yearsUsed[] = $y;
                }
            }
        }

        if (empty($historicalValues)) {
            foreach ($this->data as $year => $monthlyData) {
                if (isset($monthlyData[$bulan - 1]) && is_numeric($monthlyData[$bulan - 1])) {
                    $historicalValues[] = $monthlyData[$bulan - 1];
                    $yearsUsed[] = $year;
                }
            }
        }

        if (empty($historicalValues)) {
            return [
                'avg' => 150,
                'min' => $this->minRainfall,
                'max' => $this->maxRainfall,
                'trend' => 0,
                'years_used' => [],
                'values' => []
            ];
        }

        $avg = array_sum($historicalValues) / count($historicalValues);
        $min = min($historicalValues);
        $max = max($historicalValues);
        $trend = $this->calculateTrend($historicalValues);

        return [
            'avg' => round($avg, 2),
            'min' => round($min, 2),
            'max' => round($max, 2),
            'trend' => round($trend, 2),
            'years_used' => $yearsUsed,
            'values' => $historicalValues
        ];
    }

    private function calculateTrend($data) {
        if (count($data) < 2) {
            return 0;
        }

        $totalChange = 0;
        for ($i = 1; $i < count($data); $i++) {
            $totalChange += ($data[$i] - $data[$i - 1]);
        }

        return $totalChange / (count($data) - 1);
    }

    private function fuzzification($bulan, $historicalData) {
        // =====================================================================
        // VARIABEL INPUT 1: BULAN (Seasonality)
        // =====================================================================
        // Musim Kemarau: Puncak Mei-September (bulan 5-9)
        // Musim Hujan: Puncak November-Maret (bulan 11-3)

        // Membership Kemarau (Kering/Dry) - Kurva Segitiga
        if ($bulan >= 5 && $bulan <= 7) {
            // Puncak kemarau (Mei-Juli)
            $kering = 1.0;
        } elseif ($bulan >= 3 && $bulan < 5) {
            // Naik dari Maret ke Mei
            $kering = ($bulan - 3) / (5 - 3);
        } elseif ($bulan > 7 && $bulan <= 9) {
            // Turun dari Juli ke September
            $kering = (9 - $bulan) / (9 - 7);
        } else {
            // Bukan musim kemarau
            $kering = 0.0;
        }

        // Membership Hujan (Basah/Wet) - Kurva Segitiga
        if ($bulan >= 11 || $bulan <= 1) {
            // Puncak hujan (November-Januari)
            $basah = 1.0;
        } elseif ($bulan >= 9 && $bulan < 11) {
            // Naik dari September ke November
            $basah = ($bulan - 9) / (11 - 9);
        } elseif ($bulan > 1 && $bulan <= 3) {
            // Turun dari Januari ke Maret
            $basah = (3 - $bulan) / (3 - 1);
        } else {
            // Bukan musim hujan
            $basah = 0.0;
        }

        // =====================================================================
        // VARIABEL INPUT 2: CURAH HUJAN HISTORIS
        // =====================================================================
        $avgRainfall = $historicalData['avg'];

        // Threshold berdasarkan kategori BMKG
        $lowThreshold = 100;   // Batas Rendah
        $highThreshold = 300;  // Batas Tinggi

        // Membership CH Rendah - Kurva Linear Turun
        if ($avgRainfall <= $lowThreshold) {
            $rendah = 1.0;
        } elseif ($avgRainfall >= $highThreshold) {
            $rendah = 0.0;
        } else {
            $rendah = ($highThreshold - $avgRainfall) / ($highThreshold - $lowThreshold);
        }

        // Membership CH Tinggi - Kurva Linear Naik
        if ($avgRainfall <= $lowThreshold) {
            $tinggi = 0.0;
        } elseif ($avgRainfall >= $highThreshold) {
            $tinggi = 1.0;
        } else {
            $tinggi = ($avgRainfall - $lowThreshold) / ($highThreshold - $lowThreshold);
        }

        // Adjustmen berdasarkan trend
        $trendFactor = 0;
        if (!empty($historicalData['values']) && count($historicalData['values']) >= 2) {
            $trend = $historicalData['trend'];
            $trendFactor = min(abs($trend) / 100, 0.15);

            if ($trend > 0) {
                $tinggi = min($tinggi + $trendFactor, 1.0);
                $rendah = max($rendah - $trendFactor, 0.0);
            } elseif ($trend < 0) {
                $rendah = min($rendah + $trendFactor, 1.0);
                $tinggi = max($tinggi - $trendFactor, 0.0);
            }
        }

        return [
            'kering' => round($kering, 4),    // Membership Musim Kemarau
            'basah' => round($basah, 4),      // Membership Musim Hujan
            'rendah' => round($rendah, 4),    // Membership CH Rendah
            'tinggi' => round($tinggi, 4),    // Membership CH Tinggi
            'trendFactor' => round($trendFactor, 4)
        ];
    }

    private function inference($membership, $historicalData) {
        $kering = $membership['kering'];  // Musim Kemarau
        $basah = $membership['basah'];    // Musim Hujan
        $rendah = $membership['rendah'];  // CH Rendah
        $tinggi = $membership['tinggi'];  // CH Tinggi

        $avgRainfall = $historicalData['avg'];

        // =====================================================================
        // ATURAN FUZZY (4 RULES) - Operator MIN
        // =====================================================================

        // RULE 1: Jika Musim KEMARAU DAN CH Historis RENDAH
        //         MAKA Prediksi CH SANGAT RENDAH
        $ar1 = min($kering, $rendah);
        $zr1 = $this->tsukamoto($ar1, $avgRainfall, 50, false);

        // RULE 2: Jika Musim KEMARAU DAN CH Historis TINGGI
        //         MAKA Prediksi CH SEDANG
        $ar2 = min($kering, $tinggi);
        $zr2 = $this->tsukamoto($ar2, $avgRainfall, 150, true);

        // RULE 3: Jika Musim HUJAN DAN CH Historis RENDAH
        //         MAKA Prediksi CH SEDANG
        $ar3 = min($basah, $rendah);
        $zr3 = $this->tsukamoto($ar3, $avgRainfall, 200, true);

        // RULE 4: Jika Musim HUJAN DAN CH Historis TINGGI
        //         MAKA Prediksi CH TINGGI
        $ar4 = min($basah, $tinggi);
        $zr4 = $this->tsukamoto($ar4, $avgRainfall, 400, true);

        return [
            'ar1' => round($ar1, 4),
            'zr1' => round($zr1, 2),
            'ar2' => round($ar2, 4),
            'zr2' => round($zr2, 2),
            'ar3' => round($ar3, 4),
            'zr3' => round($zr3, 2),
            'ar4' => round($ar4, 4),
            'zr4' => round($zr4, 2)
        ];
    }

    private function tsukamoto($alpha, $zBase, $zTarget, $increasing) {
        // Batasi alpha antara 0 dan 1
        $alpha = max(0, min(1, $alpha));

        if ($alpha == 0) {
            return $zBase;
        } elseif ($alpha == 1) {
            return $zTarget;
        } else {
            if ($increasing) {
                // Fungsi linear naik: z = zBase + alpha * (zTarget - zBase)
                return $zBase + ($alpha * ($zTarget - $zBase));
            } else {
                // Fungsi linear turun: z = zTarget + (1-alpha) * (zBase - zTarget)
                return $zTarget + ((1 - $alpha) * ($zBase - $zTarget));
            }
        }
    }

    private function defuzzification($rules) {
        // Metode Rata-rata Terbobot (Weighted Average)
        // Formula: Z = Σ(αi × zi) / Σ(αi)

        $sumAlpha = $rules['ar1'] + $rules['ar2'] + $rules['ar3'] + $rules['ar4'];

        if ($sumAlpha == 0) {
            // Jika semua alfa = 0, return nilai default
            return 150;
        }

        $zakhir = (
            ($rules['ar1'] * $rules['zr1']) +
            ($rules['ar2'] * $rules['zr2']) +
            ($rules['ar3'] * $rules['zr3']) +
            ($rules['ar4'] * $rules['zr4'])
        ) / $sumAlpha;

        return $zakhir;
    }

    private function categorize($prediction) {
        if ($prediction <= 100) {
            return 'Curah Hujan Rendah';
        } elseif ($prediction > 100 && $prediction <= 300) {
            return 'Curah Hujan Sedang';
        } elseif ($prediction > 300 && $prediction <= 500) {
            return 'Curah Hujan Tinggi';
        } else {
            return 'Curah Hujan Sangat Tinggi';
        }
    }

    public function getParameters() {
        return [
            'minYear' => $this->minYear,
            'maxYear' => $this->maxYear,
            'minRainfall' => $this->minRainfall,
            'maxRainfall' => $this->maxRainfall
        ];
    }
}

?>
