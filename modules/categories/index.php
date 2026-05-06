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
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-tags text-primary me-2"></i> Categories</h3>
    <button class="btn btn-primary rounded-3 fw-bold w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="resetForm()">
        <i class="fa-solid fa-plus me-1"></i> Add Category
    </button>
</div>

<div class="card glass-card border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table id="categoriesTable" class="table table-hover w-100 nowrap">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Products</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content glass-card border-0">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold" id="categoryModalLabel"><i class="fa-solid fa-tag me-2"></i><span>Add Category</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="categoryForm">
          <div class="modal-body">
              <input type="hidden" name="action" id="formAction" value="add">
              <input type="hidden" name="id" id="categoryId">
              
              <div class="form-floating mb-3">
                  <input type="text" class="form-control custom-input" id="catName" name="name" placeholder="Category Name" required>
                  <label for="catName">Category Name</label>
              </div>
              <div class="form-floating mb-3">
                  <textarea class="form-control custom-input" id="catDesc" name="description" placeholder="Description" style="height: 100px"></textarea>
                  <label for="catDesc">Description</label>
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
    table = $('#categoriesTable').DataTable({
        responsive: true,
        ajax: '../../api/categories.php?action=list',
        columns: [
            { data: 'id' },
            { data: 'name', render: function(data){ return `<span class="fw-bold">${data}</span>`; } },
            { data: 'description' },
            { data: 'product_count', render: function(data) {
                return `<span class="badge ${data > 0 ? 'bg-info' : 'bg-secondary'} rounded-pill">${data}</span>`;
            }},
            { data: 'created_at', render: function(data){ return new Date(data).toLocaleDateString(); } },
            { 
                data: 'id', 
                className: 'text-end',
                render: function(data) {
                    return `
                        <button class="btn btn-sm btn-outline-warning rounded-circle me-1" onclick="editCategory(${data})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                        <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="deleteCategory(${data})" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    `;
                }
            }
        ]
    });

    $('#categoryForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '../../api/categories.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    $('#categoryModal').modal('hide');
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
    $('#categoryForm')[0].reset();
    $('#formAction').val('add');
    $('#categoryId').val('');
    $('#categoryModalLabel span').text('Add Category');
}

function editCategory(id) {
    resetForm();
    $.get('../../api/categories.php', {action: 'get', id: id}, function(data) {
        let cat = JSON.parse(data);
        $('#formAction').val('edit');
        $('#categoryId').val(cat.id);
        $('#catName').val(cat.name);
        $('#catDesc').val(cat.description);
        $('#categoryModalLabel span').text('Edit Category');
        $('#categoryModal').modal('show');
    });
}

function deleteCategory(id) {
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
            $.post('../../api/categories.php', {action: 'delete', id: id}, function(res) {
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
