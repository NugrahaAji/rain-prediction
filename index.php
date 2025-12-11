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
                        <span class="stat-badge bg-purple-500 text-white">12 Rules</span>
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
                    <h3 class="text-white text-opacity-80 text-sm mb-3">Parameter Fuzzy (Membership)</h3>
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
                            <span id="paramRendah" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span>μ CH Tinggi:</span>
                            <span id="paramTinggi" class="font-mono bg-white bg-opacity-20 px-2 py-1 rounded text-xs">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white bg-opacity-20 rounded-xl p-6 mb-6">
                <h3 class="text-white font-semibold mb-4">Aturan Inferensi Fuzzy Tsukamoto (12 Rules)</h3>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-3 text-white text-xs">
                    <!-- Rule 1 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R1: Kemarau + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁ =</span>
                            <span id="rule1alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁ =</span>
                            <span id="rule1z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 2 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R2: Kemarau + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₂ =</span>
                            <span id="rule2alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₂ =</span>
                            <span id="rule2z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 3 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R3: Kemarau + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₃ =</span>
                            <span id="rule3alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₃ =</span>
                            <span id="rule3z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 4 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R4: Kemarau + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₄ =</span>
                            <span id="rule4alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₄ =</span>
                            <span id="rule4z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 5 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R5: Peralihan + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₅ =</span>
                            <span id="rule5alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₅ =</span>
                            <span id="rule5z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 6 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R6: Peralihan + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₆ =</span>
                            <span id="rule6alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₆ =</span>
                            <span id="rule6z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 7 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R7: Peralihan + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₇ =</span>
                            <span id="rule7alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₇ =</span>
                            <span id="rule7z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 8 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R8: Peralihan + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₈ =</span>
                            <span id="rule8alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₈ =</span>
                            <span id="rule8z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 9 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R9: Hujan + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₉ =</span>
                            <span id="rule9alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₉ =</span>
                            <span id="rule9z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 10 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R10: Hujan + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₀ =</span>
                            <span id="rule10alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₀ =</span>
                            <span id="rule10z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 11 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R11: Hujan + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₁ =</span>
                            <span id="rule11alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₁ =</span>
                            <span id="rule11z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 12 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R12: Hujan + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₂ =</span>
                            <span id="rule12alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₂ =</span>
                            <span id="rule12z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 13 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R13: Kemarau + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₃ =</span>
                            <span id="rule13alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₃ =</span>
                            <span id="rule13z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 14 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R14: Kemarau + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₄ =</span>
                            <span id="rule14alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₄ =</span>
                            <span id="rule14z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 15 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R15: Kemarau + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₅ =</span>
                            <span id="rule15alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₅ =</span>
                            <span id="rule15z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 16 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R16: Kemarau + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₆ =</span>
                            <span id="rule16alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₆ =</span>
                            <span id="rule16z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 17 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R17: Peralihan + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₇=</span>
                            <span id="rule17alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₇ =</span>
                            <span id="rule17z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 18 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R18: Peralihan + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₆ =</span>
                            <span id="rule18alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₆ =</span>
                            <span id="rule18z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 19 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R19: Peralihan + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₇ =</span>
                            <span id="rule19alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₇ =</span>
                            <span id="rule19z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 20 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R20: Peralihan + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₈ =</span>
                            <span id="rule20alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₈ =</span>
                            <span id="rule20z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 21 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R21: Hujan + Tahun Awal + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₉ =</span>
                            <span id="rule21alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₉ =</span>
                            <span id="rule21z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 22 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R22: Hujan + Tahun Awal + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₀ =</span>
                            <span id="rule22alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₀ =</span>
                            <span id="rule22z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 23 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R23: Hujan + Tahun Akhir + CH Rendah</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₁ =</span>
                            <span id="rule23alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₁ =</span>
                            <span id="rule23z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                    <!-- Rule 24 -->
                    <div class="bg-white bg-opacity-10 p-2.5 rounded-lg">
                        <p class="text-opacity-80 text-white mb-1 text-[10px]">R24: Hujan + Tahun Akhir + CH Tinggi</p>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">α₁₂ =</span>
                            <span id="rule24alpha" class="font-mono font-bold">-</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="font-mono text-[10px]">z₁₂ =</span>
                            <span id="rule24z" class="font-mono font-bold">-</span>
                        </div>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-white border-opacity-20 text-white text-sm">
                    <div class="flex justify-between items-center">
                        <span>Defuzzifikasi (Weighted Average):</span>
                        <span id="defuzzFormula" class="font-mono text-xs">-</span>
                    </div>
                </div>
            </div>

            <div class="bg-white bg-opacity-20 rounded-xl p-6">
                <h3 class="text-white font-semibold mb-4">Visualisasi Data Historis</h3>
                <canvas id="rainfallChart"></canvas>
            </div>
        </div>
    </div>

    <script src="script/script.js"></script>
</body>
</html>
