<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('admin');

$success = "";
$error   = "";

// ===== DELETE =====
if (isset($_GET['delete'])) {
    $milkID = intval($_GET['delete']);
    
    // Get quantity to subtract from breeder
    $q = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT brdID, quantity FROM milk WHERE milkID = $milkID"
    ));
    
    if ($q) {
        mysqli_query($conn,
            "UPDATE breeder SET milkquantity = milkquantity - {$q['quantity']}
             WHERE brdID = {$q['brdID']}"
        );
        mysqli_query($conn, "DELETE FROM milk WHERE milkID = $milkID");
        $success = "Record deleted successfully!";
    }
}

// ===== EDIT =====
if (isset($_POST['edit_milk'])) {
    $milkID         = intval($_POST['milkID']);
    $quantity       = floatval($_POST['quantity']);
    $matiere_grasse = floatval($_POST['matiere_grasse']);
    $arvdate        = $_POST['arvdate'];
    $brdID          = intval($_POST['brdID']);
    $collID         = intval($_POST['collID']);

    // Get old quantity
    $old = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT quantity, brdID FROM milk WHERE milkID = $milkID"
    ));

    // Update milk record
    mysqli_query($conn,
        "UPDATE milk SET quantity='$quantity', matiere_grasse='$matiere_grasse',
         arvdate='$arvdate', brdID='$brdID', collID='$collID'
         WHERE milkID = $milkID"
    );

    // Update breeder quantity
    $diff = $quantity - $old['quantity'];
    mysqli_query($conn,
        "UPDATE breeder SET milkquantity = milkquantity + $diff
         WHERE brdID = {$old['brdID']}"
    );

    $success = "Record updated successfully!";
}

// ===== FILTERS =====
$where = "1=1";

if (!empty($_GET['breeder'])) {
    $b = mysqli_real_escape_string($conn, $_GET['breeder']);
    $where .= " AND ub.name LIKE '%$b%'";
}
if (!empty($_GET['collector'])) {
    $c = mysqli_real_escape_string($conn, $_GET['collector']);
    $where .= " AND uc.name LIKE '%$c%'";
}
if (!empty($_GET['date_from'])) {
    $df = $_GET['date_from'];
    $where .= " AND m.arvdate >= '$df'";
}
if (!empty($_GET['date_to'])) {
    $dt = $_GET['date_to'];
    $where .= " AND m.arvdate <= '$dt'";
}

// ===== GET RECORDS =====
$records = mysqli_query($conn, "
    SELECT m.milkID, m.quantity, m.matiere_grasse, m.arvdate,
           m.brdID, m.collID,
           ub.name as breeder_name,
           uc.name as collector_name
    FROM milk m
    JOIN breeder b   ON m.brdID  = b.brdID
    JOIN user ub     ON b.userID = ub.userID
    JOIN collector c ON m.collID = c.collID
    JOIN user uc     ON c.userID = uc.userID
    WHERE $where
    ORDER BY m.arvdate DESC
");

// Total
$total_qty = mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(m.quantity),0)
     FROM milk m
     JOIN breeder b ON m.brdID = b.brdID
     JOIN user ub ON b.userID = ub.userID
     JOIN collector c ON m.collID = c.collID
     JOIN user uc ON c.userID = uc.userID
     WHERE $where"
))[0];

// For dropdowns
$breeders_list = mysqli_query($conn,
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
        "SELECT * FROM milk WHERE milkID = $editID"
    ));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Milk | El Amir Dairy</title>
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
            <a href="add_milk.php" class="nav-item">
                <i class="fa fa-plus"></i> Add Milk
            </a>
            <a href="view_milk.php" class="nav-item active">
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
                <h1><i class="fa fa-eye"></i> Milk Records</h1>
                <p>View and manage all milk collection records</p>
            </div>
            <a href="add_milk.php" class="btn-profile-save"
               style="width:auto; padding: 10px 20px; text-decoration:none;">
                <i class="fa fa-plus"></i> Add New
            </a>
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

        <!-- EDIT MODAL -->
        <?php if ($edit_record): ?>
        <div class="box" style="margin-bottom:22px; border-left: 4px solid #1565c0;">
            <div class="box-header">
                <h2><i class="fa fa-pen-to-square"></i> Edit Record #<?= $edit_record['milkID'] ?></h2>
                <a href="view_milk.php" class="view-all-link">✕ Cancel</a>
            </div>
            <form method="POST">
                <input type="hidden" name="milkID" value="<?= $edit_record['milkID'] ?>">
                <div class="filter-grid">
                    <div class="profile-form-group">
                        <label>Breeder</label>
                        <div class="input-icon">
                            <select name="brdID" required>
                                <?php
                                mysqli_data_seek($breeders_list, 0);
                                while ($b = mysqli_fetch_assoc($breeders_list)): ?>
                                    <option value="<?= $b['brdID'] ?>"
                                        <?= $b['brdID'] == $edit_record['brdID'] ? 'selected' : '' ?>>
                                        <?= $b['name'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <i class="fa fa-cow"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Collector</label>
                        <div class="input-icon">
                            <select name="collID" required>
                                <?php
                                mysqli_data_seek($collectors_list, 0);
                                while ($c = mysqli_fetch_assoc($collectors_list)): ?>
                                    <option value="<?= $c['collID'] ?>"
                                        <?= $c['collID'] == $edit_record['collID'] ? 'selected' : '' ?>>
                                        <?= $c['name'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <i class="fa fa-truck"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Quantity (L)</label>
                        <div class="input-icon">
                            <input type="number" name="quantity" step="0.1"
                                   value="<?= $edit_record['quantity'] ?>" required>
                            <i class="fa fa-droplet"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Matière Grasse (%)</label>
                        <div class="input-icon">
                            <input type="number" name="matiere_grasse" step="0.01"
                                   value="<?= $edit_record['matiere_grasse'] ?>">
                            <i class="fa fa-flask"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Date</label>
                        <div class="input-icon">
                            <input type="date" name="arvdate"
                                   value="<?= $edit_record['arvdate'] ?>" required>
                            <i class="fa fa-calendar"></i>
                        </div>
                    </div>
                </div>
                <button type="submit" name="edit_milk" class="btn-profile-save"
                        style="width:auto; padding:10px 25px;">
                    <i class="fa fa-floppy-disk"></i> Save Changes
                </button>
            </form>
        </div>
        <?php endif; ?>

        <!-- FILTERS -->
        <div class="box" style="margin-bottom:22px;">
            <div class="box-header">
                <h2><i class="fa fa-filter"></i> Filter Records</h2>
            </div>
            <form method="GET" class="filter-grid">
                <div class="profile-form-group">
                    <label>Breeder Name</label>
                    <div class="input-icon">
                        <input type="text" name="breeder"
                               placeholder="Search breeder..."
                               value="<?= $_GET['breeder'] ?? '' ?>">
                        <i class="fa fa-cow"></i>
                    </div>
                </div>
                <div class="profile-form-group">
                    <label>Collector Name</label>
                    <div class="input-icon">
                        <input type="text" name="collector"
                               placeholder="Search collector..."
                               value="<?= $_GET['collector'] ?? '' ?>">
                        <i class="fa fa-truck"></i>
                    </div>
                </div>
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
                    <a href="view_milk.php" class="btn-filter-reset">
                        <i class="fa fa-rotate"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- TOTAL SUMMARY -->
        <div class="box" style="margin-bottom:22px;">
            <div class="total-summary">
                <div class="total-item">
                    <i class="fa fa-list"></i>
                    <div>
                        <h4><?= mysqli_num_rows($records) ?></h4>
                        <p>Total Records</p>
                    </div>
                </div>
                <div class="total-item">
                    <i class="fa fa-droplet"></i>
                    <div>
                        <h4><?= number_format($total_qty, 1) ?> L</h4>
                        <p>Total Quantity</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABLE -->
        <div class="box">
            <div class="box-header">
                <h2><i class="fa fa-table"></i> All Milk Records</h2>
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
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($records && mysqli_num_rows($records) > 0): ?>
                        <?php while ($r = mysqli_fetch_assoc($records)): ?>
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
                                    <?= $r['matiere_grasse'] ?? '0' ?> %
                                </span>
                            </td>
                            <td><?= $r['arvdate'] ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="?edit=<?= $r['milkID'] ?>"
                                       class="btn-action edit">
                                        <i class="fa fa-pen"></i>
                                    </a>
                                    <a href="?delete=<?= $r['milkID'] ?>"
                                       class="btn-action delete"
                                       onclick="return confirm('Delete this record?')">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-td">No records found</td>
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