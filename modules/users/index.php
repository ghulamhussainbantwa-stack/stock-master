<?php
require_once __DIR__ . '/../../includes/header.php';
// Only Admin can see users page
if(!has_permission(['Admin'])) {
    echo "<div class='alert alert-danger'>Access Denied. Only Administrators can manage users.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 border-bottom pb-3 gap-3">
    <h3 class="fw-bold mb-0"><i class="fa-solid fa-users-gear text-primary me-2"></i> User Management</h3>
    <button class="btn btn-primary rounded-3 fw-bold shadow-sm w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()">
        <i class="fa-solid fa-user-plus me-1"></i> Add New User
    </button>
</div>

<div class="card glass-card border-0 mb-4 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table id="usersTable" class="table table-hover w-100 align-middle nowrap">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Created On</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content glass-card border-0">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-user me-2"></i><span>Add User</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="userForm">
          <div class="modal-body p-4">
              <input type="hidden" name="action" id="formAction" value="add">
              <input type="hidden" name="id" id="userId">
              
              <div class="row g-3">
                  <div class="col-md-12">
                      <div class="form-floating text-main">
                          <input type="text" class="form-control custom-input" id="userName" name="name" placeholder="Name" required>
                          <label for="userName">Full Name</label>
                      </div>
                  </div>
                  <div class="col-md-12">
                      <div class="form-floating">
                          <input type="email" class="form-control custom-input" id="userEmail" name="email" placeholder="Email" required>
                          <label for="userEmail">Email Address</label>
                      </div>
                  </div>
                  
                  <div class="col-md-12">
                      <div class="form-floating">
                          <select class="form-select custom-input" id="userRole" name="role" required>
                              <option value="Admin">Admin</option>
                              <option value="Store Manager">Store Manager</option>
                              <option value="Viewer">Viewer</option>
                          </select>
                          <label for="userRole">System Role</label>
                      </div>
                  </div>

                  <div class="col-md-12">
                      <div class="form-floating">
                          <input type="password" class="form-control custom-input" id="userPassword" name="password" placeholder="Password">
                          <label for="userPassword">Password</label>
                      </div>
                      <small id="passHelp" class="text-muted ms-2"></small>
                  </div>
              </div>
          </div>
          <div class="modal-footer border-top text-end p-3">
              <button type="button" class="btn btn-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold"><i class="fa-solid fa-save me-1"></i> Save User</button>
          </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let table;
$(document).ready(function() {
    table = $('#usersTable').DataTable({
        responsive: true,
        ajax: '../../api/users.php?action=list',
        order: [[0, 'asc']],
        columns: [
            { data: 'id' },
            { data: 'name', render: function(d){ return `<span class="fw-bold">${d}</span>`; } },
            { data: 'email' },
            { 
                data: 'role', 
                render: function(d){ 
                    let color = d === 'Admin' ? 'danger' : (d === 'Store Manager' ? 'primary' : 'secondary');
                    return `<span class="badge bg-${color} rounded-pill px-3 py-2">${d}</span>`;
                } 
            },
            { data: 'created_at', render: function(d) { return new Date(d).toLocaleDateString('en-GB'); } },
            { 
                data: 'id', 
                className: 'text-end',
                render: function(data) {
                    return `
                        <button class="btn btn-sm btn-outline-warning rounded-circle me-1" onclick="editUser(${data})" title="Edit / Change Password"><i class="fa-solid fa-pen"></i></button>
                        <button class="btn btn-sm btn-outline-danger rounded-circle" onclick="deleteUser(${data})" title="Delete User"><i class="fa-solid fa-trash"></i></button>
                    `;
                }
            }
        ]
    });

    $('#userForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '../../api/users.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    $('#userModal').modal('hide');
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
    $('#userForm')[0].reset();
    $('#formAction').val('add');
    $('#userId').val('');
    $('#userPassword').attr('required', true);
    $('#passHelp').text('(Required for new users)');
    $('#userModal .modal-title span').text('Add User');
}

function editUser(id) {
    resetForm();
    $.get('../../api/users.php', {action: 'get', id: id}, function(data) {
        let u = JSON.parse(data);
        $('#formAction').val('edit');
        $('#userId').val(u.id);
        $('#userName').val(u.name);
        $('#userEmail').val(u.email);
        $('#userRole').val(u.role);
        // Password not strictly required on edit
        $('#userPassword').removeAttr('required');
        $('#passHelp').text('(Optional - Leave blank to keep same)');
        $('#userModal .modal-title span').text('Edit User');
        $('#userModal').modal('show');
    });
}

function deleteUser(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This user will lose access to the system immediately!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, delete!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('../../api/users.php', {action: 'delete', id: id}, function(res) {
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
