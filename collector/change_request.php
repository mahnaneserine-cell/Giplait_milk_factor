<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('collector');

$userID = $_SESSION['userID'];
$coll   = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT collID FROM collector WHERE userID = $userID"
));
$collID = $coll['collID'];

$success = "";
$error   = "";

// ===== ADD REQUEST =====
if (isset($_POST['send_request'])) {
    $details = mysqli_real_escape_string($conn, trim($_POST['request_details']));
    $type    = mysqli_real_escape_string($conn, $_POST['request_type']);

    if (empty($details)) {
        $error = "Please describe your request!";
    } else {
        $sql = "INSERT INTO change_request (collID, request_details, request_type, status, created_at)
                VALUES ('$collID', '$details', '$type', 'pending', NOW())";
        if (mysqli_query($conn, $sql)) {
            $success = "Request sent successfully!";
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    }
}

// ===== DELETE REQUEST =====
if (isset($_GET['delete'])) {
    $id  = intval($_GET['delete']);
    $chk = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM change_request WHERE id=$id AND collID=$collID"
    ));
    if ($chk && $chk['status'] == 'pending') {
        mysqli_query($conn, "DELETE FROM change_request WHERE id=$id");
        $success = "Request deleted successfully!";
    } else {
        $error = "You can only delete pending requests!";
    }
}

// ===== GET MY REQUESTS =====
$requests = mysqli_query($conn, "
    SELECT * FROM change_request
    WHERE collID = $collID
    ORDER BY created_at DESC
");

$total    = mysqli_num_rows($requests);
$pending  = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM change_request WHERE collID=$collID AND status='pending'"
))[0];
$accepted = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM change_request WHERE collID=$collID AND status='accepted'"
))[0];
$refused  = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM change_request WHERE collID=$collID AND status='refused'"
))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Request | El Amir Dairy</title>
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
                <span class="sidebar-role">Collector</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="dashboard.php" class="nav-item">
                <i class="fa fa-gauge"></i> Dashboard
            </a>
            <p class="nav-section-title">My Account</p>
            <a href="view_payment.php" class="nav-item">
                <i class="fa fa-money-bill"></i> My Payments
            </a>
            <a href="change_request.php" class="nav-item active">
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

        <div class="topbar">
            <div>
                <h1><i class="fa fa-pen-to-square"></i> Change Requests</h1>
                <p>Send and manage your change requests</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert-success">
                <i class="fa fa-check-circle"></i> <?= $success ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fa fa-circle-exclamation"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- STATS -->
        <div class="cards-grid" style="grid-template-columns:repeat(4,1fr);
                                       margin-bottom:22px;">
            <div class="card">
                <div class="card-icon"><i class="fa fa-list"></i></div>
                <div class="card-info">
                    <h3><?= $total ?></h3>
                    <p>Total Requests</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon" style="background:#fff3e0;color:#e65100;">
                    <i class="fa fa-clock"></i>
                </div>
                <div class="card-info">
                    <h3><?= $pending ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon" style="background:#e8f5e9;color:#2e7d32;">
                    <i class="fa fa-check"></i>
                </div>
                <div class="card-info">
                    <h3><?= $accepted ?></h3>
                    <p>Accepted</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon" style="background:#ffebee;color:#c62828;">
                    <i class="fa fa-times"></i>
                </div>
                <div class="card-info">
                    <h3><?= $refused ?></h3>
                    <p>Refused</p>
                </div>
            </div>
        </div>

        <div class="dash-row" style="align-items:flex-start;">

            <!-- NEW REQUEST FORM -->
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-plus"></i> New Request</h2>
                </div>
                <form method="POST">

                    <div class="profile-form-group">
                        <label>Request Type</label>
                        <div class="input-icon">
                            <select name="request_type" required>
                                <option value="">-- Select Type --</option>
                                <option value="salary">Salary Change</option>
                                <option value="area">Area Change</option>
                                <option value="vehicle">Vehicle Change</option>
                                <option value="schedule">Breeder Change</option>
                                <option value="other">Other</option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>

                    <div class="profile-form-group">
                        <label>Request Details</label>
                        <textarea name="request_details"
                                  placeholder="Describe your request in detail..."
                                  rows="5" required
                                  class="request-textarea"></textarea>
                    </div>

                    <button type="submit" name="send_request" class="btn-profile-save">
                        <i class="fa fa-paper-plane"></i> Send Request
                    </button>

                </form>
            </div>

            <!-- REQUESTS TABLE -->
            <div class="box flex-2">
                <div class="box-header">
                    <h2><i class="fa fa-clock-rotate-left"></i> My Requests</h2>
                    <span class="badge-pill blue"><?= $total ?> total</span>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>Details</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        mysqli_data_seek($requests, 0);
                        if (mysqli_num_rows($requests) > 0):
                            while ($r = mysqli_fetch_assoc($requests)):
                        ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td>
                                <span class="badge-pill blue">
                                    <?= ucfirst($r['request_type'] ?? 'Other') ?>
                                </span>
                            </td>
                            <td class="td-details">
                                <?= htmlspecialchars(substr($r['request_details'], 0, 50)) ?>
                                <?= strlen($r['request_details']) > 50 ? '...' : '' ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <?php
                                $status = $r['status'];
                                $class  = match($status) {
                                    'pending'  => 'orange',
                                    'accepted' => 'green',
                                    'refused'  => 'red',
                                    default    => 'blue'
                                };
                                ?>
                                <span class="status-badge <?= $class ?>">
                                    <?= ucfirst($status) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($r['status'] == 'pending'): ?>
                                <a href="?delete=<?= $r['id'] ?>"
                                   class="btn-action delete"
                                   onclick="return confirm('Delete this request?')">
                                    <i class="fa fa-trash"></i>
                                </a>
                                <?php else: ?>
                                <span style="color:#bbb; font-size:12px;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php
                            endwhile;
                        else: ?>
                        <tr>
                            <td colspan="6" class="empty-td">No requests yet</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>