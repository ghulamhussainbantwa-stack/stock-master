<?php
require_once __DIR__ . '/../../includes/header.php';
// Must have Admin or Store Manager access
if(!has_permission(['Admin', 'Store Manager'])) {
    echo "<div class='alert alert-danger'>Access Denied.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Fetch categories for dropdown
$catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $catStmt->fetchAll();
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 border-bottom pb-3 gap-3">
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-box text-primary me-2"></i> Products Database</h3>
    <button class="btn btn-primary rounded-3 fw-bold shadow-sm w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetForm()">
        <i class="fa-solid fa-plus me-1"></i> Add New Product
    </button>
</div>

<div class="card glass-card border-0 mb-4 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="productsTable" class="table table-hover w-100 align-middle nowrap">
                <thead class="table-light">
                    <tr>
                        <th>Image</th>
                        <th>Product Name & SKU</th>
                        <th>Category</th>
                        <th>Purchase Price</th>
                        <th>Selling Price</th>
                        <th>Stock Qty</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content glass-card border-0">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-cube me-2"></i><span>Add Product</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="productForm" enctype="multipart/form-data">
          <div class="modal-body p-4">
              <input type="hidden" name="action" id="formAction" value="add">
              <input type="hidden" name="id" id="productId">
              
              <div class="row g-3">
                  <div class="col-md-8">
                      <div class="form-floating text-main">
                          <input type="text" class="form-control custom-input" id="prodName" name="name" placeholder="Name" required>
                          <label for="prodName">Product Name</label>
                      </div>
                  </div>
                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="text" class="form-control custom-input" id="prodSku" name="sku" placeholder="SKU" required>
                          <label for="prodSku">SKU Code</label>
                      </div>
                  </div>
                  
                  <div class="col-md-12">
                      <div class="form-floating">
                          <input list="categoryList" class="form-control custom-input" id="prodCategory" name="category_name" placeholder="Type Category..." required>
                          <datalist id="categoryList">
                              <?php foreach($categories as $cat): ?>
                                  <option value="<?= htmlspecialchars($cat['name']) ?>"></option>
                              <?php endforeach; ?>
                          </datalist>
                          <label for="prodCategory">Category</label>
                      </div>
                  </div>

                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="number" step="0.01" class="form-control custom-input" id="prodPurchase" name="purchase_price" placeholder="Price" required>
                          <label for="prodPurchase">Purchase Price</label>
                      </div>
                  </div>
                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="number" step="0.01" class="form-control custom-input" id="prodSelling" name="selling_price" placeholder="Price" required>
                          <label for="prodSelling">Selling Price</label>
                      </div>
                  </div>
                  <div class="col-md-4">
                      <div class="form-floating">
                          <input type="number" class="form-control custom-input" id="prodQty" name="quantity" placeholder="Qty" required>
                          <label for="prodQty">Quantity</label>
                      </div>
                  </div>

                  <div class="col-md-12">
                      <label class="form-label text-muted small mb-1">Product Image (Optional)</label>
                      <input class="form-control custom-input" type="file" id="prodImage" name="image" accept="image/*">
                  </div>
              </div>
          </div>
          <div class="modal-footer border-top text-end p-3">
              <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold"><i class="fa-solid fa-save me-1"></i> Save Product</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let table;
$(document).ready(function() {
    table = $('#productsTable').DataTable({
        responsive: true,
        ajax: '../../api/products.php?action=list',
        columns: [
            { 
                data: 'image', 
                orderable: false,
                render: function(data){ 
                    // Using a placeholder if it's default
                    let imgUrl = data === 'default.png' ? 'https://dummyimage.com/50x50/cccccc/000000.png&text=No+Img' : '../../assets/images/products/' + data;
                    return `<img src="${imgUrl}" class="rounded shadow-sm" width="50" height="50" style="object-fit: cover;" onerror="this.src='https://dummyimage.com/50x50/cccccc/000000.png&text=No+Img'">`; 
                } 
            },
            { 
                data: null, 
                render: function(data){ 
                    return `<div class="fw-bold">${data.name}</div><small class="text-muted">SKU: ${data.sku}</small>`; 
                } 
            },
            { data: 'category_name', render: function(d) { return d ? d : '<i class="text-muted">Uncategorized</i>'; } },
            { data: 'purchase_price', render: function(d){ return '₹' + parseFloat(d).toLocaleString('en-IN'); } },
            { data: 'selling_price', render: function(d){ return '₹' + parseFloat(d).toLocaleString('en-IN'); } },
            { 
                data: 'quantity', 
                render: function(d){ 
                    if(d <= 5) return `<span class="badge bg-danger rounded-pill px-3 py-2"><i class="fa-solid fa-triangle-exclamation me-1"></i> Low: ${d}</span>`;
                    return `<span class="badge bg-success rounded-pill px-3 py-2">${d}</span>`;
                } 
            },
            { 
                data: 'id', 
                className: 'text-end',
                render: function(data) {
                    return `
                        <button class="btn btn-sm btn-outline-warning rounded-circle me-1" onclick="editProduct(${data})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                        <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="deleteProduct(${data})" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    `;
                }
            }
        ]
    });

    $('#productForm').on('submit', function(e) {
        e.preventDefault();
        let formData = new FormData(this);
        $.ajax({
            url: '../../api/products.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    $('#productModal').modal('hide');
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Success', text: response.message, timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                }
            }
        });
    });
});

function resetForm() {
    $('#productForm')[0].reset();
    $('#formAction').val('add');
    $('#productId').val('');
    $('#productModal .modal-title span').text('Add Product');
}

function editProduct(id) {
    resetForm();
    $.get('../../api/products.php', {action: 'get', id: id}, function(data) {
        let p = JSON.parse(data);
        $('#formAction').val('edit');
        $('#productId').val(p.id);
        $('#prodName').val(p.name);
        $('#prodSku').val(p.sku);
        $('#prodCategory').val(p.category_name);
        $('#prodPurchase').val(p.purchase_price);
        $('#prodSelling').val(p.selling_price);
        $('#prodQty').val(p.quantity);
        $('#productModal .modal-title span').text('Edit Product');
        $('#productModal').modal('show');
    });
}

function deleteProduct(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('../../api/products.php', {action: 'delete', id: id}, function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    table.ajax.reload();
                    Swal.fire({ icon: 'success', title: 'Deleted!', text: response.message, timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                }
            });
        }
    });
}
</script>
