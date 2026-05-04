<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('admin');

$success = "";
$error   = "";

// ===== ACCEPT =====
if (isset($_GET['accept'])) {
    $id = intval($_GET['accept']);
    mysqli_query($conn,
        "UPDATE change_request SET status='accepted' WHERE id=$id"
    );
    $success = "Request accepted successfully!";
}

// ===== REFUSE =====
if (isset($_GET['refuse'])) {
    $id = intval($_GET['refuse']);
    mysqli_query($conn,
        "UPDATE change_request SET status='refused' WHERE id=$id"
    );
    $success = "Request refused successfully!";
}

// ===== FILTERS =====
$filter_status = mysqli_real_escape_string($conn, $_GET['status'] ?? '');
$filter_type   = mysqli_real_escape_string($conn, $_GET['type'] ?? '');
$filter_role   = $_GET['role'] ?? '';

$where = "1=1";
if (!empty($filter_status)) $where .= " AND cr.status = '$filter_status'";
if (!empty($filter_type))   $where .= " AND cr.request_type = '$filter_type'";
if ($filter_role == 'collector') $where .= " AND cr.collID IS NOT NULL";
if ($filter_role == 'breeder')   $where .= " AND cr.brdID IS NOT NULL";

// ===== GET REQUESTS =====
$sql = "
    SELECT cr.*,
           uc.name as collector_name,
           ub.name as breeder_name
    FROM change_request cr
    LEFT JOIN collector c  ON cr.collID    = c.collID
    LEFT JOIN user uc      ON c.userID     = uc.userID
    LEFT JOIN breeder b    ON cr.brdID = b.brdID
    LEFT JOIN user ub      ON b.userID     = ub.userID
    WHERE $where
    ORDER BY cr.created_at DESC
";

$requests = mysqli_query($conn, $sql);

if (!$requests) {
    die("Query Error: " . mysqli_error($conn));
}

$total = mysqli_num_rows($requests);

$q_pending = mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE status='pending'");
$pending   = $q_pending ? mysqli_fetch_row($q_pending)[0] : 0;

$q_accepted = mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE status='accepted'");
$accepted   = $q_accepted ? mysqli_fetch_row($q_accepted)[0] : 0;

$q_refused = mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE status='refused'");
$refused   = $q_refused ? mysqli_fetch_row($q_refused)[0] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Requests | El Amir Dairy</title>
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
            <a href="dashboard.php" class="nav-item">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <p class="nav-section-title">Management</p>
            <a href="mng_coll.php" class="nav-item">
                <i class="fa fa-truck"></i> Collectors
            </a>
            <a href="mng_brd.php" class="nav-item">
                <i class="fa fa-cow"></i> Breeders
            </a>
            <a href="../payment/manage_payments.php" class="nav-item">
                <i class="fa fa-money-bill"></i> Payments
            </a>
            <a href="review_request.php" class="nav-item active">
                <i class="fa fa-bell"></i> Requests
                <?php if ($pending > 0): ?>
                    <span class="notif-badge"><?= $pending ?></span>
                <?php endif; ?>
            </a>
            <p class="nav-section-title">Operations</p>
            <a href="../milk/add_milk.php" class="nav-item">
                <i class="fa fa-plus"></i> Add Milk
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

    <!-- MAIN -->
    <main class="dash-main">

        <div class="topbar">
            <div>
                <h1><i class="fa fa-bell"></i> Change Requests</h1>
                <p>Review and manage all change requests</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert-success">
                <i class="fa fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>

        <!-- STATS CARDS -->
        <div class="cards-grid" style="grid-template-columns:repeat(4,1fr);
                                       margin-bottom:22px;">
            <div class="card">
                <div class="card-icon"><i class="fa fa-list"></i></div>
                <div class="card-info">
                    <h3><?= $total ?></h3>
                    <p>Total Requests</p>
                </div>
            </div>
            <div class="card" style="border-color:#e65100;">
                <div class="card-icon" style="background:#fff3e0;color:#e65100;">
                    <i class="fa fa-clock"></i>
                </div>
                <div class="card-info">
                    <h3><?= $pending ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            <div class="card" style="border-color:#2e7d32;">
                <div class="card-icon" style="background:#e8f5e9;color:#2e7d32;">
                    <i class="fa fa-check"></i>
                </div>
                <div class="card-info">
                    <h3><?= $accepted ?></h3>
                    <p>Accepted</p>
                </div>
            </div>
            <div class="card" style="border-color:#c62828;">
                <div class="card-icon" style="background:#ffebee;color:#c62828;">
                    <i class="fa fa-times"></i>
                </div>
                <div class="card-info">
                    <h3><?= $refused ?></h3>
                    <p>Refused</p>
                </div>
            </div>
        </div>

        <!-- FILTERS -->
        <div class="box" style="margin-bottom:22px;">
            <div class="box-header">
                <h2><i class="fa fa-filter"></i> Filter Requests</h2>
            </div>
            <form method="GET">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Status</label>
                        <div class="input-icon">
                            <select name="status">
                                <option value="">-- All Status --</option>
                                <option value="pending"
                                    <?= $filter_status=='pending'?'selected':'' ?>>
                                    Pending
                                </option>
                                <option value="accepted"
                                    <?= $filter_status=='accepted'?'selected':'' ?>>
                                    Accepted
                                </option>
                                <option value="refused"
                                    <?= $filter_status=='refused'?'selected':'' ?>>
                                    Refused
                                </option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Request Type</label>
                        <div class="input-icon">
                            <select name="type">
                                <option value="">-- All Types --</option>
                                <option value="salary"
                                    <?= $filter_type=='salary'?'selected':'' ?>>
                                    Salary
                                </option>
                                <option value="area"
                                    <?= $filter_type=='area'?'selected':'' ?>>
                                    Area
                                </option>
                                <option value="vehicle"
                                    <?= $filter_type=='vehicle'?'selected':'' ?>>
                                    Vehicle
                                </option>
                                <option value="collector"
                                    <?= $filter_type=='collector'?'selected':'' ?>>
                                    Collector
                                </option>
                                <option value="payment"
                                    <?= $filter_type=='payment'?'selected':'' ?>>
                                    Payment
                                </option>
                                <option value="milk"
                                    <?= $filter_type=='milk'?'selected':'' ?>>
                                    Milk
                                </option>
                                <option value="other"
                                    <?= $filter_type=='other'?'selected':'' ?>>
                                    Other
                                </option>
                            </select>
                            <i class="fa fa-list"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>From</label>
                        <div class="input-icon">
                            <select name="role">
                                <option value="">-- All --</option>
                                <option value="collector"
                                    <?= $filter_role=='collector'?'selected':'' ?>>
                                    Collectors
                                </option>
                                <option value="breeder"
                                    <?= $filter_role=='breeder'?'selected':'' ?>>
                                    Breeders
                                </option>
                            </select>
                            <i class="fa fa-user"></i>
                        </div>
                    </div>
                    <div class="filter-btns">
                        <button type="submit" class="btn-filter">
                            <i class="fa fa-search"></i> Search
                        </button>
                        <a href="review_request.php" class="btn-filter-reset">
                            <i class="fa fa-rotate"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- TABLE -->
        <div class="box">
            <div class="box-header">
                <h2><i class="fa fa-table"></i> All Requests</h2>
                <span class="badge-pill blue"><?= $total ?> total</span>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>From</th>
                        <th>Role</th>
                        <th>Type</th>
                        <th>Details</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    mysqli_data_seek($requests, 0);
                    if (mysqli_num_rows($requests) > 0):
                        while ($r = mysqli_fetch_assoc($requests)):
                            $name    = $r['collector_name'] ?? $r['breeder_name'] ?? '—';
                            $role    = !empty($r['collector_name']) ? 'Collector' : 'Breeder';
                            $roleClass = $role == 'Collector' ? 'blue' : 'green';
                            $statusClass = match($r['status']) {
                                'pending'  => 'orange',
                                'accepted' => 'green',
                                'refused'  => 'red',
                                default    => 'blue'
                            };
                    ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><strong><?= $name ?></strong></td>
                        <td>
                            <span class="badge-pill <?= $roleClass ?>">
                                <?= $role ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-pill blue">
                                <?= ucfirst($r['request_type'] ?? 'Other') ?>
                            </span>
                        </td>
                        <td class="td-details">
                            <?= htmlspecialchars(
                                substr($r['request_details'] ?? '', 0, 60)
                            ) ?>
                            <?= strlen($r['request_details'] ?? '') > 60 ? '...' : '' ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                        <td>
                            <span class="status-badge <?= $statusClass ?>">
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <?php if ($r['status'] == 'pending'): ?>
                                    <a href="?accept=<?= $r['id'] ?>"
                                       class="btn-action"
                                       style="background:#e8f5e9;color:#2e7d32;"
                                       title="Accept"
                                       onclick="return confirm('Accept this request?')">
                                        <i class="fa fa-check"></i>
                                    </a>
                                    <a href="?refuse=<?= $r['id'] ?>"
                                       class="btn-action"
                                       style="background:#ffebee;color:#c62828;"
                                       title="Refuse"
                                       onclick="return confirm('Refuse this request?')">
                                        <i class="fa fa-times"></i>
                                    </a>
                                <?php else: ?>
                                    <span style="color:#bbb;font-size:12px;">
                                        — Reviewed
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    else: ?>
                    <tr>
                        <td colspan="8" class="empty-td">No requests found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>