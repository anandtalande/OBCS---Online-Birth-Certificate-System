<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin.php'); // Redirect to login page if not logged in
    exit();
}

// Include database connection
require_once __DIR__ . '/../config/db_connect.php';
$conn = getConnection();

// Handle verify/decline actions
if (isset($_POST['action']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $status = ($_POST['action'] === 'verify') ? 'verified' : 'declined';
    $stmt = $conn->prepare("UPDATE users SET status=?, applied_for_certificate=? WHERE id=?");
    $applied = ($status === 'declined') ? 0 : 1; // If declined, allow re-apply
    $stmt->bind_param("sii", $status, $applied, $user_id);
    $stmt->execute();
    $stmt->close();
    // Refresh to show updated status
    header('Location: admin_home.php');
    exit();
}

// Handle AJAX verify/decline actions
if (isset($_POST['ajax']) && isset($_POST['action']) && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $status = ($_POST['action'] === 'verify') ? 'verified' : 'declined';
    $applied = ($status === 'declined') ? 0 : 1; // If declined, allow re-apply
    $stmt = $conn->prepare("UPDATE users SET status=?, applied_for_certificate=? WHERE id=?");
    $stmt->bind_param("sii", $status, $applied, $user_id);
    $stmt->execute();
    $stmt->close();
    // Respond with new status
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'html' => $status === 'verified'
            ? "<span class='text-success font-weight-bold'>Verified</span>"
            : "<span class='text-danger font-weight-bold'>Declined</span>"
    ]);
    exit();
}

// Fetch user details
$query = "SELECT * FROM users";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Homepage</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        body {
            background: linear-gradient(120deg,rgb(0, 0, 0) 0%,rgb(0, 51, 110) 100%);
            min-height: 100vh;
        }

        .container {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
            padding: 32px 24px 24px 24px;
            max-width: 1200px;
            margin: 40px auto 24px auto;
        }

        .table-responsive {
            border-radius: 12px;
            overflow-x: auto;
            margin: 0 auto;
        }

        .table {
            background: #f9fbfd;
            border-radius: 12px;
            margin-bottom: 0;
            min-width: 1100px;
        }

        .table thead th,
        .table tbody td {
            text-align: center;
            vertical-align: middle;
        }

        .table thead th {
            color: #fff;
            font-weight: 600;
            border: none;
            font-size: 1.05em;
            padding: 14px 16px;
        }

        .table tbody td {
            padding: 12px 10px;
        }

        .table tbody td form {
            display: flex;
            justify-content: center;
            gap: 8px;
        }

        .verify-btn,
        .decline-btn {
            min-width: 80px;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: #eaf1fb;
        }

        .table-striped tbody tr:nth-of-type(even) {
            background-color: #f9fbfd;
        }

        .table-hover tbody tr:hover {
            background-color: #d1e7fd;
        }

        .verify-btn {
            background-color: #1cc88a;
            color: #fff;
            font-weight: 600;
            border: none;
            border-radius: 5px;
            margin-right: 4px;
            transition: background 0.2s;
        }

        .verify-btn:hover:not([disabled]) {
            background-color: #17a673;
        }

        .decline-btn {
            background-color: #e74a3b;
            color: #fff;
            font-weight: 600;
            border: none;
            border-radius: 5px;
            transition: background 0.2s;
        }

        .decline-btn:hover:not([disabled]) {
            background-color: #c82333;
        }

        .status-badge {
            font-size: 0.95em;
            padding: 0.4em 0.8em;
            border-radius: 12px;
            font-weight: 600;
        }

        .badge-success {
            background: #1cc88a;
        }

        .badge-danger {
            background: #e74a3b;
        }

        .badge-secondary {
            background: #858796;
        }

        .btn-danger {
            font-weight: 600;
        }
    </style>
</head>

<body class="admin-home">
    <div class="container mt-5">
        <h2 class="text-center mb-4">User Details</h2>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered rounded shadow">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Date of Birth</th>
                        <th>Birthplace</th>
                        <th>Address</th>
                        <th>Mobile Number</th>
                        <th>Email</th>
                        <th>Certificate Number</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        // Output data of each row
                        while ($row = $result->fetch_assoc()) {
                            $status = isset($row['status']) ? $row['status'] : 'pending';
                            $applied = isset($row['applied_for_certificate']) ? $row['applied_for_certificate'] : 0;
                            echo "<tr>
                                <td>{$row['id']}</td>
                                <td>{$row['first_name']}</td>
                                <td>{$row['last_name']}</td>
                                <td>{$row['date_of_birth']}</td>
                                <td>{$row['birthplace']}</td>
                                <td>{$row['address']}</td>
                                <td>{$row['number']}</td>
                                <td>{$row['email']}</td>
                                <td>{$row['certificate_number']}</td>
                                <td id='action-{$row['id']}'>";
                            if ($applied) {
                                if ($status === 'verified') {
                                    echo "<span class='text-success font-weight-bold'>Verified</span>";
                                } elseif ($status === 'declined') {
                                    echo "<span class='text-danger font-weight-bold'>Declined</span>";
                                } else {
                                    echo "<button type='button' class='btn btn-sm verify-btn' onclick=\"updateStatus({$row['id']},'verify')\">Verify</button>";
                                    echo "<button type='button' class='btn btn-sm decline-btn' onclick=\"updateStatus({$row['id']},'decline')\">Decline</button>";
                                }
                            } else {
                                echo "<span class='badge badge-secondary'>Not Applied</span>";
                            }
                            echo "</td></tr>";
                        }
                    } else {
                        echo "<tr><td colspan='10' class='text-center'>No users found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        <div class="text-center">
            <a href="admin.php?action=logout" class="btn btn-danger">Logout</a>
        </div>
    </div>
    <script>
        function updateStatus(userId, action) {
            if (!confirm('Are you sure you want to ' + action + ' this user?')) {
                return;
            }
            var formData = new FormData();
            formData.append('user_id', userId);
            formData.append('action', action);
            formData.append('ajax', 1);
            fetch('admin_home.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    document.getElementById('action-' + userId).innerHTML = data.html;
                } else {
                    alert('Error updating status. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating status. Please try again.');
            });
        }
    </script>
</body>

</html>