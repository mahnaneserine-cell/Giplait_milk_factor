<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('breeder');

$userID = $_SESSION['userID'];

// Get breeder ID
$brd = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT brdID FROM breeder WHERE userID = $userID"
));
$brdID = $brd['brdID'];

// ===== FILTERS =====
$where = "p.brdID = $brdID";

if (!empty($_GET['date_from'])) {
    $where .= " AND p.date >= '{$_GET['date_from']}'";
}
if (!empty($_GET['date_to'])) {
    $where .= " AND p.date <= '{$_GET['date_to']}'";
}
if (!empty($_GET['type'])) {
    $t = mysqli_real_escape_string($conn, $_GET['type']);
    $where .= " AND p.type = '$t'";
}

// ===== GET PAYMENTS =====
$payments = mysqli_query($conn, "
    SELECT p.*
    FROM payment p
    WHERE $where
    ORDER BY p.date DESC
");

// ===== TOTALS =====
$total = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(amount),0) FROM payment p WHERE $where"
))[0];

$count = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM payment p WHERE $where"
))[0];

$last = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM payment WHERE brdID=$brdID ORDER BY date DESC LIMIT 1"
));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments | El Amir Dairy</title>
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
                <span class="sidebar-role">Breeder</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="dashboard.php" class="nav-item">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <p class="nav-section-title">My Data</p>
            <a href="view_payment.php" class="nav-item active">
                <i class="fa fa-money-bill"></i> My Payments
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
                <h1><i class="fa fa-money-bill"></i> My Payments</h1>
                <p>View all your payment history</p>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="cards-grid" style="grid-template-columns: repeat(3,1fr);
                                       margin-bottom:22px;">
            <div class="card">
                <div class="card-icon"><i class="fa fa-money-bill-wave"></i></div>
                <div class="card-info">
                    <h3><?= number_format($total, 2) ?> DA</h3>
                    <p>Total Received</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-list"></i></div>
                <div class="card-info">
                    <h3><?= $count ?></h3>
                    <p>Total Payments</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-clock"></i></div>
                <div class="card-info">
                    <h3><?= $last ? number_format($last['amount'],2).' DA' : '—' ?></h3>
                    <p>Last Payment</p>
                </div>
            </div>
        </div>

        <!-- FILTERS -->
        <div class="box" style="margin-bottom:22px;">
            <div class="box-header">
                <h2><i class="fa fa-filter"></i> Filter Payments</h2>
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
                    <div class="profile-form-group">
                        <label>Payment Type</label>
                        <div class="input-icon">
                            <select name="type">
                                <option value="">-- All Types --</option>
                                <option value="cash"
                                    <?= ($_GET['type'] ?? '') == 'cash' ? 'selected' : '' ?>>
                                    Cash
                                </option>
                                <option value="bank"
                                    <?= ($_GET['type'] ?? '') == 'bank' ? 'selected' : '' ?>>
                                    Bank Transfer
                                </option>
                                <option value="check"
                                    <?= ($_GET['type'] ?? '') == 'check' ? 'selected' : '' ?>>
                                    Check
                                </option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                    <div class="filter-btns">
                        <button type="submit" class="btn-filter">
                            <i class="fa fa-search"></i> Search
                        </button>
                        <a href="view_payment.php" class="btn-filter-reset">
                            <i class="fa fa-rotate"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- TABLE -->
        <div class="box">
            <div class="box-header">
                <h2><i class="fa fa-table"></i> Payment History</h2>
                <span class="badge-pill blue"><?= $count ?> records</span>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($payments && mysqli_num_rows($payments) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                        <tr>
                            <td><?= $p['payID'] ?></td>
                            <td>
                                <span class="badge-pill green">
                                    <?= number_format($p['amount'], 2) ?> DA
                                </span>
                            </td>
                            <td>
                                <span class="badge-pill blue">
                                    <?= ucfirst($p['type']) ?>
                                </span>
                            </td>
                            <td><?= $p['date'] ?></td>
                            <td>
                                <span class="badge-pill green">
                                    <i class="fa fa-check"></i> Paid
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-td">
                                No payments found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- TOTAL ROW -->
            <div class="payment-total" style="margin-top:15px;">
                <span>Total for selected period</span>
                <strong><?= number_format($total, 2) ?> DA</strong>
            </div>
        </div>

    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
