<?php
session_start();

if (!isset($_SESSION['number'])) {
    header('Location: user_page.php');
    exit();
}

require_once __DIR__ . '/../config/db_connect.php';
$conn = getConnection();

$number = $_SESSION['number'];

// Fetch current user details
$query = "SELECT first_name, last_name, date_of_birth, birthplace, address, email, profile_image FROM users WHERE number=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $first_name = $row['first_name'];
    $last_name = $row['last_name'];
    $date_of_birth = $row['date_of_birth'];
    $birthplace = $row['birthplace'];
    $address = $row['address'];
    $email = $row['email'];
    $profile_image = $row['profile_image'];
} else {
    echo "<p>User not found.</p>";
    exit();
}

$success = '';
$error = '';

if (isset($_POST['update'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $date_of_birth = $_POST['date_of_birth'];
    $birthplace = trim($_POST['birthplace']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);

    // Handle profile image upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $imgTmp = $_FILES['profile_image']['tmp_name'];
        $imgName = basename($_FILES['profile_image']['name']);
        $imgExt = strtolower(pathinfo($imgName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($imgExt, $allowed)) {
            $newName = uniqid('user_', true) . '.' . $imgExt;
            $dest = __DIR__ . '/../media/profile_images/' . $newName;
            if (move_uploaded_file($imgTmp, $dest)) {
                $profile_image = $newName;
            }
        }
    }
    $update_query = "UPDATE users SET first_name=?, last_name=?, date_of_birth=?, birthplace=?, address=?, email=?, profile_image=? WHERE number=?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("ssssssss", $first_name, $last_name, $date_of_birth, $birthplace, $address, $email, $profile_image, $number);
    if ($update_stmt->execute()) {
        $success = "Profile updated successfully.";
    } else {
        $error = "Error updating profile: " . $conn->error;
    }
    $update_stmt->close();
}

if (isset($_POST['delete_image'])) {
    // Remove image file if exists
    if (!empty($profile_image)) {
        $imgPath = __DIR__ . '/../media/profile_images/' . $profile_image;
        if (file_exists($imgPath)) {
            unlink($imgPath);
        }
        // Set profile_image to NULL in DB using the same connection
        $update_query = "UPDATE users SET profile_image=NULL WHERE number=?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("s", $number);
        $update_stmt->execute();
        $update_stmt->close();
        $profile_image = NULL;
        $success = "Profile image deleted.";
    }
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="../styles2.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .edit-profile-modern {
            box-shadow: 0 8px 32px 0 rgba(31,38,135,0.13);
            border-radius: 18px;
            background: rgba(255,255,255,0.98);
            max-width: 480px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
            padding: 0;
            border-radius: 18px;
            overflow: hidden;
        }
        .edit-profile-header {
            background: linear-gradient(90deg, #007BFF 60%, #00c6ff 100%);
            padding: 32px 0 18px 0;
            border-radius: 0 0 40% 40%/0 0 18% 18%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .edit-profile-header img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            box-shadow: 0 2px 12px rgba(0,0,0,0.13);
            border: 3px solid #fff;
            background: #fff;
        }
        .edit-profile-header h2 {
            color: #fff;
            font-size: 1.7rem;
            font-weight: 700;
            margin: 12px 0 0 0;
            letter-spacing: 1px;
        }
        .edit-profile-body {
            padding: 28px 22px 18px 22px;
        }
        form {
            margin-top: 10px;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px 18px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
        }
        label {
            font-weight: 600;
            color: #222;
            margin-bottom: 4px;
            text-align: left;
        }
        .form-control {
            width: 100%;
            padding: 8px 10px;
            border-radius: 5px;
            border: 1px solid #ced4da;
            font-size: 1rem;
            margin-bottom: 0;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }
        .form-control:focus {
            border-color: #007BFF;
            outline: none;
        }
        button[type="submit"] {
            grid-column: 1 / -1;
            padding: 10px 20px;
            font-size: 16px;
            background: linear-gradient(90deg, #007BFF 60%, #00c6ff 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            margin-top: 8px;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        button[type="submit"]:hover {
            background: linear-gradient(90deg, #0056b3 60%, #00aaff 100%);
        }
        .alert-success {
            color: #28a745;
            background: #eafaf1;
            border-radius: 5px;
            padding: 8px 0;
            margin-bottom: 10px;
            text-align: center;
        }
        .alert-danger {
            color: #dc3545;
            background: #fbeaea;
            border-radius: 5px;
            padding: 8px 0;
            margin-bottom: 10px;
            text-align: center;
        }
        .text-center {
            text-align: center;
        }
        .mt-4 {
            margin-top: 18px;
        }
        @media (max-width: 700px) {
            .edit-profile-modern { max-width: 98vw; padding: 0 !important; }
            .edit-profile-body { padding: 12px 2px 10px 2px !important; }
            .profile-grid { grid-template-columns: 1fr; gap: 12px 0; }
        }
    </style>
</head>
<body>
    <video autoplay muted loop class="video-bg">
        <source src="../media/navbar.mp4" type="video/mp4">
    </video>
    <div class="container edit-profile-modern">
        <div class="edit-profile-header">
            <img src="<?php echo $profile_image ? '../media/profile_images/' . htmlspecialchars($profile_image) : '../media/user_icon.png'; ?>" alt="Profile Image">
            <?php if ($profile_image): ?>
                <form method="POST" style="margin: 4px 0 0 0;">
                    <button type="submit" name="delete_image" style="background:#dc3545;color:#fff;border:none;border-radius:4px;padding:2px 10px;font-size:12px;cursor:pointer;margin-top:4px;">Delete Image</button>
                </form>
            <?php endif; ?>
            <h2>Edit Your Profile</h2>
        </div>
        <div class="edit-profile-body">
            <?php if ($success): ?>
                <div class="alert alert-success text-center" style="margin-bottom: 14px;"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger text-center" style="margin-bottom: 14px;"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div class="profile-grid">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($date_of_birth); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="birthplace">Birthplace</label>
                        <input type="text" class="form-control" id="birthplace" name="birthplace" value="<?php echo htmlspecialchars($birthplace); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" class="form-control" id="address" name="address" value="<?php echo htmlspecialchars($address); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="profile_image">Change Image (optional)</label>
                        <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*">
                    </div>
                    <button type="submit" name="update">Update Profile</button>
                </div>
            </form>
            <div class="text-center mt-4">
                <a href="../home2.php" style="color: #007BFF; text-decoration: underline; font-weight: 600;">Back to Profile</a>
            </div>
        </div>
    </div>
</body>
</html>
