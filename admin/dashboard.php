<?php
function role_dashboard(array $user): void
{
    $orders = read_json('orders');
    $members = all_members();
    $reviews = read_json('reviews');
    $revenue = array_sum(array_map(fn ($order) => (int) ($order['total'] ?? 0), $orders));
    $periods = [];
    $revenueSeries = [];
    $transactionSeries = [];

    foreach ($orders as $order) {
        $timestamp = strtotime($order['created_at'] ?? 'now');
        $periodKey = date('Y-m', $timestamp);
        $dayKey = date('d M', $timestamp);
        $periods[$periodKey] = date('F Y', $timestamp);
        $revenueSeries[$periodKey][$dayKey] = ($revenueSeries[$periodKey][$dayKey] ?? 0) + (int) ($order['total'] ?? 0);
        $transactionSeries[$periodKey][$dayKey] = ($transactionSeries[$periodKey][$dayKey] ?? 0) + 1;
    }
    krsort($periods);
    $defaultPeriod = array_key_first($periods) ?: date('Y-m');
    ?>
    <div class="page-heading">
        <div>
            <p class="eyebrow">Dashboard Admin</p>
            <h1>Monitoring Laundry</h1>
        </div>
        <span class="status-pill">Admin Area</span>
    </div>
    <div class="row g-3">
        <?php metric_card('Total Pesanan', (string) count($orders), 'primary'); ?>
        <?php metric_card('Total Member', (string) count($members), 'success'); ?>
        <?php metric_card('Pendapatan', format_rupiah($revenue), 'warning'); ?>
        <?php metric_card('Review', (string) count($reviews), 'info'); ?>
    </div>
    <div class="content-card mt-3 dashboard-note admin-note">
        <h2>Fokus Admin</h2>
        <p>Dashboard ini membantu admin membaca pendapatan, status transaksi, data member, dan respons pelanggan untuk mendukung eCRM laundry.</p>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="content-card chart-card">
                <div class="chart-head">
                    <h2>Data Pendapatan</h2>
                    <select class="form-select form-select-sm" data-chart-period="incomeChart">
                        <?php foreach ($periods as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $key === $defaultPeriod ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <canvas id="incomeChart"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="content-card chart-card">
                <div class="chart-head">
                    <h2>Data Transaksi Masuk</h2>
                    <select class="form-select form-select-sm" data-chart-period="transactionChart">
                        <?php foreach ($periods as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $key === $defaultPeriod ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <canvas id="transactionChart"></canvas>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const defaultPeriod = <?= json_encode($defaultPeriod) ?>;
        const chartData = {
            incomeChart: <?= json_encode($revenueSeries) ?>,
            transactionChart: <?= json_encode($transactionSeries) ?>
        };

        function buildLineChart(canvasId, label, color, formatter) {
            const canvas = document.getElementById(canvasId);
            const select = document.querySelector(`[data-chart-period="${canvasId}"]`);
            const period = select?.value || defaultPeriod;
            const source = chartData[canvasId][period] || {};

            const chart = new Chart(canvas, {
                type: 'line',
                data: {
                    labels: Object.keys(source).length ? Object.keys(source) : ['Belum ada data'],
                    datasets: [{
                        label,
                        data: Object.values(source).length ? Object.values(source) : [0],
                        borderColor: color,
                        backgroundColor: color + '22',
                        fill: true,
                        tension: .35,
                        pointRadius: 4,
                        pointBackgroundColor: color
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: context => formatter(context.parsed.y) } }
                    },
                    scales: { y: { beginAtZero: true, ticks: { callback: formatter } } }
                }
            });

            select?.addEventListener('change', () => {
                const nextSource = chartData[canvasId][select.value] || {};
                chart.data.labels = Object.keys(nextSource).length ? Object.keys(nextSource) : ['Belum ada data'];
                chart.data.datasets[0].data = Object.values(nextSource).length ? Object.values(nextSource) : [0];
                chart.update();
            });
        }

        buildLineChart('incomeChart', 'Pendapatan', '#0f766e', value => 'Rp' + Number(value).toLocaleString('id-ID'));
        buildLineChart('transactionChart', 'Transaksi', '#7c3aed', value => Number(value).toLocaleString('id-ID'));
    </script>
    <?php
}
