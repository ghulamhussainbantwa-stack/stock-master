<nav id="sidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-center py-4">
        <i class="fa-solid fa-boxes-stacked fa-2x text-primary me-2"></i>
        <h4 class="mb-0 fw-bold">StockMaster</h4>
    </div>

    <ul class="list-unstyled components mt-3">
        <?php $current_page = basename($_SERVER['PHP_SELF']); $dir = basename(dirname($_SERVER['PHP_SELF'])); ?>
        
        <li class="<?= ($dir == 'dashboard') ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/dashboard/index.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        </li>
        
        <?php if(has_permission(['Admin', 'Store Manager'])): ?>
            <p class="text-uppercase text-muted fw-bold small ms-3 mb-1 mt-3">Master Data</p>
            <li class="<?= ($dir == 'products') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>modules/products/index.php"><i class="fa-solid fa-box"></i> Products</a>
            </li>
            <li class="<?= ($dir == 'categories') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>modules/categories/index.php"><i class="fa-solid fa-tags"></i> Categories</a>
            </li>
            <li class="<?= ($dir == 'suppliers') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>modules/suppliers/index.php"><i class="fa-solid fa-truck-field"></i> Suppliers</a>
            </li>
            
            <p class="text-uppercase text-muted fw-bold small ms-3 mb-1 mt-3">Transactions</p>
            <li class="<?= ($dir == 'purchases') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>modules/purchases/index.php"><i class="fa-solid fa-cart-arrow-down"></i> Purchases (In)</a>
            </li>
            <li class="<?= ($dir == 'sales') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>modules/sales/index.php"><i class="fa-solid fa-file-invoice-dollar"></i> Sales (Out)</a>
            </li>
        <?php endif; ?>

        <p class="text-uppercase text-muted fw-bold small ms-3 mb-1 mt-3">Reports</p>
        <li class="<?= ($dir == 'reports') ? 'active' : '' ?>">
            <a href="<?= BASE_URL ?>modules/reports/index.php"><i class="fa-solid fa-chart-pie"></i> View Reports</a>
        </li>

        <?php if(has_permission(['Admin'])): ?>
            <p class="text-uppercase text-muted fw-bold small ms-3 mb-1 mt-3">Settings</p>
            <li class="<?= ($dir == 'users') ? 'active' : '' ?>">
                <a href="<?= BASE_URL ?>modules/users/index.php"><i class="fa-solid fa-users-gear"></i> Manage Users</a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
