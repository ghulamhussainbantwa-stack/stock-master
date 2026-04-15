<?php
require_once __DIR__ . '/../../includes/header.php';
if(!has_permission(['Admin', 'Store Manager'])) { echo "<div class='alert alert-danger'>Access Denied.</div>"; require_once __DIR__ . '/../../includes/footer.php'; exit; }
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h3 class="fw-bold"><i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i> Sales & Invoices</h3>
    <a href="create.php" class="btn btn-primary rounded-3 fw-bold shadow-sm">
        <i class="fa-solid fa-pos-terminal me-1"></i> New Sale (POS)
    </a>
</div>

<div class="card glass-card border-0 mb-4">
    <div class="card-body">
        <table id="salesTable" class="table table-hover w-100">
            <thead class="table-light">
                <tr>
                    <th>Invoice No.</th>
                    <th>Date</th>
                    <th>Customer Name</th>
                    <th>Total Amount</th>
                    <th>Created By</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('#salesTable').DataTable({
        ajax: '../../api/sales.php?action=list',
        order: [[1, 'desc'], [0, 'desc']],
        columns: [
            { data: 'id', render: function(d) { return `<span class="fw-bold text-primary">#INV-${String(d).padStart(5, '0')}</span>`; } },
            { data: 'sale_date', render: function(d) { return new Date(d).toLocaleDateString('en-GB'); } },
            { data: 'customer_name', render: function(d) { return d ? d : '<i class="text-muted">Walk-in</i>'; } },
            { data: 'total_amount', render: function(d) { return `<strong>₹${parseFloat(d).toLocaleString('en-IN')}</strong>`; } },
            { data: 'created_by_name' },
            { 
                data: 'id', 
                className: 'text-end',
                render: function(data) {
                    return `
                        <a href="invoice.php?id=${data}" target="_blank" class="btn btn-sm btn-outline-info rounded-circle" title="Print Invoice">
                            <i class="fa-solid fa-print"></i>
                        </a>
                    `;
                }
            }
        ]
    });
});
</script>
