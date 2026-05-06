<?php
require_once __DIR__ . '/../../includes/header.php';

// Fetch KPIs
// 1. Total Products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
$totalProducts = $stmt->fetch()['count'];

// 2. Low Stock Alerts (qty < 5)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE quantity < 5");
$lowStock = $stmt->fetch()['count'];

// 3. Total Sales Today
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE sale_date = ?");
$stmt->execute([$today]);
$salesToday = $stmt->fetch()['total'];

// 4. Total Orders
$stmt = $pdo->query("SELECT COUNT(*) as count FROM sales");
$totalOrders = $stmt->fetch()['count'];

// Monthly Sales Data for Chart (Current Year)
$year = date('Y');
$stmt = $pdo->prepare("SELECT MONTH(sale_date) as m, SUM(total_amount) as total FROM sales WHERE YEAR(sale_date) = ? GROUP BY MONTH(sale_date) ORDER BY m");
$stmt->execute([$year]);
$monthlyDataRows = $stmt->fetchAll();
$monthlySales = array_fill(1, 12, 0); 
foreach($monthlyDataRows as $row) {
    $monthlySales[$row['m']] = $row['total'];
}
$chartData = array_values($monthlySales);

// Recent Orders (Last 5)
$stmt = $pdo->query("SELECT id, customer_name, total_amount, sale_date FROM sales ORDER BY sale_date DESC, id DESC LIMIT 5");
$recentOrders = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 border-bottom pb-3 gap-3">
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-chart-line text-primary me-2"></i> Dashboard Overview</h3>
    <div>
        <span class="text-muted"><i class="fa-regular fa-calendar me-1"></i> <?= date('F d, Y') ?></span>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 g-md-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card glass-card h-100 kpi-card bg-gradient-primary">
            <div class="card-body p-4">
                <i class="fa-solid fa-boxes-stacked kpi-icon text-white"></i>
                <h6 class="text-uppercase text-white-50 fw-bold small">Total Products</h6>
                <h2 class="fw-bold mb-0 text-white animate-number" data-target="<?= $totalProducts ?>">0</h2>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card glass-card h-100 kpi-card bg-gradient-danger">
            <div class="card-body p-4">
                <i class="fa-solid fa-triangle-exclamation kpi-icon text-white"></i>
                <h6 class="text-uppercase text-white-50 fw-bold small">Low Stock alerts</h6>
                <h2 class="fw-bold mb-0 text-white animate-number" data-target="<?= $lowStock ?>">0</h2>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card glass-card h-100 kpi-card bg-gradient-success">
            <div class="card-body p-4">
                <i class="fa-solid fa-indian-rupee-sign kpi-icon text-white"></i>
                <h6 class="text-uppercase text-white-50 fw-bold small">Sales Today</h6>
                <h2 class="fw-bold mb-0 text-white animate-number" data-currency="true" data-target="<?= $salesToday ?>">0</h2>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card glass-card h-100 kpi-card bg-gradient-warning">
            <div class="card-body p-4">
                <i class="fa-solid fa-file-invoice kpi-icon text-white"></i>
                <h6 class="text-uppercase text-white-50 fw-bold small">Total Orders</h6>
                <h2 class="fw-bold mb-0 text-white animate-number" data-target="<?= $totalOrders ?>">0</h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Chart Section -->
    <div class="col-lg-8">
        <div class="card glass-card border-0 h-100">
            <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-chart-bar text-primary me-2"></i> Monthly Sales (<?= $year ?>)</h5>
            </div>
            <div class="card-body p-2 p-md-4">
                <div style="position: relative; height: clamp(250px, 50vh, 350px); width: 100%;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders Section -->
    <div class="col-lg-4">
        <div class="card glass-card border-0 h-100">
            <div class="card-header bg-transparent border-bottom-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Recent Orders</h5>
            </div>
            <div class="card-body">
                <?php if(count($recentOrders) > 0): ?>
                    <div class="list-group list-group-flush border-0">
                        <?php foreach($recentOrders as $order): ?>
                            <div class="list-group-item bg-transparent border-bottom border-secondary-subtle px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 fw-semibold text-primary">#ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></h6>
                                    <small class="text-muted"><i class="fa-regular fa-user me-1"></i> <?= $order['customer_name'] ?: 'Walk-in Customer' ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="fw-bold">₹<?= number_format($order['total_amount'], 2) ?></span>
                                    <br><small class="text-muted"><?= date('d M Y', strtotime($order['sale_date'])) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-5">
                        <i class="fa-solid fa-box-open fa-3x mb-3 text-secondary"></i>
                        <p>No recent orders found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('salesChart').getContext('2d');
        const chartData = <?= json_encode($chartData) ?>;
        
        const getChartColors = () => {
             const isDark = $('html').attr('data-bs-theme') === 'dark';
             return {
                 gridColor: isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0,0,0,0.1)',
                 textColor: isDark ? '#94a3b8' : '#6b7280'
             };
        }

        let currentColors = getChartColors();

        window.salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Sales (₹)',
                    data: chartData,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#4f46e5',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: currentColors.gridColor },
                        ticks: { color: currentColors.textColor }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: currentColors.textColor }
                    }
                }
            }
        });

        // Function exposed to main.js to update chart colors when theme toggles
        window.updateChartTheme = function(theme) {
            const colors = getChartColors();
            window.salesChart.options.scales.x.ticks.color = colors.textColor;
            window.salesChart.options.scales.y.ticks.color = colors.textColor;
            window.salesChart.options.scales.y.grid.color = colors.gridColor;
            window.salesChart.update();
        };
    });
</script>
