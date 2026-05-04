<nav class="dash-navbar">
    <div class="dash-nav-logo">
        <img src="/Giplait_Milk_factory/assets/images/gpl.jpg" alt="Giplait">
        <span>El Amir Dairy</span>
    </div>

    <div class="dash-nav-links">

        <?php if ($_SESSION['role'] == 'admin'): ?>
            <a href="/Giplait_Milk_factory/admin/dashboard.php">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <a href="/Giplait_Milk_factory/admin/manage_collectors.php">
                <i class="fa fa-truck"></i> Collectors
            </a>
            <a href="/Giplait_Milk_factory/admin/manage_breeders.php">
                <i class="fa fa-cow"></i> Breeders
            </a>
            <a href="/Giplait_Milk_factory/admin/manage_payments.php">
                <i class="fa fa-money-bill"></i> Payments
            </a>
            <a href="/Giplait_Milk_factory/stock/manage_stock.php">
                <i class="fa fa-box"></i> Stock
            </a>

        <?php elseif ($_SESSION['role'] == 'collector'): ?>
            <a href="/Giplait_Milk_factory/collector/dashboard.php">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <a href="/Giplait_Milk_factory/milk/add_milk.php">
                <i class="fa fa-droplet"></i> Add Milk
            </a>
            <a href="/Giplait_Milk_factory/milk/view_milk.php">
                <i class="fa fa-eye"></i> View Milk
            </a>
            <a href="/Giplait_Milk_factory/collector/view_payment.php">
                <i class="fa fa-money-bill"></i> My Payment
            </a>
            <a href="/Giplait_Milk_factory/collector/change_request.php">
                <i class="fa fa-pen"></i> Change Request
            </a>

        <?php elseif ($_SESSION['role'] == 'breeder'): ?>
            <a href="/Giplait_Milk_factory/breeder/dashboard.php">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <a href="/Giplait_Milk_factory/milk/view_milk.php">
                <i class="fa fa-droplet"></i> My Milk
            </a>
            <a href="/Giplait_Milk_factory/breeder/view_payment.php">
                <i class="fa fa-money-bill"></i> My Payment
            </a>

        <?php endif; ?>

    </div>

    <div class="dash-nav-user">
        <i class="fa fa-user-circle"></i>
        <span><?= $_SESSION['name'] ?></span>
        <a href="/Giplait_Milk_factory/user/logout.php" class="btn-logout">
            <i class="fa fa-right-from-bracket"></i> Logout
        </a>
    </div>
</nav>