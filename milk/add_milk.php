<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('admin');

$userID = $_SESSION['userID'];
$success = "";
$error   = "";

// Get admin ID
$admin_result = mysqli_query($conn, "SELECT admID FROM admin WHERE userID = $userID");
$admin = mysqli_fetch_assoc($admin_result);
$admID = $admin['admID'];

// Get all breeders
$breeders = mysqli_query($conn, "
    SELECT b.brdID, u.name
    FROM breeder b
    JOIN user u ON b.userID = u.userID
    ORDER BY u.name
");

// Get all collectors
$collectors = mysqli_query($conn, "
    SELECT c.collID, u.name
    FROM collector c
    JOIN user u ON c.userID = u.userID
    ORDER BY u.name
");

// ===== ADD MILK =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brdID          = intval($_POST['brdID']);
    $collID         = intval($_POST['collID']);
    $quantity       = floatval($_POST['quantity']);
    $matiere_grasse = floatval($_POST['matiere_grasse']);
    $arvdate        = $_POST['arvdate'];

    if ($quantity <= 0) {
        $error = "Quantity must be greater than 0!";
    } elseif (empty($arvdate)) {
        $error = "Please select a collection date!";
    } else {
        $sql = "INSERT INTO milk (quantity, brdID, arvdate, collID, matiere_grasse)
                VALUES ('$quantity', '$brdID', '$arvdate', '$collID', '$matiere_grasse')";

        if (mysqli_query($conn, $sql)) {
            $milkID = mysqli_insert_id($conn);
            //add to stock
             mysqli_query($conn,
                "INSERT INTO stock (milkID, quantity, arvdate)
                VALUES ('$milkID', '$quantity', '$arvdate')"
            );
            // Update breeder total milk
            mysqli_query($conn,
                "UPDATE breeder SET milkquantity = milkquantity + $quantity
                 WHERE brdID = $brdID"
            );
            $success = "Milk record added successfully!";
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    }
}

// Get recent records
$recent = mysqli_query($conn, "
    SELECT m.milkID, m.quantity, m.matiere_grasse, m.arvdate,
           ub.name as breeder_name,
           uc.name as collector_name
    FROM milk m
    JOIN breeder b   ON m.brdID  = b.brdID
    JOIN user ub     ON b.userID = ub.userID
    JOIN collector c ON m.collID = c.collID
    JOIN user uc     ON c.userID = uc.userID
    ORDER BY m.milkID DESC LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Milk | El Amir Dairy</title>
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
            <a href="add_milk.php" class="nav-item active">
                <i class="fa fa-droplet"></i> Add Milk
            </a>
            <a href="view_milk.php" class="nav-item">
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
                <h1><i class="fa fa-droplet"></i> Add Milk Record</h1>
                <p>Register a new milk collection entry</p>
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

        <div class="dash-row" style="align-items: flex-start;">

            <!-- FORM -->
            <div class="box flex-1">
                <div class="box-header">
                    <h2><i class="fa fa-plus"></i> New Milk Entry</h2>
                </div>
                <form method="POST">

                    <div class="profile-form-group">
                        <label><i class="fa fa-cow"></i> Breeder</label>
                        <div class="input-icon">
                            <select name="brdID" required>
                                <option value="">-- Select Breeder --</option>
                                <?php
                                mysqli_data_seek($breeders, 0);
                                while ($b = mysqli_fetch_assoc($breeders)): ?>
                                    <option value="<?= $b['brdID'] ?>">
                                        <?= $b['name'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <i class="fa fa-cow"></i>
                        </div>
                    </div>

                    <div class="profile-form-group">
                        <label><i class="fa fa-truck"></i> Collector</label>
                        <div class="input-icon">
                            <select name="collID" required>
                                <option value="">-- Select Collector --</option>
                                <?php while ($c = mysqli_fetch_assoc($collectors)): ?>
                                    <option value="<?= $c['collID'] ?>">
                                        <?= $c['name'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <i class="fa fa-truck"></i>
                        </div>
                    </div>

                    <div class="profile-form-group">
                        <label><i class="fa fa-droplet"></i> Quantity (Litres)</label>
                        <div class="input-icon">
                            <input type="number" name="quantity"
                                   placeholder="Ex: 150.5"
                                   step="0.1" min="0" required>
                            <i class="fa fa-droplet"></i>
                        </div>
                    </div>

                    <div class="profile-form-group">
                        <label><i class="fa fa-flask"></i> Matière Grasse (%)</label>
                        <div class="input-icon">
                            <input type="number" name="matiere_grasse"
                                   placeholder="Ex: 3.5"
                                   step="0.01" min="0" max="100">
                            <i class="fa fa-flask"></i>
                        </div>
                    </div>

                    <div class="profile-form-group">
                        <label><i class="fa fa-calendar"></i> Collection Date</label>
                        <div class="input-icon">
                            <input type="date" name="arvdate"
                                   value="<?= date('Y-m-d') ?>" required>
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>

                    <button type="submit" class="btn-profile-save">
                        <i class="fa fa-floppy-disk"></i> Save Record
                    </button>

                </form>
            </div>

            <!-- SUMMARY CARDS -->
            <div class="flex-1">
                <?php
                $today = mysqli_fetch_row(mysqli_query($conn,
                    "SELECT COALESCE(SUM(quantity),0) FROM milk WHERE arvdate=CURDATE()"
                ))[0];
                $month = mysqli_fetch_row(mysqli_query($conn,
                    "SELECT COALESCE(SUM(quantity),0) FROM milk
                     WHERE MONTH(arvdate)=MONTH(CURDATE())
                     AND YEAR(arvdate)=YEAR(CURDATE())"
                ))[0];
                $total_records = mysqli_fetch_row(mysqli_query($conn,
                    "SELECT COUNT(*) FROM milk"
                ))[0];
                ?>
                <div class="box" style="margin-bottom:18px;">
                    <div class="box-header">
                        <h2><i class="fa fa-chart-simple"></i> Quick Stats</h2>
                    </div>
                    <div class="quick-stats">
                        <div class="quick-stat-item">
                            <div class="quick-stat-icon">
                                <i class="fa fa-droplet"></i>
                            </div>
                            <div>
                                <h4><?= number_format($today, 1) ?> L</h4>
                                <p>Collected Today</p>
                            </div>
                        </div>
                        <div class="quick-stat-item">
                            <div class="quick-stat-icon">
                                <i class="fa fa-calendar"></i>
                            </div>
                            <div>
                                <h4><?= number_format($month, 1) ?> L</h4>
                                <p>This Month</p>
                            </div>
                        </div>
                        <div class="quick-stat-item">
                            <div class="quick-stat-icon">
                                <i class="fa fa-list"></i>
                            </div>
                            <div>
                                <h4><?= $total_records ?></h4>
                                <p>Total Records</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RECENT RECORDS TABLE -->
        <div class="box">
            <div class="box-header">
                <h2><i class="fa fa-clock-rotate-left"></i> Recent Milk Records</h2>
                <a href="view_milk.php" class="view-all-link">View All →</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Breeder</th>
                        <th>Collector</th>
                        <th>Quantity</th>
                        <th>Mat. Grasse</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
                        <?php while ($r = mysqli_fetch_assoc($recent)): ?>
                        <tr>
                            <td><?= $r['milkID'] ?></td>
                            <td><?= $r['breeder_name'] ?></td>
                            <td><?= $r['collector_name'] ?></td>
                            <td>
                                <span class="badge-pill blue">
                                    <?= $r['quantity'] ?> L
                                </span>
                            </td>
                            <td>
                                <span class="badge-pill green">
                                    <?= $r['matiere_grasse'] ?? '—' ?> %
                                </span>
                            </td>
                            <td><?= $r['arvdate'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-td">No records yet</td>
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