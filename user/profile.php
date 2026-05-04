<?php
include '../includes/db.php';
include '../includes/auth.php';

if (!isset($_SESSION['userID'])) {
    header("Location: login.php");
    exit();
}

$userID = $_SESSION['userID'];
$role   = $_SESSION['role'];

// Get user info
$user_result = mysqli_query($conn, "SELECT * FROM user WHERE userID = $userID");
$user = mysqli_fetch_assoc($user_result);

// Get extra info based on role
$extra = null;
if ($role == 'collector') {
    $r = mysqli_query($conn, "SELECT * FROM collector WHERE userID = $userID");
    $extra = mysqli_fetch_assoc($r);
} elseif ($role == 'breeder') {
    $r = mysqli_query($conn, "SELECT * FROM breeder WHERE userID = $userID");
    $extra = mysqli_fetch_assoc($r);
} elseif ($role == 'admin') {
    $r = mysqli_query($conn, "SELECT * FROM admin WHERE userID = $userID");
    $extra = mysqli_fetch_assoc($r);
}

$success = "";
$error   = "";

// ===== UPDATE NAME & PHONE =====
if (isset($_POST['update_info'])) {
    $name = trim($_POST['name']);
    $tel  = trim($_POST['tel']);

    $sql = "UPDATE user SET name='$name', tel='$tel' WHERE userID=$userID";
    if (mysqli_query($conn, $sql)) {
        $_SESSION['name'] = $name;
        $success = "Profile updated successfully!";
        $user['name'] = $name;
        $user['tel']  = $tel;
    } else {
        $error = "Error updating profile!";
    }
}

// ===== UPDATE COLLECTOR EXTRA INFO =====
if (isset($_POST['update_collector']) && $role == 'collector') {
    $vehicletype      = trim($_POST['vehicletype']);
    $carryingcapacity = trim($_POST['carryingcapacity']);
    $area             = trim($_POST['area']);
    $collID           = $extra['collID'];

    $sql = "UPDATE collector SET vehicletype='$vehicletype',
            carryingcapacity='$carryingcapacity', area='$area'
            WHERE collID=$collID";
    if (mysqli_query($conn, $sql)) {
        $success = "Collector info updated successfully!";
        $extra['vehicletype']      = $vehicletype;
        $extra['carryingcapacity'] = $carryingcapacity;
        $extra['area']             = $area;
    } else {
        $error = "Error updating collector info!";
    }
}

// ===== CHANGE PASSWORD =====
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (!password_verify($current, $user['password'])) {
        $error = "Current password is incorrect!";
    } elseif ($new !== $confirm) {
        $error = "New passwords do not match!";
    } elseif (strlen($new) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "UPDATE user SET password='$hashed' WHERE userID=$userID")) {
            $success = "Password changed successfully!";
        } else {
            $error = "Error changing password!";
        }
    }
}

// ===== UPLOAD PHOTO =====
if (isset($_POST['upload_photo'])) {
    $upload_dir = '../assets/images/profiles/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $file     = $_FILES['photo'];
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed  = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($ext, $allowed)) {
        $error = "Only JPG, PNG, WEBP files allowed!";
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $error = "File size must be under 2MB!";
    } else {
        $filename = "user_" . $userID . "." . $ext;
        if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
            mysqli_query($conn, "UPDATE user SET photo='$filename' WHERE userID=$userID");
            $user['photo'] = $filename;
            $success = "Photo updated successfully!";
        } else {
            $error = "Error uploading photo!";
        }
    }
}

// Back link based on role
$back = match($role) {
    'admin'     => '../admin/dashboard.php',
    'collector' => '../collector/dashboard.php',
    'breeder'   => '../breeder/dashboard.php',
    default     => '../index.php'
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | El Amir Dairy</title>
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
                <?php if (!empty($user['photo'])): ?>
                    <img src="../assets/images/profiles/<?= $user['photo'] ?>"
                         alt="Profile" class="sidebar-avatar-img">
                <?php else: ?>
                    <i class="fa fa-user"></i>
                <?php endif; ?>
            </div>
            <div>
                <p class="sidebar-name"><?= $_SESSION['name'] ?></p>
                <span class="sidebar-role"><?= ucfirst($role) ?></span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <p class="nav-section-title">Navigation</p>
            <a href="<?= $back ?>" class="nav-item">
                <i class="fa fa-arrow-left"></i> Back to Dashboard
            </a>
            <a href="profile.php" class="nav-item active">
                <i class="fa fa-user-gear"></i> My Profile
            </a>
            <a href="logout.php" class="nav-item logout">
                <i class="fa fa-right-from-bracket"></i> Logout
            </a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="dash-main">

        <div class="topbar">
            <div>
                <h1>My Profile</h1>
                <p>Manage your account information</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-error"><i class="fa fa-circle-exclamation"></i> <?= $error ?></div>
        <?php endif; ?>

        <div class="profile-grid">

            <!-- LEFT: PHOTO + INFO -->
            <div class="profile-left">

                <!-- PHOTO CARD -->
                <div class="box">
                    <div class="profile-photo-wrap">
                        <?php
                        $photo_src = (!empty($user['photo']))
                            ? "../assets/images/profiles/" . $user['photo']
                            : "../assets/images/gpl.jpg";
                        ?>
                        <img src="<?= $photo_src ?>" alt="Profile Photo"
                             class="profile-photo" id="photoPreview">
                        <div class="profile-photo-overlay">
                            <label for="photoInput" class="photo-change-btn">
                                <i class="fa fa-camera"></i> Change Photo
                            </label>
                        </div>
                    </div>
                    <div class="profile-name-box">
                        <h3><?= $user['name'] ?></h3>
                        <span class="role-tag"><?= ucfirst($role) ?></span>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="file" id="photoInput" name="photo"
                               accept="image/*" style="display:none"
                               onchange="previewPhoto(this)">
                        <button type="submit" name="upload_photo" class="btn-profile-upload">
                            <i class="fa fa-upload"></i> Upload Photo
                        </button>
                    </form>
                </div>

                <!-- USER INFO CARD -->
                <div class="box">
                    <div class="box-header">
                        <h2><i class="fa fa-circle-info"></i> Account Info</h2>
                    </div>
                    <div class="info-list">
                        <div class="info-item">
                            <i class="fa fa-user"></i>
                            <div>
                                <span>Full Name</span>
                                <p><?= $user['name'] ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-envelope"></i>
                            <div>
                                <span>Email</span>
                                <p><?= $user['email'] ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-phone"></i>
                            <div>
                                <span>Phone</span>
                                <p><?= $user['tel'] ?? '—' ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-id-badge"></i>
                            <div>
                                <span>Role</span>
                                <p><?= ucfirst($user['role']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- COLLECTOR EXTRA INFO -->
                <?php if ($role == 'collector' && $extra): ?>
                <div class="box">
                    <div class="box-header">
                        <h2><i class="fa fa-truck"></i> Collector Details</h2>
                    </div>
                    <div class="info-list">
                        <div class="info-item">
                            <i class="fa fa-car"></i>
                            <div>
                                <span>Vehicle Type</span>
                                <p><?= $extra['vehicleType'] ?? '—' ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-weight-scale"></i>
                            <div>
                                <span>Carrying Capacity</span>
                                <p><?= $extra['carryingCapacity'] ?? '—' ?> L</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-location-dot"></i>
                            <div>
                                <span>Area</span>
                                <p><?= $extra['area'] ?? '—' ?></p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-money-bill"></i>
                            <div>
                                <span>Fixed Salary</span>
                                <p><?= number_format($extra['fix_salaire'] ?? 0, 2) ?> DA</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fa fa-droplet"></i>
                            <div>
                                <span>Price per Liter</span>
                                <p><?= number_format($extra['litreprimofMG'] ?? 0, 2) ?> DA/L</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- RIGHT: FORMS -->
            <div class="profile-right">

                <!-- EDIT INFO -->
                <div class="box">
                    <div class="box-header">
                        <h2><i class="fa fa-pen-to-square"></i> Edit Information</h2>
                    </div>
                    <form method="POST">
                        <div class="profile-form-group">
                            <label>Full Name</label>
                            <div class="input-icon">
                                <input type="text" name="name"
                                       value="<?= $user['name'] ?>" required>
                                <i class="fa fa-user"></i>
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label>Phone</label>
                            <div class="input-icon">
                                <input type="tel" name="tel"
                                       value="<?= $user['tel'] ?? '' ?>">
                                <i class="fa fa-phone"></i>
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label>Email <span class="readonly-note">(cannot be changed)</span></label>
                            <div class="input-icon">
                                <input type="email" value="<?= $user['email'] ?>"
                                       disabled>
                                <i class="fa fa-envelope"></i>
                            </div>
                        </div>
                        <button type="submit" name="update_info" class="btn-profile-save">
                            <i class="fa fa-floppy-disk"></i> Save Changes
                        </button>
                    </form>
                </div>

                <!-- COLLECTOR EDIT FORM -->
                <?php if ($role == 'collector' && $extra): ?>
                <div class="box">
                    <div class="box-header">
                        <h2><i class="fa fa-truck"></i> Edit Collector Info</h2>
                    </div>
                    <form method="POST">
                        <div class="profile-form-group">
                            <label>Vehicle Type</label>
                            <div class="input-icon">
                                <input type="text" name="vehicleType"
                                       value="<?= $extra['vehicleType'] ?? '' ?>">
                                <i class="fa fa-car"></i>
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label>Carrying Capacity (L)</label>
                            <div class="input-icon">
                                <input type="number" name="carryingCapacity"
                                       value="<?= $extra['carryingCapacity'] ?? '' ?>">
                                <i class="fa fa-weight-scale"></i>
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label>Area</label>
                            <div class="input-icon">
                                <input type="text" name="area"
                                       value="<?= $extra['area'] ?? '' ?>">
                                <i class="fa fa-location-dot"></i>
                            </div>
                        </div>
                        <button type="submit" name="update_collector" class="btn-profile-save">
                            <i class="fa fa-floppy-disk"></i> Save Collector Info
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <!-- CHANGE PASSWORD -->
                <div class="box">
                    <div class="box-header">
                        <h2><i class="fa fa-lock"></i> Change Password</h2>
                    </div>
                    <form method="POST">
                        <div class="profile-form-group">
                            <label>Current Password</label>
                            <div class="input-icon">
                                <input type="password" name="current_password"
                                       placeholder="••••••••" required>
                                <i class="fa fa-lock"></i>
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label>New Password</label>
                            <div class="input-icon">
                                <input type="password" name="new_password"
                                       placeholder="••••••••" required>
                                <i class="fa fa-lock-open"></i>
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label>Confirm New Password</label>
                            <div class="input-icon">
                                <input type="password" name="confirm_password"
                                       placeholder="••••••••" required>
                                <i class="fa fa-lock-open"></i>
                            </div>
                        </div>
                        <button type="submit" name="change_password" class="btn-profile-save red">
                            <i class="fa fa-key"></i> Change Password
                        </button>
                    </form>
                </div>

            </div>
        </div>

    </main>
</div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('photoPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>