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
        $membership = $this->fuzzification($bulan, $tahun, $historicalData);
        $rules = $this->inference($membership, $historicalData);
        $prediction = $this->defuzzification($rules);
        $category = $this->categorize($prediction);

        // Calculate sum of alphas for verification
        $sumAlpha = 0;
        for ($i = 1; $i <= 24; $i++) {
            $sumAlpha += $rules["ar$i"];
        }

        return [
            'prediction' => round($prediction, 2),
            'category' => $category,
            'historical' => $historicalData,
            'membership' => $membership,
            'rules' => $rules,
            'sumAlpha' => round($sumAlpha, 4),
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

    private function fuzzification($bulan, $tahun, $historicalData) {
        // =====================================================================
        // VARIABEL INPUT 1: BULAN (3 Membership: Kemarau, Peralihan, Hujan)
        // =====================================================================

        // Membership Kemarau - Puncak Juni-Agustus (bulan 6-8)
        if ($bulan >= 6 && $bulan <= 8) {
            $kemarau = 1.0;
        } elseif ($bulan >= 4 && $bulan < 6) {
            $kemarau = ($bulan - 4) / (6 - 4);
        } elseif ($bulan > 8 && $bulan <= 10) {
            $kemarau = (10 - $bulan) / (10 - 8);
        } else {
            $kemarau = 0.0;
        }

        // Membership Hujan - Puncak Desember-Februari (bulan 12, 1, 2)
        if ($bulan == 12 || $bulan == 1 || $bulan == 2) {
            $hujan = 1.0;
        } elseif ($bulan == 11) {
            $hujan = ($bulan - 10) / (12 - 10);
        } elseif ($bulan == 3) {
            $hujan = (4 - $bulan) / (4 - 2);
        } else {
            $hujan = 0.0;
        }

        // Membership Peralihan - Puncak April-Mei dan Oktober-November
        if ($bulan >= 4 && $bulan <= 5) {
            $peralihan = 1.0;
        } elseif ($bulan >= 10 && $bulan <= 11) {
            $peralihan = 1.0;
        } elseif ($bulan == 3) {
            $peralihan = ($bulan - 2) / (4 - 2);
        } elseif ($bulan == 6) {
            $peralihan = (7 - $bulan) / (7 - 5);
        } elseif ($bulan == 9) {
            $peralihan = ($bulan - 8) / (10 - 8);
        } elseif ($bulan == 12) {
            $peralihan = (13 - $bulan) / (13 - 11);
        } else {
            $peralihan = 0.0;
        }

        // =====================================================================
        // VARIABEL INPUT 2: TAHUN (Tahun Awal vs Tahun Akhir)
        // =====================================================================
        $yearRange = $this->maxYear - $this->minYear;
        $midYear = $this->minYear + ($yearRange / 2);

        // Membership Tahun Awal
        if ($tahun <= $midYear) {
            $tahunAwal = 1.0;
        } elseif ($tahun >= $this->maxYear) {
            $tahunAwal = 0.0;
        } else {
            $tahunAwal = ($this->maxYear - $tahun) / ($this->maxYear - $midYear);
        }

        // Membership Tahun Akhir
        if ($tahun >= $midYear) {
            $tahunAkhir = 1.0;
        } elseif ($tahun <= $this->minYear) {
            $tahunAkhir = 0.0;
        } else {
            $tahunAkhir = ($tahun - $this->minYear) / ($midYear - $this->minYear);
        }

        // =====================================================================
        // VARIABEL INPUT 3: CURAH HUJAN HISTORIS (4 Membership Functions)
        // =====================================================================
        $avgRainfall = $historicalData['avg'];

        // Threshold values for 4 categories
        $threshold1 = 100;  // Rendah-Sedang boundary
        $threshold2 = 200;  // Sedang midpoint
        $threshold3 = 300;  // Sedang-Tinggi boundary
        $threshold4 = 400;  // Tinggi-Sangat Tinggi boundary

        // Membership CH Rendah (Trapezoidal: fully 1 until 100, decreases to 0 at 200)
        if ($avgRainfall <= $threshold1) {
            $chRendah = 1.0;
        } elseif ($avgRainfall >= $threshold2) {
            $chRendah = 0.0;
        } else {
            $chRendah = ($threshold2 - $avgRainfall) / ($threshold2 - $threshold1);
        }

        // Membership CH Sedang (Triangular: 0 at 100, peaks at 200, 0 at 300)
        if ($avgRainfall <= $threshold1) {
            $chSedang = 0.0;
        } elseif ($avgRainfall > $threshold1 && $avgRainfall <= $threshold2) {
            $chSedang = ($avgRainfall - $threshold1) / ($threshold2 - $threshold1);
        } elseif ($avgRainfall > $threshold2 && $avgRainfall < $threshold3) {
            $chSedang = ($threshold3 - $avgRainfall) / ($threshold3 - $threshold2);
        } else {
            $chSedang = 0.0;
        }

        // Membership CH Tinggi (Triangular: 0 at 200, peaks at 300, 0 at 400)
        if ($avgRainfall <= $threshold2) {
            $chTinggi = 0.0;
        } elseif ($avgRainfall > $threshold2 && $avgRainfall <= $threshold3) {
            $chTinggi = ($avgRainfall - $threshold2) / ($threshold3 - $threshold2);
        } elseif ($avgRainfall > $threshold3 && $avgRainfall < $threshold4) {
            $chTinggi = ($threshold4 - $avgRainfall) / ($threshold4 - $threshold3);
        } else {
            $chTinggi = 0.0;
        }

        // Membership CH Sangat Tinggi (Trapezoidal: 0 at 300, increases to 1 at 400 and beyond)
        if ($avgRainfall <= $threshold3) {
            $chSangatTinggi = 0.0;
        } elseif ($avgRainfall >= $threshold4) {
            $chSangatTinggi = 1.0;
        } else {
            $chSangatTinggi = ($avgRainfall - $threshold3) / ($threshold4 - $threshold3);
        }

        // Adjustment berdasarkan trend
        $trendFactor = 0;
        if (!empty($historicalData['values']) && count($historicalData['values']) >= 2) {
            $trend = $historicalData['trend'];
            $trendFactor = min(abs($trend) / 100, 0.1);

            if ($trend > 0) {
                // Positive trend: increase higher memberships
                $chSangatTinggi = min($chSangatTinggi + $trendFactor, 1.0);
                $chTinggi = min($chTinggi + $trendFactor * 0.5, 1.0);
                $chRendah = max($chRendah - $trendFactor, 0.0);
            } elseif ($trend < 0) {
                // Negative trend: increase lower memberships
                $chRendah = min($chRendah + $trendFactor, 1.0);
                $chSedang = min($chSedang + $trendFactor * 0.5, 1.0);
                $chSangatTinggi = max($chSangatTinggi - $trendFactor, 0.0);
            }
        }

        return [
            'kemarau' => round($kemarau, 4),
            'peralihan' => round($peralihan, 4),
            'hujan' => round($hujan, 4),
            'tahunAwal' => round($tahunAwal, 4),
            'tahunAkhir' => round($tahunAkhir, 4),
            'chRendah' => round($chRendah, 4),
            'chSedang' => round($chSedang, 4),
            'chTinggi' => round($chTinggi, 4),
            'chSangatTinggi' => round($chSangatTinggi, 4),
            'trendFactor' => round($trendFactor, 4)
        ];
    }

    private function inference($membership, $historicalData) {
        $kemarau = $membership['kemarau'];
        $peralihan = $membership['peralihan'];
        $hujan = $membership['hujan'];
        $tahunAwal = $membership['tahunAwal'];
        $tahunAkhir = $membership['tahunAkhir'];
        $chRendah = $membership['chRendah'];
        $chSedang = $membership['chSedang'];
        $chTinggi = $membership['chTinggi'];
        $chSangatTinggi = $membership['chSangatTinggi'];

        $avgRainfall = $historicalData['avg'];

        // =====================================================================
        // ATURAN FUZZY (24 RULES) - 3 Musim x 2 Tahun x 4 CH Historis
        // =====================================================================

        // KEMARAU + TAHUN AWAL (Rules 1-4)
        $ar1 = min($kemarau, $tahunAwal, $chRendah);
        $zr1 = $this->tsukamoto($ar1, $avgRainfall, 40, false);

        $ar2 = min($kemarau, $tahunAwal, $chSedang);
        $zr2 = $this->tsukamoto($ar2, $avgRainfall, 100, true);

        $ar3 = min($kemarau, $tahunAwal, $chTinggi);
        $zr3 = $this->tsukamoto($ar3, $avgRainfall, 140, true);

        $ar4 = min($kemarau, $tahunAwal, $chSangatTinggi);
        $zr4 = $this->tsukamoto($ar4, $avgRainfall, 180, true);

        // KEMARAU + TAHUN AKHIR (Rules 5-8)
        $ar5 = min($kemarau, $tahunAkhir, $chRendah);
        $zr5 = $this->tsukamoto($ar5, $avgRainfall, 60, false);

        $ar6 = min($kemarau, $tahunAkhir, $chSedang);
        $zr6 = $this->tsukamoto($ar6, $avgRainfall, 120, true);

        $ar7 = min($kemarau, $tahunAkhir, $chTinggi);
        $zr7 = $this->tsukamoto($ar7, $avgRainfall, 170, true);

        $ar8 = min($kemarau, $tahunAkhir, $chSangatTinggi);
        $zr8 = $this->tsukamoto($ar8, $avgRainfall, 210, true);

        // PERALIHAN + TAHUN AWAL (Rules 9-12)
        $ar9 = min($peralihan, $tahunAwal, $chRendah);
        $zr9 = $this->tsukamoto($ar9, $avgRainfall, 130, true);

        $ar10 = min($peralihan, $tahunAwal, $chSedang);
        $zr10 = $this->tsukamoto($ar10, $avgRainfall, 200, true);

        $ar11 = min($peralihan, $tahunAwal, $chTinggi);
        $zr11 = $this->tsukamoto($ar11, $avgRainfall, 270, true);

        $ar12 = min($peralihan, $tahunAwal, $chSangatTinggi);
        $zr12 = $this->tsukamoto($ar12, $avgRainfall, 330, true);

        // PERALIHAN + TAHUN AKHIR (Rules 13-16)
        $ar13 = min($peralihan, $tahunAkhir, $chRendah);
        $zr13 = $this->tsukamoto($ar13, $avgRainfall, 160, true);

        $ar14 = min($peralihan, $tahunAkhir, $chSedang);
        $zr14 = $this->tsukamoto($ar14, $avgRainfall, 230, true);

        $ar15 = min($peralihan, $tahunAkhir, $chTinggi);
        $zr15 = $this->tsukamoto($ar15, $avgRainfall, 300, true);

        $ar16 = min($peralihan, $tahunAkhir, $chSangatTinggi);
        $zr16 = $this->tsukamoto($ar16, $avgRainfall, 370, true);

        // HUJAN + TAHUN AWAL (Rules 17-20)
        $ar17 = min($hujan, $tahunAwal, $chRendah);
        $zr17 = $this->tsukamoto($ar17, $avgRainfall, 200, true);

        $ar18 = min($hujan, $tahunAwal, $chSedang);
        $zr18 = $this->tsukamoto($ar18, $avgRainfall, 280, true);

        $ar19 = min($hujan, $tahunAwal, $chTinggi);
        $zr19 = $this->tsukamoto($ar19, $avgRainfall, 370, true);

        $ar20 = min($hujan, $tahunAwal, $chSangatTinggi);
        $zr20 = $this->tsukamoto($ar20, $avgRainfall, 450, true);

        // HUJAN + TAHUN AKHIR (Rules 21-24)
        $ar21 = min($hujan, $tahunAkhir, $chRendah);
        $zr21 = $this->tsukamoto($ar21, $avgRainfall, 230, true);

        $ar22 = min($hujan, $tahunAkhir, $chSedang);
        $zr22 = $this->tsukamoto($ar22, $avgRainfall, 320, true);

        $ar23 = min($hujan, $tahunAkhir, $chTinggi);
        $zr23 = $this->tsukamoto($ar23, $avgRainfall, 410, true);

        $ar24 = min($hujan, $tahunAkhir, $chSangatTinggi);
        $zr24 = $this->tsukamoto($ar24, $avgRainfall, 500, true);

        return [
            'ar1' => round($ar1, 4), 'zr1' => round($zr1, 2),
            'ar2' => round($ar2, 4), 'zr2' => round($zr2, 2),
            'ar3' => round($ar3, 4), 'zr3' => round($zr3, 2),
            'ar4' => round($ar4, 4), 'zr4' => round($zr4, 2),
            'ar5' => round($ar5, 4), 'zr5' => round($zr5, 2),
            'ar6' => round($ar6, 4), 'zr6' => round($zr6, 2),
            'ar7' => round($ar7, 4), 'zr7' => round($zr7, 2),
            'ar8' => round($ar8, 4), 'zr8' => round($zr8, 2),
            'ar9' => round($ar9, 4), 'zr9' => round($zr9, 2),
            'ar10' => round($ar10, 4), 'zr10' => round($zr10, 2),
            'ar11' => round($ar11, 4), 'zr11' => round($zr11, 2),
            'ar12' => round($ar12, 4), 'zr12' => round($zr12, 2),
            'ar13' => round($ar13, 4), 'zr13' => round($zr13, 2),
            'ar14' => round($ar14, 4), 'zr14' => round($zr14, 2),
            'ar15' => round($ar15, 4), 'zr15' => round($zr15, 2),
            'ar16' => round($ar16, 4), 'zr16' => round($zr16, 2),
            'ar17' => round($ar17, 4), 'zr17' => round($zr17, 2),
            'ar18' => round($ar18, 4), 'zr18' => round($zr18, 2),
            'ar19' => round($ar19, 4), 'zr19' => round($zr19, 2),
            'ar20' => round($ar20, 4), 'zr20' => round($zr20, 2),
            'ar21' => round($ar21, 4), 'zr21' => round($zr21, 2),
            'ar22' => round($ar22, 4), 'zr22' => round($zr22, 2),
            'ar23' => round($ar23, 4), 'zr23' => round($zr23, 2),
            'ar24' => round($ar24, 4), 'zr24' => round($zr24, 2)
        ];
    }

    private function tsukamoto($alpha, $zBase, $zTarget, $increasing) {
        $alpha = max(0, min(1, $alpha));

        if ($alpha == 0) {
            return $zBase;
        } elseif ($alpha == 1) {
            return $zTarget;
        } else {
            if ($increasing) {
                return $zBase + ($alpha * ($zTarget - $zBase));
            } else {
                return $zTarget + ((1 - $alpha) * ($zBase - $zTarget));
            }
        }
    }

    private function defuzzification($rules) {
        $sumAlpha = 0;
        $sumWeighted = 0;

        // Sum all 24 rules
        for ($i = 1; $i <= 24; $i++) {
            $sumAlpha += $rules["ar$i"];
            $sumWeighted += ($rules["ar$i"] * $rules["zr$i"]);
        }

        if ($sumAlpha == 0) {
            return 150; // Default value if no rules fire
        }

        return $sumWeighted / $sumAlpha;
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
