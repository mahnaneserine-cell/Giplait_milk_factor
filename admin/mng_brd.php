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
    $brdID = intval($_GET['delete']);
    $userID_del = mysqli_fetch_row(mysqli_query($conn,
        "SELECT userID FROM breeder WHERE brdID = $brdID"
    ))[0];
    mysqli_query($conn, "DELETE FROM breeder WHERE brdID = $brdID");
    mysqli_query($conn, "DELETE FROM user WHERE userID = $userID_del");
    $success = "Breeder deleted successfully!";
}

// ===== ADD =====
if (isset($_POST['add_breeder'])) {
    $name     = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $tel      = mysqli_real_escape_string($conn, trim($_POST['tel']));
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM user WHERE email='$email'"
    ))[0];

    if ($check > 0) {
        $error = "Email already exists!";
    } else {
        mysqli_query($conn,
            "INSERT INTO user (name, email, tel, password, role)
             VALUES ('$name', '$email', '$tel', '$password', 'breeder')"
        );
        $newUserID = mysqli_insert_id($conn);
        mysqli_query($conn,
            "INSERT INTO breeder (userID, milkquantity)
             VALUES ('$newUserID', 0)"
        );
        $success = "Breeder added successfully!";
    }
}

// ===== EDIT =====
if (isset($_POST['edit_breeder'])) {
    $brdID    = intval($_POST['brdID']);
    $userID_e = intval($_POST['userID']);
    $name     = mysqli_real_escape_string($conn, trim($_POST['name']));
    $tel      = mysqli_real_escape_string($conn, trim($_POST['tel']));

    mysqli_query($conn,
        "UPDATE user SET name='$name', tel='$tel' WHERE userID=$userID_e"
    );
    $success = "Breeder updated successfully!";
}

// ===== SEARCH =====
$search = "";
$where  = "1=1";
if (!empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where  = "u.name LIKE '%$search%' OR u.email LIKE '%$search%'";
}

// ===== GET BREEDERS =====
$breeders = mysqli_query($conn, "
    SELECT b.brdID, b.milkquantity, u.name, u.email, u.tel, u.userID,
           GROUP_CONCAT(DISTINCT uc.name SEPARATOR ', ') as collectors
    FROM breeder b
    JOIN user u ON b.userID = u.userID
    LEFT JOIN milk m ON b.brdID = m.brdID
    LEFT JOIN collector c ON m.collID = c.collID
    LEFT JOIN user uc ON c.userID = uc.userID
    WHERE $where
    GROUP BY b.brdID
    ORDER BY u.name ASC
");

$total = mysqli_num_rows($breeders);

// Edit record
$edit_record = null;
if (isset($_GET['edit'])) {
    $editID = intval($_GET['edit']);
    $edit_record = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT b.*, u.name, u.email, u.tel, u.userID
        FROM breeder b
        JOIN user u ON b.userID = u.userID
        WHERE b.brdID = $editID
    "));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Breeders | El Amir Dairy</title>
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
            <a href="mng_brd.php" class="nav-item active">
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
                <h1><i class="fa fa-cow"></i> Manage Breeders</h1>
                <p>Add, edit and manage all breeders</p>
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
                    <h2><i class="fa fa-pen"></i> Edit Breeder</h2>
                    <a href="mng_brd.php" class="view-all-link">✕ Cancel</a>
                </div>
                <form method="POST">
                    <input type="hidden" name="brdID"
                           value="<?= $edit_record['brdID'] ?>">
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
                        <label>Email <span class="readonly-note">(cannot change)</span></label>
                        <div class="input-icon">
                            <input type="email" value="<?= $edit_record['email'] ?>"
                                   disabled>
                            <i class="fa fa-envelope"></i>
                        </div>
                    </div>
                    <button type="submit" name="edit_breeder"
                            class="btn-profile-save">
                        <i class="fa fa-floppy-disk"></i> Save Changes
                    </button>
                </form>

                <?php else: ?>
                <div class="box-header">
                    <h2><i class="fa fa-plus"></i> Add New Breeder</h2>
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
                    <button type="submit" name="add_breeder"
                            class="btn-profile-save">
                        <i class="fa fa-plus"></i> Add Breeder
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <!-- TABLE -->
            <div class="box flex-2">
                <div class="box-header">
                    <h2><i class="fa fa-table"></i> All Breeders</h2>
                    <span class="badge-pill blue"><?= $total ?> total</span>
                </div>

                <!-- SEARCH -->
                <form method="GET" style="margin-bottom:15px;">
                    <div class="input-icon">
                        <input type="text" name="search"
                               placeholder="Search by name or email..."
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
                            <th>Phone</th>
                            <th>Milk (L)</th>
                            <th>Collector</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                       <?php
                          mysqli_data_seek($breeders, 0);
                          if (mysqli_num_rows($breeders) > 0):
                           while ($b = mysqli_fetch_assoc($breeders)):
                               $status = $b['status'] ?? 'pending'; 
                        ?>
                        <tr>
                          <td><?= $b['brdID'] ?></td>
                           <td>
                              <strong><?= $b['name'] ?></strong><br>
                              <small style="color:#888;"><?= $b['email'] ?></small>
                           </td>
                          <td><?= $b['tel'] ?? '—' ?></td>
                           <td>
                              <span class="badge-pill blue">
                                 <?= number_format($b['milkquantity'], 1) ?> L
                              </span>
                           </td>
                          <td>
                             <?php if ($b['collectors']): ?>
                               <span class="badge-pill green"><?= $b['collectors'] ?></span>
                             <?php else: ?> 
                               <span style="color:#bbb;">Not assigned</span>
                              <?php endif; ?>
                          </td>
        
        
                          
                            <td>
                              <span class="status-badge <?= 
                                 $status == 'approved' ? 'green' : 
                                 ($status == 'banned' ? 'red' : 'orange') ?>">
                                 <?= ucfirst($status) ?>
                                </span>
                            </td>
                            <td>
                              <div class="action-btns">
                                   <?php if ($status == 'pending'): ?>
                                    <a href="?approve=<?= $b['userID'] ?>"
                                     class="btn-action" style="background:#e8f5e9;color:#2e7d32;"
                                     title="Approve">
                                     <i class="fa fa-check"></i>
                                    </a>
                                    <?php endif; ?>
                                   <?php if ($status != 'banned'): ?>
                                    <a href="?ban=<?= $b['userID'] ?>"
                                      class="btn-action" style="background:#fff3e0;color:#e65100;"
                                      onclick="return confirm('Ban this user?')"
                                      title="Ban">
                                      <i class="fa fa-ban"></i>
                                    </a>
                                   <?php endif; ?>
                                    <a href="?edit=<?= $b['brdID'] ?>" class="btn-action edit">
                                      <i class="fa fa-pen"></i>
                                   </a>
                                   <a href="?delete=<?= $b['brdID'] ?>"
                                        class="btn-action delete"
                                        onclick="return confirm('Delete this breeder?')">
                                        <i class="fa fa-trash"></i>
                                   </a>
                               </div>
                           </td>
                        </tr>
                      <?php
                         endwhile;
                        else: ?>
                       <tr>
                         <td colspan="6" class="empty-td">No breeders found</td>
                       </tr>
                      <?php endif; ?>
                    </tbody>
                </table>
               </div> 
            </div>

        </div>

    </main>
</div>
<script src="../ass<!--ets/js/main.js"></script>
</body>
</html>