<?php
require_once __DIR__ . '/../../includes/header.php';

// Check permissions
if(!has_permission(['Admin', 'Store Manager', 'Viewer'])) {
    echo "<div class='alert alert-danger'>Access Denied.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Low Stock Query
$stmtLow = $pdo->query("SELECT name, sku, quantity, purchase_price, selling_price FROM products WHERE quantity <= 5 ORDER BY quantity ASC");
$lowStock = $stmtLow->fetchAll();

// Product Wise Stock
$stmtStock = $pdo->query("SELECT p.name, p.sku, c.name as category, p.quantity, (p.quantity * p.purchase_price) as stock_value FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.name ASC");
$stockData = $stmtStock->fetchAll();
$totalStockValue = 0;

// Sales Report (Current Month)
$month = date('m');
$year = date('Y');
$stmtSales = $pdo->prepare("SELECT DATE(sale_date) as sdate, SUM(total_amount) as total FROM sales WHERE MONTH(sale_date) = ? AND YEAR(sale_date) = ? GROUP BY DATE(sale_date) ORDER BY sdate DESC");
$stmtSales->execute([$month, $year]);
$salesData = $stmtSales->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h3 class="fw-bold"><i class="fa-solid fa-chart-pie text-primary me-2"></i> System Reports</h3>
</div>

<!-- Nav tabs -->
<ul class="nav nav-pills mb-4 gap-2" id="reportTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active rounded-pill px-4" id="stock-tab" data-bs-toggle="tab" data-bs-target="#stock" type="button" role="tab"><i class="fa-solid fa-cubes-stacked me-1"></i> Current Stock</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link rounded-pill px-4" id="low-stock-tab" data-bs-toggle="tab" data-bs-target="#low-stock" type="button" role="tab"><i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> Low Stock Alerts</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link rounded-pill px-4" id="sales-tab" data-bs-toggle="tab" data-bs-target="#sales" type="button" role="tab"><i class="fa-solid fa-coins text-warning me-1"></i> Sales Report</button>
  </li>
</ul>

<!-- Tab panes -->
<div class="tab-content" id="myTabContent">
  <!-- Stock Report -->
  <div class="tab-pane fade show active" id="stock" role="tabpanel">
    <div class="card glass-card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="card-title fw-bold mb-4">Stock Valuation Report</h5>
            <div class="table-responsive">
                <table class="table table-hover table-striped w-100 data-table" data-export-title="Current Stock Report">
                    <thead class="table-light">
                        <tr>
                            <th>Product & SKU</th>
                            <th>Category</th>
                            <th>Quantity in Hand</th>
                            <th class="text-end">Total Valuation (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($stockData as $s): $totalStockValue += $s['stock_value']; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($s['name']) ?></strong> <small class="text-muted d-block"><?= $s['sku'] ?></small></td>
                            <td><?= htmlspecialchars($s['category'] ?: 'N/A') ?></td>
                            <td><?= $s['quantity'] ?></td>
                            <td class="text-end fw-bold">₹<?= number_format($s['stock_value'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="3" class="text-end fs-5">Estimated Total Stock Value:</th>
                            <th class="text-end fs-5 text-primary">₹<?= number_format($totalStockValue, 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
  </div>

  <!-- Low Stock -->
  <div class="tab-pane fade" id="low-stock" role="tabpanel">
    <div class="card glass-card border-0 shadow-sm border-top border-danger border-3">
        <div class="card-body">
            <h5 class="card-title fw-bold mb-4 text-danger"><i class="fa-solid fa-circle-exclamation me-2"></i>Items needing restock</h5>
            <div class="table-responsive">
                <table class="table table-hover w-100 data-table" data-export-title="Low Stock Alerts">
                    <thead class="table-light">
                        <tr>
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Purchase Price</th>
                            <th>Selling Price</th>
                            <th class="text-center">Current Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($lowStock as $ls): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($ls['name']) ?></td>
                            <td><?= $ls['sku'] ?></td>
                            <td>₹<?= $ls['purchase_price'] ?></td>
                            <td>₹<?= $ls['selling_price'] ?></td>
                            <td class="text-center h5">
                                <span class="badge bg-danger rounded-pill px-3 py-2"><?= $ls['quantity'] ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
  </div>

  <!-- Sales Report -->
  <div class="tab-pane fade" id="sales" role="tabpanel">
    <div class="card glass-card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="card-title fw-bold mb-4">Daily Sales (<?= date('F Y') ?>)</h5>
            <div class="table-responsive">
                <table class="table table-hover w-100 data-table" data-export-title="Sales Report">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th class="text-end">Total Revenue (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $totalRev = 0; foreach($salesData as $sd): $totalRev += $sd['total']; ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($sd['sdate'])) ?></td>
                            <td class="text-end fw-bold">₹<?= number_format($sd['total'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th class="text-end fs-5">Total Month Revenue:</th>
                            <th class="text-end fs-5 text-success">₹<?= number_format($totalRev, 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('.data-table').each(function() {
        var exportTitle = $(this).data('export-title') || 'StockMaster Report';
        $(this).DataTable({
            responsive: true,
            pageLength: 25,
            dom: '<"d-flex flex-wrap justify-content-between align-items-center mb-3"l<"d-flex gap-2 mx-auto"B>f>rt<"d-flex justify-content-between align-items-center mt-3"ip>',
            buttons: [
                {
                    extend: 'csv',
                    title: exportTitle,
                    className: 'btn btn-success btn-sm',
                    text: '<i class="fa-solid fa-file-csv me-1"></i> CSV'
                },
                {
                    extend: 'excel',
                    title: exportTitle,
                    className: 'btn btn-primary btn-sm',
                    text: '<i class="fa-solid fa-file-excel me-1"></i> Excel'
                },
                {
                    extend: 'pdf',
                    title: exportTitle,
                    className: 'btn btn-danger btn-sm',
                    text: '<i class="fa-solid fa-file-pdf me-1"></i> PDF'
                }
            ]
        });
    });
});
</script>
