<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('admin');

$success = "";
$error   = "";

// Get admin ID
$admin = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT admID FROM admin WHERE userID = {$_SESSION['userID']}"
));
$admID = $admin['admID'];

// ===== DELETE =====
if (isset($_GET['delete'])) {
    $payID = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM payment WHERE payID = $payID");
    $success = "Payment deleted successfully!";
}

// ===== ADD MANUAL PAYMENT =====
if (isset($_POST['add_payment'])) {
    $type   = mysqli_real_escape_string($conn, $_POST['type']);
    $amount = floatval($_POST['amount']);
    $date   = $_POST['date'];
    $target = $_POST['target']; // breeder or collector
    $targetID = intval($_POST['targetID']);

    if ($target == 'breeder') {
        mysqli_query($conn,
            "INSERT INTO payment (brdID, admID, amount, date, type)
             VALUES ('$targetID', '$admID', '$amount', '$date', '$type')"
        );
    } else {
        mysqli_query($conn,
            "INSERT INTO payment (collID, admID, amount, date, type)
             VALUES ('$targetID', '$admID', '$amount', '$date', '$type')"
        );
    }
    $success = "Payment added successfully!";
}

// ===== AUTO CALCULATE BREEDER PAYMENT =====
if (isset($_POST['calc_breeder'])) {
    $brdID     = intval($_POST['brdID']);
    $price_per_liter = floatval($_POST['price_per_liter']);
    $date      = $_POST['date'];
    $type      = mysqli_real_escape_string($conn, $_POST['type']);

    // Get total milk for this month
    $milk = mysqli_fetch_row(mysqli_query($conn,
        "SELECT COALESCE(SUM(quantity),0) FROM milk
         WHERE brdID=$brdID
         AND MONTH(arvdate)=MONTH('$date')
         AND YEAR(arvdate)=YEAR('$date')"
    ))[0];

    $amount = $milk * $price_per_liter;

    if ($amount > 0) {
        mysqli_query($conn,
            "INSERT INTO payment (brdID, admID, amount, date, type)
             VALUES ('$brdID', '$admID', '$amount', '$date', '$type')"
        );
        $success = "Breeder payment calculated: {$amount} DA for {$milk} L";
    } else {
        $error = "No milk records found for this breeder this month!";
    }
}

// ===== AUTO CALCULATE COLLECTOR PAYMENT =====
if (isset($_POST['calc_collector'])) {
    $collID = intval($_POST['collID']);
    $date   = $_POST['date'];
    $type   = mysqli_real_escape_string($conn, $_POST['type']);

    $price_per_liter     = 50;    // 50 DA per liter
    $transport_per_liter = 5;     // 5 DA per liter for transport
    $fat_threshold       = 34;    // 34 g/L reference fat content
    $fat_bonus_rate      = 0.20;  // 0.20 DA per liter per g/L above/below threshold

    // Get milk collected this month
    $milk = mysqli_fetch_row(mysqli_query($conn,
        "SELECT COALESCE(SUM(quantity),0) FROM milk
         WHERE collID=$collID
         AND MONTH(arvdate)=MONTH('$date')
         AND YEAR(arvdate)=YEAR('$date')"
    ))[0];

    // Base payment: 50 DA/L + 5 DA/L transport
    $base_payment = $milk * ($price_per_liter + $transport_per_liter);

    // Quarterly fat bonus (every 3 months)
    $month = date('n', strtotime($date));
    $fat_bonus = 0;
    $fat_msg   = "";

    if ($month % 3 == 0) {
        // Get total milk over last 3 months
        $quarterly_milk = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COALESCE(SUM(quantity),0) FROM milk
             WHERE collID=$collID
             AND arvdate BETWEEN DATE_SUB('$date', INTERVAL 3 MONTH) AND '$date'"
        ))[0];

        // Get average fat content (mg field) over last 3 months
        // assuming your milk table has a fat/mg column — adjust 'mg' to your real column name
        $avg_fat = mysqli_fetch_row(mysqli_query($conn,
         "SELECT COALESCE(AVG(matiere_grasse),0) FROM milk
          WHERE collID=$collID
          AND arvdate BETWEEN DATE_SUB('$date', INTERVAL 3 MONTH) AND '$date'"
        ))[0];

        $fat_diff = $avg_fat - $fat_threshold; // positive = above, negative = below

        // 0.20 DA per liter for each g/L difference (+ or -)
        $fat_bonus = $quarterly_milk * $fat_diff * $fat_bonus_rate;

        if ($fat_diff > 0) {
            $fat_msg = " + quarterly fat bonus: +{$fat_bonus} DA"
                     . " (avg fat: {$avg_fat} g/L, +{$fat_diff} g/L above threshold)";
        } elseif ($fat_diff < 0) {
            $fat_msg = " - quarterly fat penalty: {$fat_bonus} DA"
                     . " (avg fat: {$avg_fat} g/L, {$fat_diff} g/L below threshold)";
        } else {
            $fat_msg = " (avg fat exactly at threshold: {$fat_threshold} g/L)";
        }
    }

    $amount = $base_payment + $fat_bonus;
    if ($amount < 0) $amount = 0; // prevent negative payment

    mysqli_query($conn,
        "INSERT INTO payment (collID, admID, amount, date, type)
         VALUES ('$collID', '$admID', '$amount', '$date', '$type')"
    );

    $success = "Collector payment: {$amount} DA"
             . " ({$milk} L × " . ($price_per_liter + $transport_per_liter) . " DA)"
             . $fat_msg;
}

// ===== EDIT =====
if (isset($_POST['edit_payment'])) {
    $payID  = intval($_POST['payID']);
    $amount = floatval($_POST['amount']);
    $date   = $_POST['date'];
    $type   = mysqli_real_escape_string($conn, $_POST['type']);

    mysqli_query($conn,
        "UPDATE payment SET amount='$amount', date='$date', type='$type'
         WHERE payID=$payID"
    );
    $success = "Payment updated successfully!";
}

// ===== FILTERS =====
$where = "1=1";
if (!empty($_GET['date_from'])) $where .= " AND p.date >= '{$_GET['date_from']}'";
if (!empty($_GET['date_to']))   $where .= " AND p.date <= '{$_GET['date_to']}'";
if (!empty($_GET['type']))      $where .= " AND p.type = '{$_GET['type']}'";
if (!empty($_GET['target'])) {
    if ($_GET['target'] == 'breeder')   $where .= " AND p.brdID IS NOT NULL";
    if ($_GET['target'] == 'collector') $where .= " AND p.collID IS NOT NULL";
}

// ===== GET PAYMENTS =====
$payments = mysqli_query($conn, "
    SELECT p.*,
           ub.name as breeder_name,
           uc.name as collector_name
    FROM payment p
    LEFT JOIN breeder b  ON p.brdID  = b.brdID
    LEFT JOIN user ub    ON b.userID = ub.userID
    LEFT JOIN collector c ON p.collID = c.collID
    LEFT JOIN user uc    ON c.userID = uc.userID
    WHERE $where
    ORDER BY p.date DESC
");

$total_amount = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(p.amount),0) FROM payment p WHERE $where"
))[0];

$total_count = mysqli_num_rows($payments);

// For dropdowns
$breeders_list   = mysqli_query($conn,
    "SELECT b.brdID, u.name FROM breeder b JOIN user u ON b.userID=u.userID ORDER BY u.name"
);
$collectors_list = mysqli_query($conn,
    "SELECT c.collID, u.name FROM collector c JOIN user u ON c.userID=u.userID ORDER BY u.name"
);

// Edit record
$edit_record = null;
if (isset($_GET['edit'])) {
    $editID = intval($_GET['edit']);
    $edit_record = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT p.*, ub.name as breeder_name, uc.name as collector_name
         FROM payment p
         LEFT JOIN breeder b ON p.brdID = b.brdID
         LEFT JOIN user ub ON b.userID = ub.userID
         LEFT JOIN collector c ON p.collID = c.collID
         LEFT JOIN user uc ON c.userID = uc.userID
         WHERE p.payID = $editID"
    ));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments | El Amir Dairy</title>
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
            <a href="manage_payments.php" class="nav-item active">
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
                <h1><i class="fa fa-money-bill"></i> Manage Payments</h1>
                <p>Calculate and manage all payments</p>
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
        <div class="cards-grid" style="grid-template-columns:repeat(3,1fr);
                                       margin-bottom:22px;">
            <div class="card">
                <div class="card-icon"><i class="fa fa-list"></i></div>
                <div class="card-info">
                    <h3><?= $total_count ?></h3>
                    <p>Total Payments</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-money-bill-wave"></i></div>
                <div class="card-info">
                    <h3><?= number_format($total_amount, 2) ?> DA</h3>
                    <p>Total Amount</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fa fa-calendar"></i></div>
                <div class="card-info">
                    <h3><?= date('F Y') ?></h3>
                    <p>Current Period</p>
                </div>
            </div>
        </div>

        <!-- TABS -->
        <div class="payment-tabs">
            <button class="tab-btn active" onclick="showTab('auto_breeder')">
                <i class="fa fa-cow"></i> Auto Breeder
            </button>
            <button class="tab-btn" onclick="showTab('auto_collector')">
                <i class="fa fa-truck"></i> Auto Collector
            </button>
            <button class="tab-btn" onclick="showTab('manual')">
                <i class="fa fa-plus"></i> Manual Payment
            </button>
            <?php if ($edit_record): ?>
            <button class="tab-btn active" onclick="showTab('edit_tab')">
                <i class="fa fa-pen"></i> Edit Payment
            </button>
            <?php endif; ?>
        </div>

        <!-- TAB: AUTO BREEDER -->
        <div id="auto_breeder" class="tab-content box" style="margin-bottom:22px;">
            <div class="box-header">
                <h2><i class="fa fa-cow"></i> Calculate Breeder Payment</h2>
            </div>
            <p style="color:#888;font-size:13px;margin-bottom:18px;">
                Automatically calculates payment based on milk quantity × price per liter
            </p>
            <form method="POST">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Breeder</label>
                        <div class="input-icon">
                            <select name="brdID" required>
                                <option value="">-- Select Breeder --</option>
                                <?php
                                mysqli_data_seek($breeders_list, 0);
                                while ($b = mysqli_fetch_assoc($breeders_list)): ?>
                                    <option value="<?= $b['brdID'] ?>">
                                        <?= $b['name'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <i class="fa fa-cow"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Price per Liter (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="price_per_liter"
                                   step="0.01" placeholder="Ex: 45" required>
                            <i class="fa fa-droplet"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Payment Month</label>
                        <div class="input-icon">
                            <input type="date" name="date"
                                   value="<?= date('Y-m-d') ?>" required>
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Payment Type</label>
                        <div class="input-icon">
                            <select name="type" required>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="check">Check</option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                </div>
                <button type="submit" name="calc_breeder" class="btn-profile-save"
                        style="width:auto;padding:10px 25px;">
                    <i class="fa fa-calculator"></i> Calculate & Save
                </button>
            </form>
        </div>

        <!-- TAB: AUTO COLLECTOR -->
        <div id="auto_collector" class="tab-content box"
             style="margin-bottom:22px;display:none;">
            <div class="box-header">
                <h2><i class="fa fa-truck"></i> Calculate Collector Payment</h2>
            </div>
            <p style="color:#888;font-size:13px;margin-bottom:18px;">
                Fixed salary + (milk collected × price per liter).
                Every 3 months: +5% quarterly bonus on total milk collected.
            </p>
            <form method="POST">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Collector</label>
                        <div class="input-icon">
                            <select name="collID" required>
                                <option value="">-- Select Collector --</option>
                                <?php
                                mysqli_data_seek($collectors_list, 0);
                                while ($c = mysqli_fetch_assoc($collectors_list)): ?>
                                    <option value="<?= $c['collID'] ?>">
                                        <?= $c['name'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <i class="fa fa-truck"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Payment Month</label>
                        <div class="input-icon">
                            <input type="date" name="date"
                                   value="<?= date('Y-m-d') ?>" required>
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Payment Type</label>
                        <div class="input-icon">
                            <select name="type" required>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="check">Check</option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                </div>
                <button type="submit" name="calc_collector" class="btn-profile-save"
                        style="width:auto;padding:10px 25px;">
                    <i class="fa fa-calculator"></i> Calculate & Save
                </button>
            </form>
        </div>

        <!-- TAB: MANUAL -->
        <div id="manual" class="tab-content box"
             style="margin-bottom:22px;display:none;">
            <div class="box-header">
                <h2><i class="fa fa-plus"></i> Add Manual Payment</h2>
            </div>
            <form method="POST">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Payment For</label>
                        <div class="input-icon">
                            <select name="target" required id="targetSelect"
                                    onchange="updateTargetList()">
                                <option value="">-- Select --</option>
                                <option value="breeder">Breeder</option>
                                <option value="collector">Collector</option>
                            </select>
                            <i class="fa fa-user"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Select Person</label>
                        <div class="input-icon">
                            <select name="targetID" required id="targetList">
                                <option value="">-- Select target first --</option>
                            </select>
                            <i class="fa fa-id-card"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Amount (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="amount"
                                   step="0.01" placeholder="0.00" required>
                            <i class="fa fa-money-bill"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Date</label>
                        <div class="input-icon">
                            <input type="date" name="date"
                                   value="<?= date('Y-m-d') ?>" required>
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Type</label>
                        <div class="input-icon">
                            <select name="type" required>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="check">Check</option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                </div>
                <button type="submit" name="add_payment" class="btn-profile-save"
                        style="width:auto;padding:10px 25px;">
                    <i class="fa fa-floppy-disk"></i> Save Payment
                </button>
            </form>
        </div>

        <!-- TAB: EDIT -->
        <?php if ($edit_record): ?>
        <div id="edit_tab" class="tab-content box" style="margin-bottom:22px;">
            <div class="box-header">
                <h2><i class="fa fa-pen"></i> Edit Payment #<?= $edit_record['payID'] ?></h2>
                <a href="mng_payment.php" class="view-all-link">✕ Cancel</a>
            </div>
            <form method="POST">
                <input type="hidden" name="payID" value="<?= $edit_record['payID'] ?>">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Recipient</label>
                        <div class="input-icon">
                            <input type="text"
                                   value="<?= $edit_record['breeder_name'] ?? $edit_record['collector_name'] ?>"
                                   disabled>
                            <i class="fa fa-user"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Amount (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="amount" step="0.01"
                                   value="<?= $edit_record['amount'] ?>" required>
                            <i class="fa fa-money-bill"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Date</label>
                        <div class="input-icon">
                            <input type="date" name="date"
                                   value="<?= $edit_record['date'] ?>" required>
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Type</label>
                        <div class="input-icon">
                            <select name="type">
                                <option value="cash"
                                    <?= $edit_record['type']=='cash'?'selected':'' ?>>Cash</option>
                                <option value="bank"
                                    <?= $edit_record['type']=='bank'?'selected':'' ?>>Bank Transfer</option>
                                <option value="check"
                                    <?= $edit_record['type']=='check'?'selected':'' ?>>Check</option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                </div>
                <button type="submit" name="edit_payment" class="btn-profile-save"
                        style="width:auto;padding:10px 25px;">
                    <i class="fa fa-floppy-disk"></i> Save Changes
                </button>
            </form>
        </div>
        <?php endif; ?>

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
                        <label>Type</label>
                        <div class="input-icon">
                            <select name="type">
                                <option value="">-- All Types --</option>
                                <option value="cash"
                                    <?= ($_GET['type']??'')=='cash'?'selected':'' ?>>Cash</option>
                                <option value="bank"
                                    <?= ($_GET['type']??'')=='bank'?'selected':'' ?>>Bank</option>
                                <option value="check"
                                    <?= ($_GET['type']??'')=='check'?'selected':'' ?>>Check</option>
                            </select>
                            <i class="fa fa-tag"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>For</label>
                        <div class="input-icon">
                            <select name="target">
                                <option value="">-- All --</option>
                                <option value="breeder"
                                    <?= ($_GET['target']??'')=='breeder'?'selected':'' ?>>Breeders</option>
                                <option value="collector"
                                    <?= ($_GET['target']??'')=='collector'?'selected':'' ?>>Collectors</option>
                            </select>
                            <i class="fa fa-user"></i>
                        </div>
                    </div>
                    <div class="filter-btns">
                        <button type="submit" class="btn-filter">
                            <i class="fa fa-search"></i> Search
                        </button>
                        <a href="mng_payment.php" class="btn-filter-reset">
                            <i class="fa fa-rotate"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- TABLE -->
        <div class="box">
            <div class="box-header">
                <h2><i class="fa fa-table"></i> All Payments</h2>
                <span class="badge-pill blue"><?= $total_count ?> records</span>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Recipient</th>
                        <th>Role</th>
                        <th>Amount</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    mysqli_data_seek($payments, 0);
                    if (mysqli_num_rows($payments) > 0):
                        while ($p = mysqli_fetch_assoc($payments)):
                            $recipient = $p['breeder_name'] ?? $p['collector_name'] ?? '—';
                            $role      = $p['brdID'] ? 'Breeder' : 'Collector';
                            $roleClass = $p['brdID'] ? 'green' : 'blue';
                    ?>
                    <tr>
                        <td><?= $p['payID'] ?></td>
                        <td><strong><?= $recipient ?></strong></td>
                        <td>
                            <span class="badge-pill <?= $roleClass ?>">
                                <?= $role ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-pill green">
                                <?= number_format($p['amount'], 2) ?> DA
                            </span>
                        </td>
                        <td><?= ucfirst($p['type']) ?></td>
                        <td><?= $p['date'] ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="?edit=<?= $p['payID'] ?>"
                                   class="btn-action edit">
                                    <i class="fa fa-pen"></i>
                                </a>
                                <a href="?delete=<?= $p['payID'] ?>"
                                   class="btn-action delete"
                                   onclick="return confirm('Delete this payment?')">
                                    <i class="fa fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    else: ?>
                    <tr>
                        <td colspan="7" class="empty-td">No payments found</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="payment-total" style="margin-top:15px;">
                <span>Total Amount</span>
                <strong><?= number_format($total_amount, 2) ?> DA</strong>
            </div>
        </div>

    </main>
</div>

<script>
// Tabs
function showTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(t => t.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(tabId).style.display = 'block';
    event.target.classList.add('active');
}

// Dynamic target list for manual payment
const breeders = <?= json_encode(array_map(function($b) {
    return ['id' => $b['brdID'], 'name' => $b['name']];
}, mysqli_fetch_all(mysqli_query($conn,
    "SELECT b.brdID, u.name FROM breeder b JOIN user u ON b.userID=u.userID ORDER BY u.name"
), MYSQLI_ASSOC))) ?>;

const collectors = <?= json_encode(array_map(function($c) {
    return ['id' => $c['collID'], 'name' => $c['name']];
}, mysqli_fetch_all(mysqli_query($conn,
    "SELECT c.collID, u.name FROM collector c JOIN user u ON c.userID=u.userID ORDER BY u.name"
), MYSQLI_ASSOC))) ?>;

function updateTargetList() {
    const target = document.getElementById('targetSelect').value;
    const list   = document.getElementById('targetList');
    list.innerHTML = '<option value="">-- Select --</option>';
    const data = target === 'breeder' ? breeders : collectors;
    data.forEach(item => {
        list.innerHTML += `<option value="${item.id}">${item.name}</option>`;
    });
}
</script>

<script src="../assets/js/main.js"></script>
</body>
</html>