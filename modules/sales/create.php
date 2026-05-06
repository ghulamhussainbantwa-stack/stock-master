<?php
require_once __DIR__ . '/../../includes/header.php';
if(!has_permission(['Admin', 'Store Manager'])) { echo "<div class='alert alert-danger'>Access Denied.</div>"; require_once __DIR__ . '/../../includes/footer.php'; exit; }

// Fetch available products with stock
$stmt = $pdo->query("SELECT id, name, sku, selling_price, quantity, image FROM products WHERE quantity > 0 ORDER BY name ASC");
$products = $stmt->fetchAll();
?>
<style>
.product-card { cursor: pointer; transition: 0.2s; border-radius: 12px; }
.product-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); border-color: var(--primary-color); }
.cart-item { transition: 0.2s; }
.cart-item:hover { background: rgba(99, 102, 241, 0.05); }
</style>

<div class="row g-4 mb-4">
    <!-- POS Product Selector -->
    <div class="col-lg-8">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
            <h4 class="fw-bold mb-0"><i class="fa-solid fa-cash-register text-primary me-2"></i> Point of Sale</h4>
            <div class="w-100 w-md-50">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="fa-solid fa-search"></i></span>
                    <input type="text" id="searchProduct" class="form-control border-start-0 custom-input" placeholder="Search by name or SKU...">
                </div>
            </div>
        </div>

        <div class="row g-3" id="productList" style="max-height: 70vh; overflow-y: auto;">
            <?php foreach($products as $p): ?>
                <div class="col-md-3 col-sm-4 col-6 product-item" data-name="<?= strtolower($p['name']) ?>" data-sku="<?= strtolower($p['sku']) ?>" onclick="addToCart(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= $p['selling_price'] ?>, <?= $p['quantity'] ?>)">
                    <div class="card glass-card border product-card h-100 text-center p-2">
                        <?php $img = $p['image'] == 'default.png' ? 'https://dummyimage.com/100x100/cccccc/000000.png&text=No+Img' : '../../assets/images/products/' . $p['image']; ?>
                        <img src="<?= $img ?>" class="card-img-top rounded mb-2 mx-auto" style="height: 80px; width: 80px; object-fit: cover;">
                        <h6 class="card-title text-truncate small mb-1" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></h6>
                        <b class="text-primary d-block">₹<?= number_format($p['selling_price'], 2) ?></b>
                        <small class="text-muted d-block mt-1">Stock: <?= $p['quantity'] ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($products)): ?>
                <div class="col-12 text-center py-5">
                    <h5 class="text-muted">No products available in stock.</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Side: Cart -->
    <div class="col-lg-4">
        <div class="card glass-card border-primary border-2 h-100 d-flex flex-column">
            <div class="card-header bg-primary text-white py-3 border-0">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-cart-shopping me-2"></i> Current Cart</h5>
            </div>
            
            <form id="checkoutForm" class="d-flex flex-column flex-grow-1">
                <input type="hidden" name="action" value="checkout">
                
                <div class="card-body p-0 flex-grow-1" style="overflow-y: auto; max-height: 40vh;" id="cartContainer">
                    <table class="table table-borderless mb-0">
                        <tbody id="cartItems">
                            <!-- Items go here -->
                        </tbody>
                    </table>
                    <div id="emptyCart" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-basket-shopping fa-3x mb-3 text-secondary opacity-50"></i>
                        <p>Cart is empty</p>
                    </div>
                </div>

                <div class="card-footer bg-transparent border-top p-3 pt-4">
                    <div class="mb-3">
                        <label class="form-label text-muted small">Customer info</label>
                        <input type="text" class="form-control custom-input" name="customer_name" placeholder="Walk-in Customer">
                        <input type="date" class="form-control custom-input mt-2" name="sale_date" id="saleDate" required>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-end mb-3">
                        <h5 class="fw-bold mb-0">Total:</h5>
                        <h2 class="fw-bold text-success mb-0" id="cartTotal">₹0.00</h2>
                        <input type="hidden" name="total_amount" id="hiddenTotal" value="0">
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-3 rounded-3 fw-bold fs-5 shadow" id="btnCheckout" disabled>
                        Checkout & Print <i class="fa-solid fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
let cart = {};

$(document).ready(function() {
    document.getElementById('saleDate').valueAsDate = new Date();

    // Product search
    $('#searchProduct').on('input', function() {
        let qs = $(this).val().toLowerCase();
        $('.product-item').each(function() {
            let n = $(this).data('name');
            let s = $(this).data('sku');
            if(n.includes(qs) || s.includes(qs)) $(this).show();
            else $(this).hide();
        });
    });

    // Handle form submit
    $('#checkoutForm').on('submit', function(e) {
        e.preventDefault();
        if(Object.keys(cart).length === 0) return;

        $.ajax({
            url: '../../api/sales.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                let response = JSON.parse(res);
                if(response.status === 'success') {
                    Swal.fire({
                        icon: 'success', title: 'Sale Completed',
                        text: 'Invoice is generating...', timer: 1500, showConfirmButton: false
                    }).then(() => {
                        window.open('invoice.php?id=' + response.sale_id, '_blank');
                        window.location.reload(); // Refresh to update stock
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Transaction Failed', text: response.message });
                }
            }
        });
    });
});

function addToCart(id, name, price, maxQty) {
    if(cart[id]) {
        if(cart[id].qty < maxQty) cart[id].qty++;
        else toastrWarning('Max stock reached for ' + name);
    } else {
        cart[id] = { name: name, price: price, qty: 1, max: maxQty };
    }
    renderCart();
}

function updateQty(id, delta) {
    if(cart[id]) {
        let newQty = cart[id].qty + delta;
        if(newQty > cart[id].max) { toastrWarning('Insufficient stock'); return; }
        if(newQty <= 0) { delete cart[id]; }
        else { cart[id].qty = newQty; }
        renderCart();
    }
}

function toastrWarning(msg) {
    Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: msg, showConfirmButton: false, timer: 3000 });
}

function renderCart() {
    let tbody = $('#cartItems');
    tbody.empty();
    let total = 0;
    let hasItems = false;

    for (let id in cart) {
        hasItems = true;
        let item = cart[id];
        let subtotal = item.qty * item.price;
        total += subtotal;

        let tr = `
            <tr class="cart-item border-bottom">
                <td class="pt-3">
                    <input type="hidden" name="product_id[]" value="${id}">
                    <input type="hidden" name="price[]" value="${item.price}">
                    <input type="hidden" name="quantity[]" value="${item.qty}">
                    <div class="fw-bold">${item.name}</div>
                    <small class="text-muted">₹${item.price} x ${item.qty}</small>
                </td>
                <td class="text-end pt-3">
                    <div class="fw-bold mb-1">₹${subtotal.toLocaleString('en-IN', {minimumFractionDigits:2})}</div>
                    <div class="btn-group btn-group-sm rounded-pill shadow-sm">
                        <button type="button" class="btn btn-light border" onclick="updateQty(${id}, -1)"><i class="fa-solid fa-minus bg-transparent"></i></button>
                        <span class="btn btn-light border disabled px-3">${item.qty}</span>
                        <button type="button" class="btn btn-light border" onclick="updateQty(${id}, 1)"><i class="fa-solid fa-plus bg-transparent"></i></button>
                    </div>
                </td>
            </tr>
        `;
        tbody.append(tr);
    }

    if(hasItems) {
        $('#emptyCart').hide();
        $('#btnCheckout').prop('disabled', false);
    } else {
        $('#emptyCart').show();
        $('#btnCheckout').prop('disabled', true);
    }

    $('#cartTotal').text('₹' + total.toLocaleString('en-IN', {minimumFractionDigits:2}));
    $('#hiddenTotal').val(total);
}
</script>
