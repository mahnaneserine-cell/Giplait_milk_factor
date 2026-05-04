<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('breeder');

$userID = $_SESSION['userID'];

// Get breeder info
$brd_result = mysqli_query($conn, "SELECT * FROM breeder WHERE userID = $userID");
$breeder = mysqli_fetch_assoc($brd_result);
$brdID = $breeder['brdID'];

// Last payment
$q4 = mysqli_query($conn, "SELECT * FROM payment WHERE brdID=$brdID ORDER BY date DESC LIMIT 1");
$last_payment = mysqli_fetch_assoc($q4);

// Total payments
$q5 = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM payment WHERE brdID=$brdID");
$total_payments = mysqli_fetch_row($q5)[0];

// My collector
$collector_result = mysqli_query($conn, "
    SELECT u.name, u.tel, u.email, c.area, c.vehicletype
    FROM milk m
    JOIN collector c ON m.collID = c.collID
    JOIN user u ON c.userID = u.userID
    WHERE m.brdID = $brdID
    ORDER BY m.arvdate DESC
    LIMIT 1
");
$my_collector = mysqli_fetch_assoc($collector_result);
//change request 
$change_requests = mysqli_query($conn, 
 "SELECT * FROM change_request
  WHERE brdID = $brdID 
  ORDER BY created_at DESC
");

// Recent milk records
$recent_milk = mysqli_query($conn, "
    SELECT m.*, u.name as collector_name
    FROM milk m
    JOIN collector c ON m.collID = c.collID
    JOIN user u ON c.userID = u.userID
    WHERE m.brdID = $brdID
    ORDER BY m.arvdate DESC LIMIT 6
");

// Recent payments
$recent_payments = mysqli_query($conn, "
    SELECT * FROM payment
    WHERE brdID = $brdID
    ORDER BY date DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Breeder Dashboard | El Amir Dairy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            <div class="sidebar-avatar">
                <i class="fa fa-user"></i>
            </div>
            <div>
                <p class="sidebar-name"><?= $_SESSION['name'] ?></p>
                <span class="sidebar-role">Breeder</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="dashboard.php" class="nav-item active">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <p class="nav-section-title">My Data</p>
            <a href="view_payment.php" class="nav-item">
                <i class="fa fa-money-bill"></i> My Payments
            </a>
            <a href="change_request.php" class="nav-item">
                <i class="fa fa-pen-to-square"></i> Change Request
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

        <!-- TOPBAR -->
        <div class="topbar">
            <div>
                <h1>Breeder Dashboard</h1>
                <p>Welcome back, <strong><?= $_SESSION['name'] ?></strong>
                   — <?= date('l, d F Y') ?></p>
            </div>
            <div class="topbar-right">
                <div class="topbar-avatar">
                    <i class="fa fa-user-circle"></i>
                </div>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="cards-grid">
            <div class="card">
                <div class="card-icon"><i class="fa fa-money-bill"></i></div>
                <div class="card-info">
                    <h3><?= number_format($total_payments, 2) ?> DA</h3>
                    <p>Total Payments</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-money-bill-wave"></i></div>
                <div class="card-info">
                    <h3><?= $last_payment ? number_format($last_payment['amount'], 2).' DA' : '0 DA' ?></h3>
                    <p>Last Payment</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-truck"></i></div>
                <div class="card-info">
                    <h3><?= $my_collector ? $my_collector['name'] : 'N/A' ?></h3>
                    <p>My Collector</p>
                </div>
            </div>
        </div>

        <!-- COLLECTOR INFO + PAYMENTS -->
        <div class="dash-row">

            <!-- COLLECTOR CARD -->
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-truck"></i> My Collector</h2>
                </div>
                <?php if ($my_collector): ?>
                <div class="salary-box">
                    <div class="salary-item">
                        <span>Name</span>
                        <strong><?= $my_collector['name'] ?></strong>
                    </div>
                    <div class="salary-item">
                        <span>Phone</span>
                        <strong><?= $my_collector['tel'] ?? '—' ?></strong>
                    </div>
                    <div class="salary-item">
                        <span>Email</span>
                        <strong><?= $my_collector['email'] ?? '—' ?></strong>
                    </div>
                    <div class="salary-divider"></div>
                    <div class="salary-item">
                        <span>Area</span>
                        <strong><?= $my_collector['area'] ?? '—' ?></strong>
                    </div>
                    <div class="salary-item">
                        <span>Vehicle</span>
                        <strong><?= $my_collector['vehicletype'] ?? '—' ?></strong>
                    </div>
                </div>
                <?php else: ?>
                <div class="empty-box">
                    <i class="fa fa-truck"></i>
                    <p>No collector assigned yet</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- PAYMENTS -->
            <div class="box flex-2">
                <div class="box-header">
                    <h2><i class="fa fa-money-bill"></i> My Payments</h2>
                    <a href="view_payment.php" class="view-all-link">View All →</a>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_payments && mysqli_num_rows($recent_payments) > 0): ?>
                            <?php while ($p = mysqli_fetch_assoc($recent_payments)): ?>
                            <tr>
                                <td><?= $p['payID'] ?></td>
                                <td><span class="badge-pill blue"><?= number_format($p['amount'],2) ?> DA</span></td>
                                <td><?= $p['type'] ?></td>
                                <td><?= $p['date'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="empty-td">No payments yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <!-- TOTAL -->
                <div class="payment-total">
                    <span>Total Payments Received</span>
                    <strong><?= number_format($total_payments, 2) ?> DA</strong>
                </div>
            </div>

        </div>
    </main>
</div>

<script src="../assets/js/main.js"></script>
</body>
</html>