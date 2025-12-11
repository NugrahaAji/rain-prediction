<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prediksi Curah Hujan</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style/output.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .custom-select {
            cursor: pointer;
            user-select: none;
        }

        .dropdown-enter {
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .rain-animation {
            position: absolute;
            width: 2px;
            height: 20px;
            background: linear-gradient(to bottom, rgba(255,255,255,0.8), transparent);
            animation: fall linear infinite;
        }

        @keyframes fall {
            to {
                transform: translateY(100vh);
            }
        }

        .cloud {
            position: absolute;
            animation: float 20s linear infinite;
        }

        @keyframes float {
            from {
                transform: translateX(-100%);
            }
            to {
                transform: translateX(100vw);
            }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <div id="rainContainer" class="fixed inset-0 pointer-events-none overflow-hidden"></div>
    <div id="cloudContainer" class="fixed inset-0 pointer-events-none overflow-hidden"></div>

    <div class="w-full max-w-6xl">
        <div class="glass-effect rounded-3xl shadow-2xl p-8 mb-4 relative z-10">
            <div class="text-center mb-8">
                <div class="inline-block p-4 bg-white bg-opacity-20 rounded-full mb-4">
                    <svg class="w-16 h-16 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-white mb-2">Prediksi Curah Hujan</h1>
                <p class="text-white text-opacity-80">Sistem Fuzzy Tsukamoto</p>
            </div>

            <div class="mb-6 p-4 bg-white bg-opacity-10 rounded-xl">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span class="text-white font-medium">Dataset:</span>
                        <span class="text-white text-opacity-80" id="datasetName">Jumlah Curah Hujan dan Jumlah Hari Hujan - BPS Kota Bogor</span>
                    </div>
                    <div class="flex gap-2">
                        <span class="stat-badge bg-blue-500 text-white" id="yearRange">-</span>
                        <span class="stat-badge bg-green-500 text-white" id="dataPoints">-</span>
                        <span class="stat-badge bg-purple-500 text-white">24 Rules</span>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-t border-white border-opacity-20">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                        <div class="text-white text-opacity-80">
                            <span class="block text-xs">Min Year:</span>
                            <span class="font-mono font-bold" id="minYear">-</span>
                        </div>
                        <div class="text-white text-opacity-80">
                            <span class="block text-xs">Max Year:</span>
                            <span class="font-mono font-bold" id="maxYear">-</span>
                        </div>
                        <div class="text-white text-opacity-80">
                            <span class="block text-xs">Min Rainfall:</span>
                            <span class="font-mono font-bold" id="minRain">-</span>
                        </div>
                        <div class="text-white text-opacity-80">
                            <span class="block text-xs">Max Rainfall:</span>
                            <span class="font-mono font-bold" id="maxRain">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-6 mb-6">
                <div class="space-y-2">
                    <label class="block text-white font-medium mb-2">
                        <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Bulan
                    </label>

                    <div class="relative">
                        <div id="selectButton" class="custom-select bg-white bg-opacity-20 text-white rounded-xl px-4 py-3 flex items-center justify-between hover:bg-opacity-30 transition-all">
                            <span id="selectedText">Pilih Bulan</span>
                            <svg id="dropdownIcon" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>

                        <div id="dropdown" class="hidden absolute w-full mt-2 bg-white rounded-xl shadow-xl overflow-hidden z-50 max-h-64 overflow-y-auto">
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="1">Januari</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="2">Februari</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="3">Maret</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="4">April</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="5">Mei</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="6">Juni</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="7">Juli</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="8">Agustus</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="9">September</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="10">Oktober</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="11">November</div>
                            <div class="month-option px-4 py-3 hover:bg-blue-50 cursor-pointer transition-colors" data-value="12">Desember</div>
                        </div>

                        <input type="hidden" id="bulanInput">
                    </div>
                </div>

                <div>
                    <label class="block text-white font-medium mb-2">
                        <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Tahun
                    </label>
                    <input
                        type="number"
                        id="tahunInput"
                        placeholder="Masukkan tahun (contoh: 2026)"
                        class="w-full bg-white bg-opacity-20 text-white placeholder-white placeholder-opacity-60 rounded-xl px-4 py-3 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 transition-all"
                        min="2020"
                        max="2030"
                    />
                </div>
            </div>

            <button
                id="predictBtn"
                class="w-full bg-white text-purple-600 font-bold py-3 px-6 rounded-xl hover:bg-opacity-90 transition-all transform hover:scale-[101%] shadow-lg flex items-center justify-center space-x-2"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
                <span>Prediksi Sekarang</span>
            </button>
        </div>

        <div id="resultsSection" class="hidden glass-effect rounded-3xl shadow-2xl p-8 relative fade-in">
            <h2 class="text-2xl font-bold text-white mb-6">Hasil Prediksi</h2>

            <div class="grid md:grid-cols-2 gap-6 mb-6">
                <div class="bg-white bg-opacity-20 rounded-xl p-6">
                    <h3 class="text-white text-opacity-80 text-sm mb-2">Prediksi Curah Hujan</h3>
                    <p id="resultValue" class="text-4xl font-bold text-white mb-2">0 mm</p>
                    <p id="resultCategory" class="text-lg font-semibold text-yellow-300">-</p>
                    <div class="mt-4 pt-4 border-t border-white border-opacity-20">
                        <p class="text-white text-opacity-60 text-xs mb-1">Periode Prediksi:</p>
                        <p id="periodInfo" class="text-white font-semibold">-</p>
                    </div>
                </div>

                <div class="bg-white bg-opacity-20 rounded-xl p-6">
                    <h3 class="text-white text-opacity-80 text-sm mb-3">Parameter Fuzzy (Membership Values)</h3>
                    <div class="space-y-2 text-white text-xs">
                        <div class="flex justify-between items-center">
                            <span>μ Kemarau:</span>
                            <span id="paramKemarau" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ Peralihan:</span>
                            <span id="paramPeralihan" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ Hujan:</span>
                            <span id="paramHujan" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ Tahun Awal:</span>
                            <span id="paramTahunAwal" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ Tahun Akhir:</span>
                            <span id="paramTahunAkhir" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ CH Rendah:</span>
                            <span id="paramChRendah" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ CH Sedang:</span>
                            <span id="paramChSedang" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ CH Tinggi:</span>
                            <span id="paramChTinggi" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ CH Sangat Tinggi:</span>
                            <span id="paramChSangatTinggi" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Keterangan Variabel Fuzzy -->
            <div class="bg-white bg-opacity-20 rounded-xl p-6 mb-6">
                <h3 class="text-white font-semibold mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Keterangan Variabel Input Fuzzy
                </h3>
                <div class="space-y-4 text-white text-sm">
                    <!-- Variabel 1: Bulan -->
                    <div class="bg-white bg-opacity-10 rounded-lg p-4">
                        <h4 class="font-semibold text-yellow-300 mb-2">1. Variabel BULAN (3 Membership Functions)</h4>
                        <ul class="space-y-2 text-xs ml-4">
                            <li>
                                <strong>μ Kemarau:</strong> Trapezoidal membership
                                <br/>• Puncak (μ=1): Bulan 6-8 (Juni-Agustus)
                                <br/>• Naik: μ = (bulan - 4) / 2, untuk bulan 4-6
                                <br/>• Turun: μ = (10 - bulan) / 2, untuk bulan 8-10
                            </li>
                            <li>
                                <strong>μ Peralihan:</strong> Double-peak trapezoidal
                                <br/>• Puncak (μ=1): Bulan 4-5 dan 10-11
                                <br/>• Naik dari Mar: μ = (bulan - 2) / 2
                                <br/>• Turun ke Jun: μ = (7 - bulan) / 2
                            </li>
                            <li>
                                <strong>μ Hujan:</strong> Trapezoidal membership
                                <br/>• Puncak (μ=1): Bulan 12, 1, 2 (Desember-Februari)
                                <br/>• Naik dari Nov: μ = (bulan - 10) / 2
                                <br/>• Turun ke Apr: μ = (4 - bulan) / 2
                            </li>
                        </ul>
                    </div>

                    <!-- Variabel 2: Tahun -->
                    <div class="bg-white bg-opacity-10 rounded-lg p-4">
                        <h4 class="font-semibold text-yellow-300 mb-2">2. Variabel TAHUN (2 Membership Functions)</h4>
                        <ul class="space-y-2 text-xs ml-4">
                            <li>
                                <strong>μ Tahun Awal:</strong> Trapezoidal membership
                                <br/>• midYear = minYear + (maxYear - minYear) / 2
                                <br/>• μ = 1, jika tahun ≤ midYear
                                <br/>• μ = (maxYear - tahun) / (maxYear - midYear), jika midYear < tahun < maxYear
                                <br/>• μ = 0, jika tahun ≥ maxYear
                            </li>
                            <li>
                                <strong>μ Tahun Akhir:</strong> Trapezoidal membership
                                <br/>• μ = 0, jika tahun ≤ minYear
                                <br/>• μ = (tahun - minYear) / (midYear - minYear), jika minYear < tahun < midYear
                                <br/>• μ = 1, jika tahun ≥ midYear
                            </li>
                        </ul>
                    </div>

                    <!-- Variabel 3: Curah Hujan Historis -->
                    <div class="bg-white bg-opacity-10 rounded-lg p-4">
                        <h4 class="font-semibold text-yellow-300 mb-2">3. Variabel CURAH HUJAN HISTORIS (4 Membership Functions)</h4>
                        <p class="text-xs mb-2">Threshold: T1=100mm, T2=200mm, T3=300mm, T4=400mm</p>
                        <ul class="space-y-2 text-xs ml-4">
                            <li>
                                <strong>μ CH Rendah:</strong> Trapezoidal
                                <br/>• μ = 1, jika avgRainfall ≤ 100mm
                                <br/>• μ = (200 - avgRainfall) / 100, jika 100 < avgRainfall < 200
                                <br/>• μ = 0, jika avgRainfall ≥ 200mm
                            </li>
                            <li>
                                <strong>μ CH Sedang:</strong> Triangular
                                <br/>• μ = 0, jika avgRainfall ≤ 100mm
                                <br/>• μ = (avgRainfall - 100) / 100, jika 100 < avgRainfall ≤ 200
                                <br/>• μ = (300 - avgRainfall) / 100, jika 200 < avgRainfall < 300
                                <br/>• μ = 0, jika avgRainfall ≥ 300mm
                            </li>
                            <li>
                                <strong>μ CH Tinggi:</strong> Triangular
                                <br/>• μ = 0, jika avgRainfall ≤ 200mm
                                <br/>• μ = (avgRainfall - 200) / 100, jika 200 < avgRainfall ≤ 300
                                <br/>• μ = (400 - avgRainfall) / 100, jika 300 < avgRainfall < 400
                                <br/>• μ = 0, jika avgRainfall ≥ 400mm
                            </li>
                            <li>
                                <strong>μ CH Sangat Tinggi:</strong> Trapezoidal
                                <br/>• μ = 0, jika avgRainfall ≤ 300mm
                                <br/>• μ = (avgRainfall - 300) / 100, jika 300 < avgRainfall < 400
                                <br/>• μ = 1, jika avgRainfall ≥ 400mm
                            </li>
                        </ul>
                        <p class="text-xs mt-2 italic">
                            * Dilengkapi dengan Trend Adjustment: trendFactor = min(|trend|/100, 0.1)
                        </p>
                    </div>
                </div>
            </div>

            <!-- 24 Rules Display -->
            <div class="bg-white bg-opacity-20 rounded-xl p-6 mb-6">
                <h3 class="text-white font-semibold mb-4">Aturan Inferensi Fuzzy Tsukamoto (24 Rules)</h3>
                <p class="text-white text-opacity-80 text-xs mb-4">α (alpha) = min(μ₁, μ₂, μ₃) | z = Output Tsukamoto</p>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3 text-white text-xs">
                    <!-- KEMARAU + TAHUN AWAL (Rules 1-4) -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R1: Kemarau + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁ =</span>
                            <span id="rule1alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁ =</span>
                            <span id="rule1z" class="font-mono font-bold">-</span>
                        </div>
                    </div>

                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R2: Kemarau + Tahun Awal + CH Sedang</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₂ =</span>
                            <span id="rule2alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₂ =</span>
                            <span id="rule2z" class="font-mono font-bold">-</span>
                        </div>
                    </div>

                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R3: Kemarau + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₃ =</span>
                            <span id="rule3alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₃ =</span>
                            <span id="rule3z" class="font-mono font-bold">-</span>
                        </div>
                    </div>

                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R4: Kemarau + Tahun Awal + CH Sangat Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₄ =</span>
                            <span id="rule4alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₄ =</span>
                            <span id="rule4z" class="font-mono font-bold">-</span>
                        </div>
                    </div>

                    <!-- KEMARAU + TAHUN AKHIR (Rules 5-8) -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R5: Kemarau + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₅ =</span>
                            <span id="rule5alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₅ =</span>
                            <span id="rule5z" class="font-mono font-bold">-</span>
                        </div>
                    </div>

                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R6: Kemarau + Tahun Akhir + CH Sedang</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₆ =</span>
                            <span id="rule6alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₆ =</span>
                            <span id="rule6z" class="font-mono font-bold">-</span>
                        </div>
                    </div>

                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px] font-semibold">R7: Kemarau + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₇ =</span>
                            <span id="rule7alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₇ =</span>
                            <span id="rule7z" class
