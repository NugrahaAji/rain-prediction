let rainfallData = {};
let minYear, maxYear, minRainfall, maxRainfall;
let chartInstance = null;

document.addEventListener('DOMContentLoaded', function() {
    loadDataFromServer();
    initializeCustomSelect();
    initializeBackgroundAnimations();

    document.getElementById('predictBtn').addEventListener('click', handlePrediction);
});

function loadDataFromServer() {
    fetch('load_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                rainfallData = data.data;
                calculateParameters();
                document.getElementById('datasetName').textContent = data.filename;
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error loading data:', error);
            alert('Gagal memuat data dari file Excel/CSV');
        });
}

function calculateParameters() {
    const years = Object.keys(rainfallData).map(Number);
    minYear = Math.min.apply(null, years);
    maxYear = Math.max.apply(null, years);

    let allValues = [];
    Object.keys(rainfallData).forEach(function(year) {
        allValues = allValues.concat(rainfallData[year]);
    });

    minRainfall = Math.min.apply(null, allValues);
    maxRainfall = Math.max.apply(null, allValues);

    document.getElementById('minYear').textContent = minYear;
    document.getElementById('maxYear').textContent = maxYear;
    document.getElementById('minRain').textContent = minRainfall.toFixed(2) + ' mm';
    document.getElementById('maxRain').textContent = maxRainfall.toFixed(2) + ' mm';

    const yearCount = years.length;
    const dataCount = allValues.length;
    document.getElementById('yearRange').textContent = yearCount + ' tahun';
    document.getElementById('dataPoints').textContent = dataCount + ' data';
}

function initializeCustomSelect() {
    const selectButton = document.getElementById('selectButton');
    const dropdown = document.getElementById('dropdown');
    const selectedText = document.getElementById('selectedText');
    const bulanInput = document.getElementById('bulanInput');
    const dropdownIcon = document.getElementById('dropdownIcon');
    const monthOptions = document.querySelectorAll('.month-option');

    selectButton.addEventListener('click', function(e) {
        e.stopPropagation();
        const isHidden = dropdown.classList.contains('hidden');

        if (isHidden) {
            dropdown.classList.remove('hidden');
            dropdownIcon.style.transform = 'rotate(180deg)';
            dropdown.classList.add('dropdown-enter');
        } else {
            dropdown.classList.add('hidden');
            dropdownIcon.style.transform = 'rotate(0deg)';
        }
    });

    monthOptions.forEach(function(option) {
        option.addEventListener('click', function(e) {
            e.stopPropagation();
            const value = option.getAttribute('data-value');
            const text = option.textContent;

            selectedText.textContent = text;
            bulanInput.value = value;
            dropdown.classList.add('hidden');
            dropdownIcon.style.transform = 'rotate(0deg)';

            monthOptions.forEach(function(opt) {
                opt.classList.remove('bg-blue-100');
            });
            option.classList.add('bg-blue-100');
        });
    });

    document.addEventListener('click', function(e) {
        if (!selectButton.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.add('hidden');
            dropdownIcon.style.transform = 'rotate(0deg)';
        }
    });
}

function handlePrediction() {
    const bulan = parseInt(document.getElementById('bulanInput').value);
    const tahun = parseInt(document.getElementById('tahunInput').value);

    console.log('Prediksi dimulai:', {bulan, tahun});

    if (!bulan || !tahun) {
        alert('Mohon pilih bulan dan masukkan tahun!');
        return;
    }

    const formData = new FormData();
    formData.append('bulan', bulan);
    formData.append('tahun', tahun);

    console.log('Mengirim request ke predict.php...');

    fetch('predict.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.text();
    })
    .then(text => {
        console.log('Response text:', text);
        try {
            const result = JSON.parse(text);
            console.log('Parsed result:', result);

            if (result.success) {
                displayResults(result, bulan, tahun);
            } else {
                console.error('Error dari server:', result.message);
                alert('Error: ' + result.message);
            }
        } catch (e) {
            console.error('JSON parse error:', e);
            console.error('Response text:', text);
            alert('Error parsing response. Cek console untuk detail.');
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert('Terjadi kesalahan saat melakukan prediksi. Cek console untuk detail.');
    });
}

function displayResults(result, bulan, tahun) {
    const monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // Display prediction result
    document.getElementById('resultValue').textContent = result.prediction.toFixed(2) + ' mm';
    document.getElementById('resultCategory').textContent = result.category;

    // Set category color
    let categoryClass = 'text-lg font-semibold ';
    if (result.category === 'Curah Hujan Rendah') {
        categoryClass += 'text-blue-300';
    } else if (result.category === 'Curah Hujan Sedang') {
        categoryClass += 'text-yellow-300';
    } else if (result.category === 'Curah Hujan Tinggi') {
        categoryClass += 'text-orange-300';
    } else if (result.category === 'Curah Hujan Sangat Tinggi') {
        categoryClass += 'text-red-300';
    }

    document.getElementById('resultCategory').className = categoryClass;
    document.getElementById('periodInfo').textContent = monthNames[bulan] + ' ' + tahun;

    // Display membership values - 9 membership functions
    document.getElementById('paramKemarau').textContent = result.membership.kemarau.toFixed(4);
    document.getElementById('paramPeralihan').textContent = result.membership.peralihan.toFixed(4);
    document.getElementById('paramHujan').textContent = result.membership.hujan.toFixed(4);
    document.getElementById('paramTahunAwal').textContent = result.membership.tahunAwal.toFixed(4);
    document.getElementById('paramTahunAkhir').textContent = result.membership.tahunAkhir.toFixed(4);
    document.getElementById('paramChRendah').textContent = result.membership.chRendah.toFixed(4);
    document.getElementById('paramChSedang').textContent = result.membership.chSedang.toFixed(4);
    document.getElementById('paramChTinggi').textContent = result.membership.chTinggi.toFixed(4);
    document.getElementById('paramChSangatTinggi').textContent = result.membership.chSangatTinggi.toFixed(4);

    // Display fuzzy rules results - 24 RULES
    console.log('Displaying 24 rules:');
    for (let i = 1; i <= 24; i++) {
        const alphaValue = result.rules['ar' + i];
        const zValue = result.rules['zr' + i];

        console.log(`Rule ${i}: α=${alphaValue}, z=${zValue}`);

        document.getElementById('rule' + i + 'alpha').textContent = alphaValue.toFixed(4);
        document.getElementById('rule' + i + 'z').textContent = zValue.toFixed(2) + ' mm';
    }

    // Display defuzzification formula dengan 24 rules
    let formulaParts = [];
    let sumAlphaZ = 0;
    for (let i = 1; i <= 24; i++) {
        const alpha = result.rules['ar' + i];
        const z = result.rules['zr' + i];
        sumAlphaZ += (alpha * z);
        if (alpha > 0.001) { // Only show non-zero contributions
            formulaParts.push(alpha.toFixed(2) + '×' + z.toFixed(0));
        }
    }

    const formula = '(' + formulaParts.join(' + ') + ') / ' + result.sumAlpha.toFixed(2);
    document.getElementById('defuzzFormula').textContent = formula;

    console.log('Defuzzification formula:', formula);
    console.log('Sum(α×z):', sumAlphaZ.toFixed(2));
    console.log('Sum(α):', result.sumAlpha.toFixed(2));
    console.log('Final prediction:', result.prediction.toFixed(2));

    // Show results section
    document.getElementById('resultsSection').classList.remove('hidden');
    document.getElementById('resultsSection').scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    // Draw chart
    drawChart();
}

function drawChart() {
    const ctx = document.getElementById('rainfallChart').getContext('2d');

    if (chartInstance) {
        chartInstance.destroy();
    }

    const datasets = [];
    const colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'];
    let colorIndex = 0;

    Object.keys(rainfallData).forEach(function(year) {
        datasets.push({
            label: 'Tahun ' + year,
            data: rainfallData[year],
            borderColor: colors[colorIndex % colors.length],
            backgroundColor: colors[colorIndex % colors.length] + '33',
            tension: 0.4,
            borderWidth: 2,
            pointRadius: 3,
            pointHoverRadius: 6
        });
        colorIndex++;
    });

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    labels: {
                        color: 'white',
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + context.parsed.y.toFixed(2) + ' mm';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: 'white',
                        callback: function(value) {
                            return value + ' mm';
                        }
                    },
                    grid: { color: 'rgba(255,255,255,0.1)' },
                    title: {
                        display: true,
                        text: 'Curah Hujan (mm)',
                        color: 'white'
                    }
                },
                x: {
                    ticks: { color: 'white' },
                    grid: { color: 'rgba(255,255,255,0.1)' },
                    title: {
                        display: true,
                        text: 'Bulan',
                        color: 'white'
                    }
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            }
        }
    });
}

function initializeBackgroundAnimations() {
    // Rain drops animation
    function createRainDrop() {
        const rainContainer = document.getElementById('rainContainer');
        if (!rainContainer) return;

        const rain = document.createElement('div');
        rain.className = 'rain-animation';
        rain.style.left = Math.random() * 100 + '%';
        rain.style.animationDuration = (Math.random() * 0.5 + 0.5) + 's';
        rain.style.opacity = Math.random() * 0.5 + 0.3;
        rainContainer.appendChild(rain);

        setTimeout(function() {
            if (rain.parentNode) {
                rain.parentNode.removeChild(rain);
            }
        }, 1000);
    }

    setInterval(createRainDrop, 100);

    // Cloud animation
    function createCloud() {
        const cloudContainer = document.getElementById('cloudContainer');
        if (!cloudContainer) return;

        const cloud = document.createElement('div');
        cloud.className = 'cloud';
        cloud.style.top = Math.random() * 30 + '%';
        cloud.style.opacity = '0.3';
        cloud.innerHTML = '<svg width="80" height="40" viewBox="0 0 80 40" fill="white"><ellipse cx="20" cy="25" rx="20" ry="15"/><ellipse cx="40" cy="20" rx="25" ry="18"/><ellipse cx="60" cy="25" rx="20" ry="15"/></svg>';
        cloud.style.animationDuration = (Math.random() * 20 + 30) + 's';
        cloudContainer.appendChild(cloud);

        setTimeout(function() {
            if (cloud.parentNode) {
                cloud.parentNode.removeChild(cloud);
            }
        }, 50000);
    }

    // Create initial clouds
    for (let i = 0; i < 3; i++) {
        setTimeout(createCloud, i * 5000);
    }

    setInterval(createCloud, 15000);
}
