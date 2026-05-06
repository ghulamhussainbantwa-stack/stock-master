<?php
require_once __DIR__ . '/../../includes/header.php';
// Must have Admin or Store Manager access
if(!has_permission(['Admin', 'Store Manager'])) {
    echo "<div class='alert alert-danger'>Access Denied.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 border-bottom pb-3 gap-3">
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-truck-field text-primary me-2"></i> Suppliers</h3>
    <button class="btn btn-primary rounded-3 fw-bold w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#supplierModal" onclick="resetForm()">
        <i class="fa-solid fa-plus me-1"></i> Add Supplier
    </button>
</div>

<div class="card glass-card border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table id="suppliersTable" class="table table-hover w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Supplier Name</th>
                        <th>Contact</th>
                        <th>GST No.</th>
                        <th>Address</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="supplierModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content glass-card border-0">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-truck me-2"></i><span>Add Supplier</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="supplierForm">
          <div class="modal-body">
              <input type="hidden" name="action" id="formAction" value="add">
              <input type="hidden" name="id" id="supplierId">
              
              <div class="form-floating mb-3">
                  <input type="text" class="form-control custom-input" id="supName" name="name" placeholder="Name" required>
                  <label for="supName">Supplier Name</label>
              </div>
              <div class="row">
                  <div class="col-md-6 mb-3">
                      <div class="form-floating">
                          <input type="text" class="form-control custom-input" id="supContact" name="contact" placeholder="Phone" required>
                          <label for="supContact">Contact / Phone</label>
                      </div>
                  </div>
                  <div class="col-md-6 mb-3">
                      <div class="form-floating">
                          <input type="text" class="form-control custom-input" id="supGst" name="gst" placeholder="GST Number">
                          <label for="supGst">GST No.</label>
                      </div>
                  </div>
              </div>
              <div class="form-floating mb-3">
                  <textarea class="form-control custom-input" id="supAddress" name="address" placeholder="Address" style="height: 80px"></textarea>
                  <label for="supAddress">Address</label>
              </div>
          </div>
          <div class="modal-footer border-top text-end">
              <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary rounded-3 flex-grow-1"><i class="fa-solid fa-save me-1"></i> Save Changes</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let table;
$(document).ready(function() {
    table = $('#suppliersTable').DataTable({
        responsive: true,
        ajax: '../../api/suppliers.php?action=list',
        columns: [
            { data: 'id' },
            { data: 'name', render: function(data){ return `<span class="fw-bold">${data}</span>`; } },
            { data: 'contact' },
            { data: 'gst', render: function(d){ return d ? `<span class="badge bg-secondary">${d}</span>` : '-'; } },
            { data: 'address' },
            { 
                data: 'id', 
                className: 'text-end',
                render: function(data) {
                    return `
                        <button class="btn btn-sm btn-outline-warning rounded-circle me-1" onclick="editSupplier(${data})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                        <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="deleteSupplier(${data})" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    `;
                }
            }
        ]
    });

    $('#supplierForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '../../api/suppliers.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    $('#supplierModal').modal('hide');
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
    $('#supplierForm')[0].reset();
    $('#formAction').val('add');
    $('#supplierId').val('');
    $('#supplierModal .modal-title span').text('Add Supplier');
}

function editSupplier(id) {
    resetForm();
    $.get('../../api/suppliers.php', {action: 'get', id: id}, function(data) {
        let sup = JSON.parse(data);
        $('#formAction').val('edit');
        $('#supplierId').val(sup.id);
        $('#supName').val(sup.name);
        $('#supContact').val(sup.contact);
        $('#supGst').val(sup.gst);
        $('#supAddress').val(sup.address);
        $('#supplierModal .modal-title span').text('Edit Supplier');
        $('#supplierModal').modal('show');
    });
}

function deleteSupplier(id) {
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
            $.post('../../api/suppliers.php', {action: 'delete', id: id}, function(res) {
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
