<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('collector');

// Get collector info
$userID = $_SESSION['userID'];
$coll_result = mysqli_query($conn, "
    SELECT c.*, u.name, u.email, u.tel, u.status
    FROM collector c
    JOIN user u ON c.userID = u.userID
    WHERE c.userID = $userID
");
$collector = mysqli_fetch_assoc($coll_result);
$collID = $collector['collID'];



// Milk today
$q1 = mysqli_query($conn, "SELECT COALESCE(SUM(quantity),0) FROM milk WHERE collID=$collID AND arvdate=CURDATE()");
$milk_today = mysqli_fetch_row($q1)[0];

// Milk this month
$q2 = mysqli_query($conn, "SELECT COALESCE(SUM(quantity),0) FROM milk WHERE collID=$collID AND MONTH(arvdate)=MONTH(CURDATE()) AND YEAR(arvdate)=YEAR(CURDATE())");
$milk_month = mysqli_fetch_row($q2)[0];

// Last payment
$q3 = mysqli_query($conn, "SELECT * FROM payment WHERE collID=$collID ORDER BY date DESC LIMIT 1");
$last_payment = mysqli_fetch_assoc($q3);

// Total payments
$q4 = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM payment WHERE collID=$collID");
$total_payments = mysqli_fetch_row($q4)[0];

// Breeders list
$breeders = mysqli_query($conn, "
    SELECT DISTINCT u.name, u.email, u.tel, b.brdID,
           COALESCE(SUM(m.quantity),0) as total_milk
    FROM milk m
    JOIN breeder b ON m.brdID = b.brdID
    JOIN user u ON b.userID = u.userID
    WHERE m.collID = $collID
    GROUP BY b.brdID
");

// Change requests
$my_requests = mysqli_query($conn, "
    SELECT * FROM change_request
    WHERE collID = $collID
    ORDER BY created_at DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Collector Dashboard | El Amir Dairy</title>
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
                <span class="sidebar-role">Collector</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="dashboard.php" class="nav-item active">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <p class="nav-section-title">My Account</p>
            <a href="view_payment.php" class="nav-item">
                <i class="fa fa-money-bill"></i> My Payments
            </a>
            <a href="change_request.php" class="nav-item">
                <i class="fa fa-pen-to-square"></i> Change Request
            </a>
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
                <h1>Collector Dashboard</h1>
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
                    <p>Total Payments Received</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-truck"></i></div>
                <div class="card-info">
                    <h3><?= $collector['area'] ?? 'N/A' ?></h3>
                    <p>My Area</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-car"></i></div>
                <div class="card-info">
                    <h3><?= $collector['vehicleType'] ?? 'N/A' ?></h3>
                    <p>Vehicle Type</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-weight-scale"></i></div>
                <div class="card-info">
                    <h3><?= $collector['carryingCapacity'] ?? '0' ?> L</h3>
                    <p>Carrying Capacity</p>
                </div>
            </div>
        </div>

        <!-- SALARY + RECENT MILK -->
        <div class="dash-row">

            <!-- SALARY CARD -->
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-money-bill-wave"></i> My Salary & Payments</h2>
                </div>
                <div class="salary-box">
                    <div class="salary-item">
                        <span> Salary</span>
                        <strong><?= number_format($collector['fix_salaire'] ?? 0, 2) ?> DA</strong>
                    </div>
                    <div class="salary-item">
                        <span>Price per Liter</span>
                        <strong><?= number_format($collector['litreprimofMG'] ?? 0, 2) ?> DA/L</strong>
                    </div>
                    <div class="salary-divider"></div>
                    <div class="salary-item">
                        <span>Last Payment</span>
                        <strong class="text-blue">
                            <?= $last_payment ? number_format($last_payment['amount'], 2).' DA' : 'No payments yet' ?>
                        </strong>
                    </div>
                    <div class="salary-item">
                        <span>Payment Date</span>
                        <strong><?= $last_payment ? $last_payment['date'] : '—' ?></strong>
                    </div>
                    <div class="salary-item">
                        <span>Payment Type</span>
                        <strong><?= $last_payment ? $last_payment['type'] : '—' ?></strong>
                    </div>
                    <div class="salary-divider"></div>
                    <div class="salary-item total">
                        <span>Total Received</span>
                        <strong class="text-blue"><?= number_format($total_payments, 2) ?> DA</strong>
                    </div>
                </div>
                <a href="view_payment.php" class="view-all-link" style="display:block;margin-top:15px;">
                    View All Payments →
                </a>
            </div>

        </div>

        <!-- BREEDERS + CHANGE REQUESTS -->
        <div class="dash-row">

            <!-- BREEDERS LIST -->
            <div class="box flex-2">
                <div class="box-header">
                    <h2><i class="fa fa-cow"></i> My Breeders</h2>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Total Milk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($breeders && mysqli_num_rows($breeders) > 0): ?>
                            <?php $i = 1; while ($b = mysqli_fetch_assoc($breeders)): ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= $b['name'] ?></td>
                                <td><?= $b['tel'] ?? '—' ?></td>
                                <td><span class="badge-pill blue"><?= number_format($b['total_milk'],1) ?> L</span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="empty-td">No breeders yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- CHANGE REQUESTS -->
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-pen-to-square"></i> Change Requests</h2>
                    <a href="change_request.php" class="btn-add">
                        <i class="fa fa-plus"></i> New
                    </a>
                </div>
                <?php if ($my_requests && mysqli_num_rows($my_requests) > 0): ?>
                    <?php while ($req = mysqli_fetch_assoc($my_requests)): ?>
                    <div class="request-row">
                        <div class="request-info">
                            <strong><?= $req['request_details'] ?? 'Change request' ?></strong>
                            <p><?= $req['created_at'] ?? '' ?></p>
                        </div>
                        <span class="status-badge <?=
                            $req['status'] == 'pending'  ? 'orange' :
                            ($req['status'] == 'accepted' ? 'green' : 'red') ?>">
                            <?= ucfirst($req['status']) ?>
                        </span>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-box">
                        <i class="fa fa-check-circle"></i>
                        <p>No requests yet</p>
                    </div>
                <?php endif; ?>
                <a href="change_request.php" class="view-all-link"
                   style="display:block;margin-top:15px;">
                    View All →
                </a>
            </div>

        </div>

    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>