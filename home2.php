<?php
session_start();

// Check if the user is logged in, if not redirect to login page
if (!isset($_SESSION['number'])) { // Check for mobile number session
    header('Location: ../user/user_page.php'); // Redirect to login if not logged in
    exit();
}

// Include database connection
require_once __DIR__ . '/config/db_connect.php';
$conn = getConnection();

// Fetch user details using the mobile number stored in session
$number = $_SESSION['number'];
$query = "SELECT first_name, last_name, birthplace, certificate_number, date_of_birth, address, email, created_at, profile_image, applied_for_certificate, status FROM users WHERE number=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $first_name = $row['first_name'];
    $last_name = $row['last_name'];
    $birthplace = $row['birthplace'];
    $certificate_number = $row['certificate_number'];
    $date_of_birth = $row['date_of_birth'];
    $address = $row['address'];
    $email = $row['email'];
    $created_at = $row['created_at'];
    $profile_image = $row['profile_image'];
    $applied_for_certificate = isset($row['applied_for_certificate']) ? $row['applied_for_certificate'] : 0;
    $status = isset($row['status']) ? $row['status'] : ''; // Fetch status
} else {
    // echo "Error fetching user data.";
}

// Close statement if it was used
if (isset($stmt)) {
    $stmt->close();
}

// Logout logic
if (isset($_GET['logout'])) {
    session_destroy(); // Destroy all session data
    header('Location: ../user/user_page.php'); // Redirect to login page
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Page</title>
    <link rel="stylesheet" href="styles2.css">
    <style>
        body {
            background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
            min-height: 100vh;
            margin: 0;
        }
    </style>
</head>

<body>
    <video autoplay muted loop class="video-bg">
        <source src="media/navbar.mp4" type="video/mp4">
    </video>
    <div class="user-profile-outer-container">
        <div class="profile-card user-profile-inner-card">
            <div class="profile-header-flex">
                <div class="profile-header-left">
                    <h2 class="profile-title">Welcome!</h2>
                    <p class="profile-mobile">
                        <span>Mobile:</span> <span class="profile-mobile-value">+91 <?php echo htmlspecialchars($_SESSION['number']); ?></span>
                    </p>
                </div>
                <div class="profile-header-right">
                    <img src="<?php echo $profile_image ? 'media/profile_images/' . htmlspecialchars($profile_image) : 'media/user_icon.png'; ?>" alt="User Icon" class="profile-avatar-modern">
                </div>
            </div>
            <hr class="profile-divider">
            <div class="profile-details-table-wrapper">
                <table class="profile-details-table-horizontal">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Date of Birth</th>
                            <th>Birthplace</th>
                            <th>Address</th>
                            <th>Certificate No.</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></td>
                            <td><?php echo htmlspecialchars($email); ?></td>
                            <td><?php echo htmlspecialchars($date_of_birth); ?></td>
                            <td><?php echo htmlspecialchars($birthplace); ?></td>
                            <td><?php echo htmlspecialchars($address); ?></td>
                            <td class="profile-certificate"><?php echo htmlspecialchars($certificate_number); ?></td>
                            <td><?php echo htmlspecialchars($created_at); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="profile-actions-row">
                <form method="get" action="home.php">
                    <button type="submit" name="logout" class="profile-btn logout-btn">Logout</button>
                </form>
                <form method="get" action="user/edit_profile.php">
                    <button type="submit" class="profile-btn edit-btn">Edit Profile</button>
                </form>
                <?php if (!empty($applied_for_certificate)) { ?>
                    <button type="button" class="profile-btn apply-btn" disabled>Applied for Certificate</button>
                <?php } else { ?>
                <form method="post" action="apply_certificate.php">
                    <button type="submit" class="profile-btn apply-btn">Apply for Certificate</button>
                </form>
                <?php } ?>
            </div>
            <div class="profile-status-row" style="margin-top: 10px;">
                <?php
                if (!empty($applied_for_certificate)) {
                    // Show status badge
                    if (isset($row['status']) && $row['status'] === 'verified') {
                        echo '<span class="status-badge badge-success">Verified</span>';
                        echo '<br><a href="download_certificate.php" class="profile-btn apply-btn" style="margin-top:10px;display:inline-block;">Download Certificate (PDF)</a>';
                    } elseif (isset($row['status']) && $row['status'] === 'declined') {
                        echo '<span class="status-badge badge-danger">Declined</span>';
                    } else {
                        echo '<span class="status-badge badge-secondary">Pending</span>';
                    }
                }
                ?>
            </div>
        </div>
    </div>
</body>

</html>