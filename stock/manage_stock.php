<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('admin');

$success = "";
$error   = "";

$MIN_LIMIT = 100;
$MAX_LIMIT = 50000000;
// ===== TODAY & MONTH TOTALS FOR ALERTS =====
$today_total = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity),0) FROM stock WHERE arvdate = CURDATE()"
))[0];

$month_total = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity),0) FROM stock
     WHERE MONTH(arvdate)=MONTH(CURDATE())
     AND YEAR(arvdate)=YEAR(CURDATE())"
))[0];

// ===== DELETE =====
if (isset($_GET['delete'])) {
    $stkID = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM stock WHERE stkID = $stkID");
    $success = "Record deleted successfully!";
}

// ===== FILTERS =====
$where = "1=1";
if (!empty($_GET['date_from'])) {
    $where .= " AND s.arvdate >= '{$_GET['date_from']}'";
}
if (!empty($_GET['date_to'])) {
    $where .= " AND s.arvdate <= '{$_GET['date_to']}'";
}

// ===== GET STOCK =====
$stocks = mysqli_query($conn, "
    SELECT s.stkID, s.quantity, s.arvdate,
           ub.name as breeder_name,
           uc.name as collector_name
    FROM stock s
    JOIN milk m    ON s.milkID  = m.milkID
    JOIN breeder b ON m.brdID   = b.brdID
    JOIN user ub   ON b.userID  = ub.userID
    JOIN collector c ON m.collID = c.collID
    JOIN user uc   ON c.userID  = uc.userID
    WHERE $where
    ORDER BY s.arvdate DESC
");

// TOTALS
$total_qty = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity),0) FROM stock s WHERE $where"
))[0];

$total_records = mysqli_num_rows($stocks);

$today_qty = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity),0) FROM stock WHERE arvdate = CURDATE()"
))[0];

$month_qty = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity),0) FROM stock
     WHERE MONTH(arvdate)=MONTH(CURDATE())
     AND YEAR(arvdate)=YEAR(CURDATE())"
))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Stock | El Amir Dairy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dash-body">
<div class="dash-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <img src="../assets/images/gpl.jpg" alt="Giplait">
            <span>El Amir Dairy</span>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><i class="fa fa-user"></i></div>
            <div>
                <p class="sidebar-name"><?= $_SESSION['name'] ?></p>
                <span class="sidebar-role">Administrator</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="../admin/dashboard.php" class="nav-item">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <p class="nav-section-title">Management</p>
            <a href="../admin/mng_coll.php" class="nav-item">
                <i class="fa fa-truck"></i> Collectors
            </a>
            <a href="../admin/mng_brd.php" class="nav-item">
                <i class="fa fa-cow"></i> Breeders
            </a>
            <a href="../payment/manage_payments.php" class="nav-item">
                <i class="fa fa-money-bill"></i> Payments
            </a>
            <a href="../admin/review_request.php" class="nav-item">
             <i class="fa fa-bell"></i> Requests
            </a>
            <p class="nav-section-title">Operations</p>
            <a href="../milk/add_milk.php" class="nav-item">
                <i class="fa fa-plus"></i> Add Milk
            </a>
            <a href="../milk/view_milk.php" class="nav-item">
                <i class="fa fa-eye"></i> View Milk
            </a>
            <a href="../stock/manage_stock.php" class="nav-item active">
                <i class="fa fa-box"></i> Stock
            </a>
            <p class="nav-section-title">Account</p>
            <a href="../user/profile.php" class="nav-item">
                <i class="fa fa-user-gear"></i> Profile
            </a>
            <a href="../user/logout.php" class="nav-item logout">
                <i class="fa fa-right-from-bracket"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="dash-main">

        <div class="topbar">
            <div>
                <h1><i class="fa fa-box"></i> Milk Stock</h1>
                <p>Raw milk inventory — updated automatically on each collection</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert-success">
                <i class="fa fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- WARNINGS -->
        <?php if ($today_total <= $MIN_LIMIT && $today_total > 0): ?>
        <div class="alert-warning">
            <i class="fa fa-triangle-exclamation"></i>
            <strong>Low Stock Warning!</strong>
            Today's collection is below <?= $MIN_LIMIT ?> L!
        </div>
        <?php endif; ?>

        <?php if ($today_total >= $MAX_LIMIT): ?> 
        <div class="alert-max">
            <i class="fa fa-circle-exclamation"></i>
            <strong>Maximum Stock Warning!</strong>
            Today's collection has reached <?= $MAX_LIMIT ?> L!
        </div>
        <?php endif; ?>

        <!-- STATS CARDS -->
        <div class="cards-grid" style="grid-template-columns:repeat(4,1fr);
                                       margin-bottom:22px;">
            <div class="card">
                <div class="card-icon"><i class="fa fa-list"></i></div>
                <div class="card-info">
                    <h3><?= $total_records ?></h3>
                    <p>Total Records</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-droplet"></i></div>
                <div class="card-info">
                    <h3><?= number_format($today_qty, 1) ?> L</h3>
                    <p>Collected Today</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-calendar"></i></div>
                <div class="card-info">
                    <h3><?= number_format($month_qty, 1) ?> L</h3>
                    <p>This Month</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-box"></i></div>
                <div class="card-info">
                    <h3><?= number_format($total_qty, 1) ?> L</h3>
                    <p>Total Stock</p>
                </div>
            </div>
        </div>

        <!-- FILTERS -->
        <div class="box" style="margin-bottom:22px;">
            <div class="box-header">
                <h2><i class="fa fa-filter"></i> Filter Records</h2>
            </div>
            <form method="GET">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Date From</label>
                        <div class="input-icon">
                            <input type="date" name="date_from"
                                   value="<?= $_GET['date_from'] ?? '' ?>">
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Date To</label>
                        <div class="input-icon">
                            <input type="date" name="date_to"
                                   value="<?= $_GET['date_to'] ?? '' ?>">
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                    <div class="filter-btns">
                        <button type="submit" class="btn-filter">
                            <i class="fa fa-search"></i> Search
                        </button>
                        <a href="mng_stock.php" class="btn-filter-reset">
                            <i class="fa fa-rotate"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- TABLE -->
        <div class="box">
            <div class="box-header">
                <h2><i class="fa fa-table"></i> Stock Records</h2>
                <a href="../milk/add_milk.php" class="btn-add">
                    <i class="fa fa-plus"></i> Add Milk
                </a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Breeder</th>
                        <th>Collector</th>
                        <th>Quantity</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    mysqli_data_seek($stocks, 0);
                    if (mysqli_num_rows($stocks) > 0):
                        while ($s = mysqli_fetch_assoc($stocks)):
                            if ($s['quantity'] <= $MIN_LIMIT) {
                                $status = 'Low';
                                $class  = 'orange';
                            } elseif ($s['quantity'] >= $MAX_LIMIT) {
                                $status = 'Max';
                                $class  = 'red';
                            } else {
                                $status = 'Normal';
                                $class  = 'green';
                            }
                    ?>
                    <tr>
                        <td><?= $s['stkID'] ?></td>
                        <td><?= $s['breeder_name'] ?></td>
                        <td><?= $s['collector_name'] ?></td>
                        <td>
                            <span class="badge-pill blue">
                                <?= number_format($s['quantity'], 1) ?> L
                            </span>
                        </td>
                        <td><?= $s['arvdate'] ?></td>
                        <td>
                            <span class="status-badge <?= $class ?>">
                                <?= $status ?>
                            </span>
                        </td>
                        <td>
                            <a href="?delete=<?= $s['stkID'] ?>"
                               class="btn-action delete"
                               onclick="return confirm('Delete this record?')">
                                <i class="fa fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    else: ?>
                    <tr>
                        <td colspan="7" class="empty-td">
                            No stock records yet —
                            <a href="../milk/add_milk.php">Add milk first</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- TOTAL -->
            <div class="payment-total" style="margin-top:15px;">
                <span>Total Quantity in Stock</span>
                <strong><?= number_format($total_qty, 1) ?> L</strong>
            </div>
        </div>

    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>