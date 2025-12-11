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
                'avg' => ($this->minRainfall + $this->maxRainfall) / 2,
                'min' => $this->minRainfall,
                'max' => $this->maxRainfall,
                'trend' => 0,
                'years_used' => []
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
        if ($bulan <= 3) {
            $x = 1;
            $y = 0;
        } elseif ($bulan >= 10) {   
            $x = 0;
            $y = 1;
        } else {
            $x = (10 - $bulan) / (10 - 3);
            $y = ($bulan - 3) / (10 - 3);
        }

        $avgRainfall = $historicalData['avg'];
        $threshold = ($this->minRainfall + $this->maxRainfall) / 2;

        if ($avgRainfall <= $this->minRainfall) {
            $a = 1;
        } elseif ($avgRainfall >= $threshold) {
            $a = 0;
        } else {
            $a = ($threshold - $avgRainfall) / ($threshold - $this->minRainfall);
        }

        if ($avgRainfall <= $threshold) {
            $b = 0;
        } elseif ($avgRainfall >= $this->maxRainfall) {
            $b = 1;
        } else {
            $b = ($avgRainfall - $threshold) / ($this->maxRainfall - $threshold);
        }

        $trendFactor = 0;

        if ($historicalData['trend'] > 0) {
            $trendFactor = min($historicalData['trend'] / 50, 0.2);
            $b = min($b + $trendFactor, 1);
            $a = max($a - $trendFactor, 0);
        } elseif ($historicalData['trend'] < 0) {
            $trendFactor = min(abs($historicalData['trend']) / 50, 0.2);
            $a = min($a + $trendFactor, 1);
            $b = max($b - $trendFactor, 0);
        }

        return [
            'x' => round($x, 4),
            'y' => round($y, 4),
            'a' => round($a, 4),
            'b' => round($b, 4),
            'trendFactor' => round($trendFactor, 4)
        ];
    }

    private function inference($membership, $historicalData) {
        $x = $membership['x'];
        $y = $membership['y'];
        $a = $membership['a'];
        $b = $membership['b'];

        $ar1 = min($x, $a);
        $zr1 = $this->tsukamoto($ar1, $historicalData['avg'], $this->maxRainfall, true);

        $ar2 = min($x, $b);
        $zr2 = $this->tsukamoto($ar2, $historicalData['avg'], $this->maxRainfall, true);

        $ar3 = min($y, $a);
        $zr3 = $this->tsukamoto($ar3, $historicalData['avg'], $this->minRainfall, false);

        $ar4 = min($y, $b);
        $zr4 = $this->tsukamoto($ar4, $historicalData['avg'], $this->maxRainfall, false);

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
        $alpha = max(0, min(1, $alpha));

        if ($alpha == 0) {
            return $zBase;
        } elseif ($alpha == 1) {
            return $zTarget;
        } else {
            if ($increasing) {
                return $zBase + ($alpha * ($zTarget - $zBase));
            } else {
                return $zBase - ($alpha * ($zBase - $zTarget));
            }
        }
    }

    private function defuzzification($rules) {
        $sumAlpha = $rules['ar1'] + $rules['ar2'] + $rules['ar3'] + $rules['ar4'];

        if ($sumAlpha == 0) {
            return ($this->minRainfall + $this->maxRainfall) / 2;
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
        if ($prediction <= 100) return 'Curah Hujan Rendah';
        elseif ($prediction >= 101 && $prediction <= 300) return 'Curah Hujan Sedang';
        elseif ($prediction >= 301 && $prediction <= 500) return 'Curah Hujan Tinggi';
        else return 'Curah Hujan Sangat Tinggi';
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
