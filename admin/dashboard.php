<?php

include '../includes/db.php';

include '../includes/auth.php';

checkRole('admin');



$q1 = mysqli_query($conn, "SELECT COUNT(*) FROM collector");

$total_collectors = $q1 ? mysqli_fetch_row($q1)[0] : 0;



$q2 = mysqli_query($conn, "SELECT COUNT(*) FROM breeder");

$total_breeders = $q2 ? mysqli_fetch_row($q2)[0] : 0;



$q3 = mysqli_query($conn, "SELECT COALESCE(SUM(quantity),0) FROM milk WHERE arvdate = CURDATE()");

$milk_today = $q3 ? mysqli_fetch_row($q3)[0] : 0;



$q4 = mysqli_query($conn, "SELECT COALESCE(SUM(quantity),0) FROM milk WHERE MONTH(arvdate) = MONTH(CURDATE()) AND YEAR(arvdate) = YEAR(CURDATE())");

$milk_month = $q4 ? mysqli_fetch_row($q4)[0] : 0;



$q5 = mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) FROM payment");

$total_payments = $q5 ? mysqli_fetch_row($q5)[0] : 0;



$q6 = mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE status='pending'");

$pending_requests = $q6 ? mysqli_fetch_row($q6)[0] : 0;

$pending_users = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM user WHERE status='pending'"
))[0];


$recent_milk = mysqli_query($conn, "

    SELECT m.milkID, u.name as breeder_name, m.quantity, m.arvdate
    FROM milk m
    JOIN breeder b ON m.brdID = b.brdID
    JOIN user u ON b.userID = u.userID
    ORDER BY m.arvdate DESC LIMIT 5

");


$recent_payments = mysqli_query($conn, "
    SELECT p.payID, u.name as breeder_name, p.amount, p.date, p.type
    FROM payment p
    JOIN breeder b ON p.brdID = b.brdID
    JOIN user u ON b.userID = u.userID
    ORDER BY p.date DESC LIMIT 5
");
    
$change_requests = mysqli_query($conn, "
    SELECT cr.*,
           uc.name as collector_name,
           ub.name as breeder_name
    FROM change_request cr
    LEFT JOIN collector c ON cr.collID = c.collID
    LEFT JOIN user uc ON c.userID = uc.userID
    LEFT JOIN breeder b ON cr.brdID = b.brdID
    LEFT JOIN user ub ON b.userID = ub.userID
    WHERE cr.status = 'pending'
    LIMIT 5
");

$chart_data = [];
for ($i = 5; $i >= 0; $i--) {
    $row = mysqli_query($conn,
        "SELECT COALESCE(SUM(quantity),0) FROM milk
         WHERE MONTH(arvdate) = MONTH(DATE_SUB(CURDATE(), INTERVAL $i MONTH))
         AND YEAR(arvdate) = YEAR(DATE_SUB(CURDATE(), INTERVAL $i MONTH))"
    );
    $chart_data[] = [
        'month' => date('M', strtotime("-$i months")),
        'value' => $row ? (float)mysqli_fetch_row($row)[0] : 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | El Amir Dairy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dash-body">

<div class="dash-wrapper">

    <!-- ===== SIDEBAR ===== -->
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
                <span class="sidebar-role">Administrator</span>
            </div>
        </div>

        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="dashboard.php" class="nav-item active">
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
            <a href="review_request.php" class="nav-item">
             <i class="fa fa-bell"></i> Requests
            </a>

            <p class="nav-section-title">Operations</p>
            <a href="../milk/add_milk.php" class="nav-item">
                <i class="fa fa-droplet"></i> Add Milk
            </a>
            <a href="../milk/view_milk.php" class="nav-item">
                <i class="fa fa-eye"></i> View Milk
            </a>
            <a href="../stock/manage_stock.php" class="nav-item">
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

    <!-- ===== MAIN CONTENT ===== -->
    <main class="dash-main">

        <!-- TOP BAR -->
        <div class="topbar">
            <div>
                <h1>Admin Dashboard</h1>
                <p>Welcome back, <strong><?= $_SESSION['name'] ?></strong>
                   — <?= date('l, d F Y') ?></p>
            </div>
            <div class="topbar-right">
                <div class="topbar-notif">
                    <i class="fa fa-bell"></i>
                    <?php if ($pending_requests > 0): ?>
                        <span class="notif-badge"><?= $pending_requests ?></span>
                    <?php endif; ?>
                </div>
                <div class="topbar-avatar">
                    <i class="fa fa-user-circle"></i>
                </div>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="cards-grid">
            <div class="card blue">
                <div class="card-icon"><i class="fa fa-truck"></i></div>
                <div class="card-info">
                    <h3><?= $total_collectors ?></h3>
                    <p>Total Collectors</p>
                </div>
            </div>
            <div class="card green">
                <div class="card-icon"><i class="fa fa-cow"></i></div>
                <div class="card-info">
                    <h3><?= $total_breeders ?></h3>
                    <p>Total Breeders</p>
                </div>
            </div>
            <div class="card cyan">
                <div class="card-icon"><i class="fa fa-droplet"></i></div>
                <div class="card-info">
                    <h3><?= number_format($milk_today, 1) ?> L</h3>
                    <p>Milk Today</p>
                </div>
            </div>
            <div class="card teal">
                <div class="card-icon"><i class="fa fa-calendar"></i></div>
                <div class="card-info">
                    <h3><?= number_format($milk_month, 1) ?> L</h3>
                    <p>Milk This Month</p>
                </div>
            </div>
            <div class="card orange">
                <div class="card-icon"><i class="fa fa-money-bill"></i></div>
                <div class="card-info">
                    <h3><?= number_format($total_payments, 2) ?> DA</h3>
                    <p>Total Payments</p>
                </div>
            </div>
            <div class="card red">
                <div class="card-icon"><i class="fa fa-bell"></i></div>
                <div class="card-info">
                    <h3><?= $pending_requests ?></h3>
                    <p>Pending Requests</p>
                </div>
            </div>
            <div class="card" style="border-color:#e65100;">
                <div class="card-icon" style="background:#fff3e0;color:#e65100;">
                   <i class="fa fa-user-clock"></i>
                </div>
                <div class="card-info">
                  <h3><?= $pending_users ?></h3>
                  <p>Pending Users</p>
                </div>
            </div>    
        </div>

        <!-- CHART + REQUESTS -->
        <div class="dash-row">
            <div class="box flex-2">
                <div class="box-header">
                    <h2><i class="fa fa-chart-bar"></i> Monthly Milk Collection</h2>
                </div>
                <canvas id="milkChart" height="110"></canvas>
            </div>
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-bell"></i> Pending Requests</h2>
                    <?php if($pending_requests > 0): ?>
                        <span class="badge-pill red"><?= $pending_requests ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($change_requests && mysqli_num_rows($change_requests) > 0): ?>
                    <?php while ($req = mysqli_fetch_assoc($change_requests)): ?>
                    <div class="request-row">
                        <div class="request-info">
                            
                         <?php
                             $sender = !empty($req['collector_name'])
                              ? '🚛 ' . $req['collector_name']
                              : '🐄 ' . ($req['breeder_name'] ?? 'Unknown');
                           ?>
                           <strong><?= $sender ?></strong>
                           <p><?= htmlspecialchars(substr($req['request_details'] ?? 'Change request', 0, 40)) ?></p>
                        
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-box">
                        <i class="fa fa-check-circle"></i>
                        <p>No pending requests</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TABLES -->
        <div class="dash-row">
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-droplet"></i> Recent Milk Records</h2>
                    <a href="../milk/view_milk.php" class="view-all-link">View All →</a>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Breeder</th>
                            <th>Quantity</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_milk && mysqli_num_rows($recent_milk) > 0): ?>
                            <?php while ($m = mysqli_fetch_assoc($recent_milk)): ?>
                            <tr>
                                <td><?= $m['milkID'] ?></td>
                                <td><?= $m['breeder_name'] ?></td>
                                <td><span class="badge-pill blue"><?= $m['quantity'] ?> L</span></td>
                                <td><?= $m['arvdate'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="empty-td">No records yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-money-bill"></i> Recent Payments</h2>
                    <a href="manage_payments.php" class="view-all-link">View All →</a>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Breeder</th>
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
                                <td><?= $p['breeder_name'] ?></td>
                                <td><span class="badge-pill green"><?= number_format($p['amount'],2) ?> DA</span></td>
                                <td><?= $p['type'] ?></td>
                                <td><?= $p['date'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="empty-td">No payments yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('milkChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($chart_data, 'month')) ?>,
        datasets: [{
            label: 'Milk (L)',
            data: <?= json_encode(array_column($chart_data, 'value')) ?>,
            backgroundColor: 'rgba(21,101,192,0.15)',
            borderColor: '#1565c0',
            borderWidth: 2,
            borderRadius: 8,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f5f7fa' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
</body>
</html>