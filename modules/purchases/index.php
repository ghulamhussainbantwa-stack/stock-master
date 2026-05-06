<?php
require_once __DIR__ . '/../../includes/header.php';
// Must have Admin or Store Manager access
if(!has_permission(['Admin', 'Store Manager'])) {
    echo "<div class='alert alert-danger'>Access Denied.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Fetch lists for dropdowns
$prodStmt = $pdo->query("SELECT id, name, sku, purchase_price FROM products ORDER BY name ASC");
$products = $prodStmt->fetchAll();

$supStmt = $pdo->query("SELECT id, name FROM suppliers ORDER BY name ASC");
$suppliers = $supStmt->fetchAll();
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 border-bottom pb-3 gap-3">
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-cart-arrow-down text-primary me-2"></i> Purchases (Stock In)</h3>
    <button class="btn btn-primary rounded-3 fw-bold w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#purchaseModal" onclick="resetForm()">
        <i class="fa-solid fa-plus me-1"></i> Add Purchase
    </button>
</div>

<div class="card glass-card border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table id="purchasesTable" class="table table-hover w-100 nowrap">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Total Cost</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="purchaseModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content glass-card border-0">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-truck-ramp-box me-2"></i><span>Record Purchase</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="purchaseForm">
          <div class="modal-body p-4">
              <input type="hidden" name="action" id="formAction" value="add">
              
              <div class="row g-3">
                  <div class="col-md-6">
                      <div class="form-floating">
                          <input list="prodList" class="form-control custom-input" id="purProduct" name="product_name" placeholder="Type Product Name..." required>
                          <datalist id="prodList">
                              <?php foreach($products as $p): ?>
                                  <option value="<?= htmlspecialchars($p['name']) ?>"></option>
                              <?php endforeach; ?>
                          </datalist>
                          <label for="purProduct">Product</label>
                      </div>
                  </div>
                  <div class="col-md-6">
                      <div class="form-floating">
                          <input list="supList" class="form-control custom-input" id="purSupplier" name="supplier_name" placeholder="Type Supplier Name..." required>
                          <datalist id="supList">
                              <?php foreach($suppliers as $s): ?>
                                  <option value="<?= htmlspecialchars($s['name']) ?>"></option>
                              <?php endforeach; ?>
                          </datalist>
                          <label for="purSupplier">Supplier</label>
                      </div>
                  </div>

                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="number" step="0.01" class="form-control custom-input" id="purPrice" name="purchase_price" placeholder="Price" required oninput="calcTotal()">
                          <label for="purPrice">Unit Price</label>
                      </div>
                  </div>
                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="number" class="form-control custom-input" id="purQty" name="quantity" placeholder="Qty" required oninput="calcTotal()">
                          <label for="purQty">Quantity</label>
                      </div>
                  </div>
                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="date" class="form-control custom-input" id="purDate" name="purchase_date" required>
                          <label for="purDate">Purchase Date</label>
                      </div>
                  </div>
              </div>

              <div class="alert alert-info mt-4 rounded-3 d-flex justify-content-between align-items-center">
                  <span class="fw-bold"><i class="fa-solid fa-calculator me-2"></i> Total Cost:</span>
                  <span class="fs-4 fw-bold" id="totalPreview">₹0.00</span>
              </div>
          </div>
          <div class="modal-footer border-top text-end p-3">
              <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold"><i class="fa-solid fa-check me-1"></i> Confirm & Update Stock</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let table;
$(document).ready(function() {
    // Set default date
    document.getElementById('purDate').valueAsDate = new Date();

    table = $('#purchasesTable').DataTable({
        responsive: true,
        ajax: '../../api/purchases.php?action=list',
        order: [[1, 'desc'], [0, 'desc']],
        columns: [
            { data: 'id' },
            { data: 'purchase_date', render: function(d) { return new Date(d).toLocaleDateString('en-GB'); } },
            { data: 'product_name', render: function(d) { return `<span class="fw-bold text-primary">${d}</span>`; } },
            { data: 'supplier_name' },
            { data: 'quantity', render: function(d) { return `<span class="badge bg-success rounded-pill">${d}</span>`; } },
            { data: 'purchase_price', render: function(d) { return '₹' + parseFloat(d).toLocaleString('en-IN'); } },
            { data: 'total_cost', render: function(d) { return `<strong>₹${parseFloat(d).toLocaleString('en-IN')}</strong>`; } }
        ]
    });

    $('#purchaseForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '../../api/purchases.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    $('#purchaseModal').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Success', text: response.message, timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                }
            }
        });
    });
});

function updatePrice() {
    // Disabled auto price fill since product is now typed text.
    calcTotal();
}

function calcTotal() {
    let p = parseFloat($('#purPrice').val()) || 0;
    let q = parseInt($('#purQty').val()) || 0;
    $('#totalPreview').text('₹' + (p*q).toLocaleString('en-IN', {minimumFractionDigits: 2}));
}

function resetForm() {
    $('#purchaseForm')[0].reset();
    document.getElementById('purDate').valueAsDate = new Date();
    $('#totalPreview').text('₹0.00');
}
</script>
