<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('breeder'); // التأكد من أن المستخدم breeder

$userID = $_SESSION['userID'];
$brd    = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT brdID FROM breeder WHERE userID = $userID"
));
$brdID  = $brd['brdID'];

$success = "";
$error   = "";

// ===== ADD REQUEST =====
if (isset($_POST['send_request'])) {
    $details = mysqli_real_escape_string($conn, trim($_POST['request_details']));
    $type    = mysqli_real_escape_string($conn, $_POST['request_type']);

    if (empty($details)) {
        $error = "Please describe your request!";
    } else {
    
        $sql = "INSERT INTO change_request (brdID, request_details, request_type, status, created_at) 
                VALUES ('$brdID', '$details', '$type', 'pending', NOW())";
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
        "SELECT * FROM change_request WHERE id=$id AND brdID=$brdID"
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
    WHERE brdID = $brdID 
    ORDER BY created_at DESC
");

$total    = mysqli_num_rows($requests);
$pending  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE brdID=$brdID AND status='pending'"))[0];
$accepted = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE brdID=$brdID AND status='accepted'"))[0];
$refused  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM change_request WHERE brdID=$brdID AND status='refused'"))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Request | El Amir Dairy</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dash-body">
<div class="dash-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo"><img src="../assets/images/gpl.jpg" alt="Giplait"><span>El Amir Dairy</span></div>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><i class="fa fa-user"></i></div>
            <div>
                <p class="sidebar-name"><?= $_SESSION['name'] ?></p>
                <span class="sidebar-role">Breeder</span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Main</p>
            <a href="dashboard.php" class="nav-item"><i class="fa fa-gauge"></i> Dashboard</a>
            <p class="nav-section-title">My Account</p>
            <a href="view_payment.php" class="nav-item"><i class="fa fa-money-bill"></i> My Payments</a>
            <a href="change_request.php" class="nav-item active"><i class="fa fa-pen-to-square"></i> Change Request</a>
            <p class="nav-section-title">Account</p>
            <a href="../user/profile.php" class="nav-item"><i class="fa fa-user-gear"></i> Profile</a>
            <a href="../user/logout.php" class="nav-item logout"><i class="fa fa-right-from-bracket"></i> Logout</a>
        </nav>
    </aside>

    <main class="dash-main">
        <div class="topbar">
            <div>
                <h1><i class="fa fa-pen-to-square"></i> Change Requests</h1>
                <p>Send requests to update your breeder information</p>
            </div>
        </div>

        <?php if ($success): ?><div class="alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-error"><i class="fa fa-circle-exclamation"></i> <?= $error ?></div><?php endif; ?>

        <!-- STATS -->
        <div class="cards-grid" style="grid-template-columns:repeat(4,1fr); margin-bottom:22px;">
            <div class="card">
                <div class="card-icon"><i class="fa fa-list"></i></div>
                <div class="card-info"><h3><?= $total ?></h3><p>Total</p></div>
            </div>
            <div class="card">
                <div class="card-icon" style="background:#fff3e0;color:#e65100;"><i class="fa fa-clock"></i></div>
                <div class="card-info"><h3><?= $pending ?></h3><p>Pending</p></div>
            </div>
            <div class="card">
                <div class="card-icon" style="background:#e8f5e9;color:#2e7d32;"><i class="fa fa-check"></i></div>
                <div class="card-info"><h3><?= $accepted ?></h3><p>Accepted</p></div>
            </div>
            <div class="card">
                <div class="card-icon" style="background:#ffebee;color:#c62828;"><i class="fa fa-times"></i></div>
                <div class="card-info"><h3><?= $refused ?></h3><p>Refused</p></div>
            </div>
        </div>

        <div class="dash-row" style="align-items:flex-start;">
            <!-- NEW REQUEST FORM -->
            <div class="box flex-1">
                <div class="box-header"><h2><i class="fa fa-plus"></i> New Request</h2></div>
                <form method="POST">
                    <div class="profile-form-group">
                        <label>Request Type</label>
                        <div class="input-icon">
                           <select name="request_type" required>
                             <option value="">-- Select Type --</option>
                             <option value="price">Milk Price Change</option>
                             <option value="location">Location Change</option>
                             <option value="collector">Change Collector</option>
                             <option value="other">Other</option>
                           </select>
                           <i class="fa fa-caret-down"></i>
                        </div>   

                    </div>
                    <div class="profile-form-group">
                        <label>Request Details</label>
                        <textarea name="request_details"
                         placeholder="Describe your request..."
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
                <div class="box-header"><h2><i class="fa fa-clock-rotate-left"></i> My Requests</h2></div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th><th>Type</th><th>Details</th><th>Date</th><th>Status</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($requests) > 0): 
                                while ($r = mysqli_fetch_assoc($requests)): ?>
                        <tr>
                            <td><?= $r['id'] ?></td>
                            <td><span class="badge-pill blue"><?= ucfirst($r['request_type']) ?></span></td>
                            <td title="<?= htmlspecialchars($r['request_details']) ?>">
                                <?= htmlspecialchars(substr($r['request_details'], 0, 30)) ?>...
                            </td>
                            <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <?php $s = $r['status']; $cls = ($s=='pending'?'orange':($s=='accepted'?'green':'red')); ?>
                                <span class="status-badge <?= $cls ?>"><?= ucfirst($s) ?></span>
                            </td>
                            <td>
                                <?php if ($r['status'] == 'pending'): ?>
                                    <a href="?delete=<?= $r['id'] ?>" class="btn-action delete" onclick="return confirm('Delete?')"><i class="fa fa-trash"></i></a>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="6" class="empty-td">No requests found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>