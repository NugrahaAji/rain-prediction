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
            $allValues = array_merge($allValues, $yearData);
        }

        $this->minRainfall = min($allValues);
        $this->maxRainfall = max($allValues);
    }

    public function predict($bulan, $tahun) {
        $membership = $this->fuzzification($bulan, $tahun);
        $rules = $this->inference($membership);
        $prediction = $this->defuzzification($rules);
        $category = $this->categorize($prediction);

        return [
            'prediction' => $prediction,
            'category' => $category,
            'membership' => $membership,
            'rules' => $rules,
            'sumAlpha' => $rules['ar1'] + $rules['ar2'] + $rules['ar3'] + $rules['ar4']
        ];
    }

    private function fuzzification($bulan, $tahun) {
        if ($bulan <= 2) {
            $x = 1;
        } elseif ($bulan >= 12) {
            $x = 0;
        } else {
            $x = (12 - $bulan) / (12 - 2);
        }

        if ($bulan <= 2) {
            $y = 0;
        } elseif ($bulan >= 12) {
            $y = 1;
        } else {
            $y = ($bulan - 2) / (12 - 2);
        }

        if ($tahun <= $this->minYear) {
            $a = 1;
            $b = 0;
        } elseif ($tahun >= $this->maxYear) {
            $a = 0;
            $b = 1;
        } else {
            $yearRange = $this->maxYear - $this->minYear;
            $a = ($this->maxYear - $tahun) / $yearRange;
            $b = ($tahun - $this->minYear) / $yearRange;
        }

        return ['x' => $x, 'y' => $y, 'a' => $a, 'b' => $b];
    }

    private function inference($membership) {
        $x = $membership['x'];
        $y = $membership['y'];
        $a = $membership['a'];
        $b = $membership['b'];

        $ar1 = min($x, $a);
        $zr1 = $this->tsukamoto($ar1, $this->maxRainfall, $this->minRainfall, false);

        $ar2 = min($x, $b);
        $zr2 = $this->tsukamoto($ar2, $this->minRainfall, $this->maxRainfall, true);

        $ar3 = min($y, $a);
        $zr3 = $this->tsukamoto($ar3, $this->maxRainfall, $this->minRainfall, false);

        $ar4 = min($y, $b);
        $zr4 = $this->tsukamoto($ar4, $this->minRainfall, $this->maxRainfall, true);

        return [
            'ar1' => $ar1,
            'zr1' => $zr1,
            'ar2' => $ar2,
            'zr2' => $zr2,
            'ar3' => $ar3,
            'zr3' => $zr3,
            'ar4' => $ar4,
            'zr4' => $zr4
        ];
    }

    private function tsukamoto($alpha, $zMin, $zMax, $increasing) {
        if ($alpha == 0) {
            return $increasing ? $zMin : $zMax;
        } elseif ($alpha == 1) {
            return $increasing ? $zMax : $zMin;
        } else {
            if ($increasing) {
                return $zMin + ($alpha * ($zMax - $zMin));
            } else {
                return $zMax - ($alpha * ($zMax - $zMin));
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
        $threshold = 222;
        return $prediction >= $threshold ? 'Curah Hujan Tinggi' : 'Curah Hujan Rendah';
    }
}
?>
