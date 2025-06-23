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
    <style>
        body {
            background: linear-gradient(120deg, #f8fafc 0%, #e0e7ef 100%);
            min-height: 100vh;
            margin: 0;
        }

        .user-profile-outer-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 80vh; /* Reduced from 90vh */
            padding: 24px 0 8px 0; /* Reduced bottom padding */
        }

        .user-profile-inner-card {
            max-width: 900px;
            width: 100%;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
            padding: 36px 32px 16px 32px; /* Reduced bottom padding */
            text-align: center;
            position: relative;
        }

        .profile-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .profile-header-left {
            flex: 1;
            text-align: left;
        }

        .profile-header-right {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .profile-avatar-modern {
            width: 200px;
            height: 150px;
            border-radius: 12px;
            object-fit: cover;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.25), 0 2px 12px rgba(0, 0, 0, 0.13); /* Enhanced shadow */
            border: 0.5px solidrgb(50, 50, 50);
            background: #f8fafc;
        }

        .profile-details-table-horizontal {
            margin: 0 auto 18px auto;
            width: 100%;
            border-collapse: collapse;
            background: #f8fafc;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
        }

        .profile-details-table-horizontal th,
        .profile-details-table-horizontal td {
            padding: 14px 18px;
            text-align: center;
        }

        .profile-details-table-horizontal th {
            background: #007BFF;
            color: #fff;
            font-weight: 600;
        }

        .profile-details-table-horizontal td {
            background: #fff;
            color: #222;
        }

        .profile-details-table-horizontal tr:not(:last-child) td,
        .profile-details-table-horizontal tr:not(:last-child) th {
            border-bottom: 1px solid #e0e7ef;
        }

        .profile-certificate {
            color: #28a745;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .profile-actions-row {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
        }

        .profile-actions-row form {
            margin-bottom: 0;
        }

        .profile-btn {
            width: auto;
            min-width: 120px;
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.07);
        }

        .logout-btn {
            background: linear-gradient(90deg, #007BFF 0%, #0056b3 100%);
            color: #fff;
        }

        .logout-btn:hover {
            background: linear-gradient(90deg, #0056b3 0%, #007BFF 100%);
        }

        .edit-btn {
            background: linear-gradient(90deg, #ffc107 0%, #e0a800 100%);
            color: #222;
        }

        .edit-btn:hover {
            background: linear-gradient(90deg, #e0a800 0%, #ffc107 100%);
            color: #fff;
        }

        .apply-btn {
            background: linear-gradient(90deg, #28a745 0%, #218838 100%);
            color: #fff;
        }

        .apply-btn:hover {
            background: linear-gradient(90deg, #218838 0%, #28a745 100%);
        }

        .profile-title {
            color: #007BFF;
            margin-bottom: 8px;
            font-size: 2rem;
            font-weight: 700;
        }

        .profile-mobile {
            margin-bottom: 8px;
            color: #333;
            font-size: 1.1rem;
        }

        .profile-mobile span {
            font-weight: 600;
        }

        .profile-mobile-value {
            color: #007BFF;
            font-weight: 600;
        }

        .profile-divider {
            margin: 18px 0 18px 0;
            border: none;
            border-top: 2px solid #eee;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            text-align: center;
            margin: 0 auto;
        }

        .badge-success {
            background: linear-gradient(90deg, #28a745 0%, #218838 100%);
            color: #fff;
        }

        .badge-danger {
            background: linear-gradient(90deg, #dc3545 0%, #c82333 100%);
            color: #fff;
        }

        .badge-secondary {
            background: linear-gradient(90deg, #6c757d 0%, #5a6268 100%);
            color: #fff;
        }

        @media (max-width: 900px) {
            .user-profile-inner-card {
                padding: 18px 5px 8px 5px; /* Reduced bottom padding */
            }

            .profile-details-table-horizontal th,
            .profile-details-table-horizontal td {
                padding: 8px 6px;
                font-size: 0.98rem;
            }
        }

        @media (max-width: 600px) {
            .user-profile-outer-container {
                padding: 0 5px 2px 5px; /* Reduced bottom padding */
            }
            .user-profile-inner-card {
                padding: 10px 2px 4px 2px; /* Reduced bottom padding */
            }

            .profile-details-table-horizontal th,
            .profile-details-table-horizontal td {
                padding: 5px 2px;
                font-size: 0.92rem;
            }
        }
    </style>
</body>

</html>