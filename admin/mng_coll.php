<?php
include '../includes/db.php';
include '../includes/auth.php';
checkRole('admin');

$success = "";
$error   = "";

// ===== APPROVE =====
if (isset($_GET['approve'])) {
    $userID = intval($_GET['approve']);
    mysqli_query($conn,
        "UPDATE user SET status='approved' WHERE userID=$userID"
    );
    $success = "User approved!";
}

// ===== BAN =====
if (isset($_GET['ban'])) {
    $userID = intval($_GET['ban']);
    mysqli_query($conn,
        "UPDATE user SET status='banned' WHERE userID=$userID"
    );
    $success = "User banned!";
}

// ===== DELETE =====
if (isset($_GET['delete'])) {
    $collID = intval($_GET['delete']);
    $userID_del = mysqli_fetch_row(mysqli_query($conn,
        "SELECT userID FROM collector WHERE collID = $collID"
    ))[0];
    mysqli_query($conn, "DELETE FROM collector WHERE collID = $collID");
    mysqli_query($conn, "DELETE FROM user WHERE userID = $userID_del");
    $success = "Collector deleted successfully!";
}

// ===== ADD =====
if (isset($_POST['add_collector'])) {
    $name      = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email     = mysqli_real_escape_string($conn, trim($_POST['email']));
    $tel       = mysqli_real_escape_string($conn, trim($_POST['tel']));
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $fix_sal   = floatval($_POST['fix_salaire']);
    $litreprim = floatval($_POST['litreprimofMG']);
    $vehicle   = mysqli_real_escape_string($conn, trim($_POST['vehicletype']));
    $capacity  = floatval($_POST['carryingcapacity']);
    $area      = mysqli_real_escape_string($conn, trim($_POST['area']));

    // Check email first before any insert
    $check = mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM user WHERE email='$email'"
    ))[0];

    if ($check > 0) {
        $error = "Email already exists!";
    } else {
        // Insert user
        mysqli_query($conn,
            "INSERT INTO user (name, email, tel, password, role, status)
             VALUES ('$name', '$email', '$tel', '$password', 'collector', 'approved')"
        );
        $newUserID = mysqli_insert_id($conn);

        // Insert collector with all details
        mysqli_query($conn,
            "INSERT INTO collector (userID, fix_salaire, litreprimofMG,
              vehicleType, carryingCapacity, area)
             VALUES ('$newUserID', '$fix_sal', '$litreprim',
             '$vehicle', '$capacity', '$area')"
        );
        $success = "Collector added successfully!";
    }
}

// ===== EDIT =====
if (isset($_POST['edit_collector'])) {
    $collID   = intval($_POST['collID']);
    $userID_e = intval($_POST['userID']);
    $name     = mysqli_real_escape_string($conn, trim($_POST['name']));
    $tel      = mysqli_real_escape_string($conn, trim($_POST['tel']));
    $fix_sal  = floatval($_POST['fix_salaire']);
    $litreprim = floatval($_POST['litreprimofMG']);
    $vehicle  = mysqli_real_escape_string($conn, trim($_POST['vehicletype']));
    $capacity = floatval($_POST['carryingcapacity']);
    $area     = mysqli_real_escape_string($conn, trim($_POST['area']));

    mysqli_query($conn,
        "UPDATE user SET name='$name', tel='$tel' WHERE userID=$userID_e"
    );
    mysqli_query($conn,
    "UPDATE collector SET fix_salaire='$fix_sal', litreprimofMG='$litreprim',
     vehicleType='$vehicle', carryingCapacity='$capacity', area='$area'
     WHERE collID=$collID"
    );
    $success = "Collector updated successfully!";
}

// ===== SEARCH =====
$search = "";
$where  = "1=1";
if (!empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where  = "u.name LIKE '%$search%' OR u.email LIKE '%$search%'
               OR c.area LIKE '%$search%'";
}

// ===== GET COLLECTORS =====
$collectors = mysqli_query($conn, "
    SELECT c.*, u.name, u.email, u.tel, u.userID, u.status
    FROM collector c
    JOIN user u ON c.userID = u.userID
    WHERE $where
    ORDER BY u.name ASC
");

$total = mysqli_num_rows($collectors);

// Edit record
$edit_record = null;
if (isset($_GET['edit'])) {
    $editID = intval($_GET['edit']);
    $edit_record = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT c.*, u.name, u.email, u.tel, u.userID, u.status
        FROM collector c
        JOIN user u ON c.userID = u.userID
        WHERE c.collID = $editID
    "));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Collectors | El Amir Dairy</title>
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
            <a href="mng_coll.php" class="nav-item active">
                <i class="fa fa-truck"></i> Collectors
            </a>
            <a href="mng_brd.php" class="nav-item">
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
                <h1><i class="fa fa-truck"></i> Manage Collectors</h1>
                <p>Add, edit and manage all collectors</p>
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

        <div class="dash-row" style="align-items:flex-start;">

            <!-- ADD / EDIT FORM -->
            <div class="box flex-1">
                <?php if ($edit_record): ?>
                <div class="box-header">
                    <h2><i class="fa fa-pen"></i> Edit Collector</h2>
                    <a href="mng_coll.php" class="view-all-link">✕ Cancel</a>
                </div>
                <form method="POST">
                    <input type="hidden" name="collID"
                           value="<?= $edit_record['collID'] ?>">
                    <input type="hidden" name="userID"
                           value="<?= $edit_record['userID'] ?>">

                    <div class="profile-form-group">
                        <label>Full Name</label>
                        <div class="input-icon">
                            <input type="text" name="name"
                                   value="<?= $edit_record['name'] ?>" required>
                            <i class="fa fa-user"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Phone</label>
                        <div class="input-icon">
                            <input type="text" name="tel"
                                   value="<?= $edit_record['tel'] ?>">
                            <i class="fa fa-phone"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Fixed Salary (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="fix_salaire" step="0.01"
                                   value="<?= $edit_record['fix_salaire'] ?>">
                            <i class="fa fa-money-bill"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Price per Liter (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="litreprimofMG" step="0.01"
                                   value="<?= $edit_record['litreprimofMG'] ?>">
                            <i class="fa fa-droplet"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Vehicle Type</label>
                        <div class="input-icon">
                            <input type="text" name="vehicletype"
                            value="<?= $edit_record['vehicleType'] ?? '' ?>">
                            <i class="fa fa-car"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Carrying Capacity (L)</label>
                        <div class="input-icon">
                            <input type="number" name="carryingcapacity" step="0.1"
                            value="<?= $edit_record['carryingCapacity'] ?? '' ?>">
                            <i class="fa fa-weight-scale"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Area</label>
                        <div class="input-icon">
                            <input type="text" name="area"
                                   value="<?= $edit_record['area'] ?>">
                            <i class="fa fa-location-dot"></i>
                        </div>
                    </div>
                    <button type="submit" name="edit_collector"
                            class="btn-profile-save">
                        <i class="fa fa-floppy-disk"></i> Save Changes
                    </button>
                </form>

                <?php else: ?>
                <div class="box-header">
                    <h2><i class="fa fa-plus"></i> Add New Collector</h2>
                </div>
                <form method="POST">
                    <div class="profile-form-group">
                        <label>Full Name</label>
                        <div class="input-icon">
                            <input type="text" name="name"
                                   placeholder="John Doe" required>
                            <i class="fa fa-user"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Email</label>
                        <div class="input-icon">
                            <input type="email" name="email"
                                   placeholder="mail@example.com" required>
                            <i class="fa fa-envelope"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Phone</label>
                        <div class="input-icon">
                            <input type="text" name="tel"
                                   placeholder="0555123456">
                            <i class="fa fa-phone"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Password</label>
                        <div class="input-icon">
                            <input type="password" name="password"
                                   placeholder="••••••••" required>
                            <i class="fa fa-lock"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Fixed Salary (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="fix_salaire"
                                   step="0.01" placeholder="0">
                            <i class="fa fa-money-bill"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Price per Liter (DA)</label>
                        <div class="input-icon">
                            <input type="number" name="litreprimofMG"
                                   step="0.01" placeholder="0">
                            <i class="fa fa-droplet"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Vehicle Type</label>
                        <div class="input-icon">
                            <input type="text" name="vehicletype"
                                   placeholder="Truck / Van">
                            <i class="fa fa-car"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Carrying Capacity (L)</label>
                        <div class="input-icon">
                            <input type="number" name="carryingcapacity"
                                   step="0.1" placeholder="0">
                            <i class="fa fa-weight-scale"></i>
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label>Area</label>
                        <div class="input-icon">
                            <input type="text" name="area"
                                   placeholder="Zone / Region">
                            <i class="fa fa-location-dot"></i>
                        </div>
                    </div>
                    <button type="submit" name="add_collector"
                            class="btn-profile-save">
                        <i class="fa fa-plus"></i> Add Collector
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <!-- TABLE -->
            <div class="box flex-2">
                <div class="box-header">
                    <h2><i class="fa fa-table"></i> All Collectors</h2>
                    <span class="badge-pill blue"><?= $total ?> total</span>
                </div>

                <!-- SEARCH -->
                <form method="GET" style="margin-bottom:15px;">
                    <div class="input-icon">
                        <input type="text" name="search"
                               placeholder="Search by name, email or area..."
                               value="<?= $search ?>">
                        <i class="fa fa-search"></i>
                    </div>
                </form>
               <div class="custom-table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Area</th>
                            <th>Salary</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        mysqli_data_seek($collectors, 0);
                        if (mysqli_num_rows($collectors) > 0):
                            while ($c = mysqli_fetch_assoc($collectors)):
                        ?>
                        <tr>
                            <td><?= $c['collID'] ?></td>
                            <td><strong><?= $c['name'] ?></strong></td>
                            <td><?= $c['email'] ?></td>
                            <td><?= $c['tel'] ?? '—' ?></td>
                            <td>
                                <span class="badge-pill blue">
                                    <?= $c['area'] ?? '—' ?>
                                </span>
                            </td>
                            <td><?= number_format($c['fix_salaire'] ?? 0, 2) ?> DA</td>
                            <td>
                                <span class="badge-pill <?= $c['status'] === 'approved' ? 'green' : 'red' ?>">
                                    <?= $c['status'] ?? 'pending' ?>
                                </span>
                            </td>
                            <td>
                             <div class="action-btns">
                                   
                              <?php if (($c['status'] ?? 'pending') == 'pending'): ?>
                               <a href="?approve=<?= $c['userID'] ?>"class="btn-action" style="background:#e8f5e9;color:#2e7d32;"title="Approve">
                                <i class="fa fa-check"></i>
                               </a>
                              <?php endif; ?>
                              <?php if (($c['status'] ?? 'pending') != 'banned'): ?>
                               <a href="?ban=<?= $c['userID'] ?>" class="btn-action" style="background:#fff3e0;color:#e65100;"onclick="return confirm('Ban this user?')"title="Ban">
                                <i class="fa fa-ban"></i>
                               </a>
                              <?php endif; ?>
                                    <a href="?edit=<?= $c['collID'] ?>"
                                       class="btn-action edit">
                                        <i class="fa fa-pen"></i>
                                    </a>
                                    <a href="?delete=<?= $c['collID'] ?>"
                                       class="btn-action delete"
                                       onclick="return confirm('Delete this collector?')">
                                        <i class="fa fa-trash"></i>
                                    </a>
                             </div>
                            </td>
                        </tr>
                        <?php
                            endwhile;
                        else: ?>
                        <tr>
                            <td colspan="7" class="empty-td">No collectors found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

        </div>

    </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>