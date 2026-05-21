<?php
session_start();

// If already logged in, redirect
if (isset($_SESSION['admin_id'])) {
    header("Location: employees.php");
    exit();
}

$server = "localhost";
$user = "root";
$db_pass = "";
$db_table = "tg";

$sql_connect = mysqli_connect($server, $user, $db_pass, $db_table);
if (!$sql_connect) {
    die("Connection failed: " . mysqli_connect_error());
}

$message = '';
$error = false;
$search_results = [];
$search_query = '';
$all_users = [];
$edit_record = null;
$edit_mode = false;

// Fetch all users from database
$query = "SELECT user_id, user_Name, user_Pass FROM signup";
$res = mysqli_query($sql_connect, $query);

if ($res && mysqli_num_rows($res) > 0) {
    while ($row = mysqli_fetch_assoc($res)) {
        $all_users[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['userPass'])) {
        // Login attempt
        $user_id = trim($_POST['ID'] ?? '');
        $user_pass = trim($_POST['userPass'] ?? '');
        
        if (empty($user_id) || empty($user_pass)) {
            $message = "Please enter ID and password.";
            $error = true;
        } else {
            $stmt = mysqli_prepare($sql_connect, "SELECT user_Name, user_Pass FROM signup WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "s", $user_id);
            mysqli_stmt_execute($stmt);
            $res_login = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res_login)) {
                if ($row['user_Pass'] === $user_pass) {
                    $_SESSION['admin_id'] = $user_id;
                    $_SESSION['admin_name'] = $row['user_Name'];
                    header("Location: employees.php");
                    exit();
                } else {
                    $message = "Invalid password.";
                    $error = true;
                }
            } else {
                $message = "User not found.";
                $error = true;
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $action = $_POST['action'] ?? 'search';

    if ($action === 'update') {
        // Handle update
        $orig_id = trim($_POST['original_id'] ?? '');
        $new_id = trim($_POST['user_id'] ?? '');
        $new_name = trim($_POST['user_Name'] ?? '');
        $new_pass = trim($_POST['user_Pass'] ?? '');

        if (empty($orig_id) || empty($new_id) || empty($new_name) || empty($new_pass)) {
            $message = "All fields are required.";
            $error = true;
        } else {
            $stmt = mysqli_prepare($sql_connect, "UPDATE signup SET user_id = ?, user_Name = ?, user_Pass = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "ssss", $new_id, $new_name, $new_pass, $orig_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = "Record updated successfully!";
                $error = false;
                $edit_mode = false;
                $edit_record = null;
                // Refresh all users
                $all_users = [];
                $query = "SELECT user_id, user_Name, user_Pass FROM signup";
                $res = mysqli_query($sql_connect, $query);
                if ($res && mysqli_num_rows($res) > 0) {
                    while ($row = mysqli_fetch_assoc($res)) {
                        $all_users[] = $row;
                    }
                }
            } else {
                $message = "Update failed: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
            mysqli_stmt_close($stmt);
        }
    }
}
}

// Check if user clicked on a link to edit
if (isset($_GET['edit']) && !$edit_mode) {
    $edit_id = trim($_GET['edit']);
    $stmt = mysqli_prepare($sql_connect, "SELECT user_id, user_Name, user_Pass FROM signup WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "s", $edit_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if ($res && mysqli_num_rows($res) > 0) {
        $edit_record = mysqli_fetch_assoc($res);
        $edit_mode = true;
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Search & Management</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
        }
        h1, h2 {
            color: #333;
        }
        form {
            margin-bottom: 20px;
        }
        input, button {
            padding: 8px 12px;
            margin: 5px 0;
            font-size: 14px;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            max-width: 300px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 3px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #f8f9fa;
            font-weight: bold;
        }
        a {
            color: #007bff;
            text-decoration: none;
            cursor: pointer;
        }
        a:hover {
            text-decoration: underline;
        }
        .edit-form {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .back-link {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$edit_mode): ?>
            <h1>All Users</h1>

            <?php if ($message): ?>
                <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($all_users)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Password</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                            <tr>
                                <td><a href="?edit=<?php echo urlencode($user['user_id']); ?>"><?php echo htmlspecialchars($user['user_id']); ?></a></td>
                                <td><?php echo htmlspecialchars($user['user_Name']); ?></td>
                                <td><?php echo htmlspecialchars($user['user_Pass']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No users found.</p>
            <?php endif; ?>

        <?php else: ?>
            <h1>Edit User</h1>
            <?php if ($edit_record): ?>
                <form method="post" action="signin.php" class="edit-form">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="original_id" value="<?php echo htmlspecialchars($edit_record['user_id']); ?>">
                    
                    <label>User ID:</label><br>
                    <input type="text" name="user_id" value="<?php echo htmlspecialchars($edit_record['user_id']); ?>" required><br>

                    <label>Name:</label><br>
                    <input type="text" name="user_Name" value="<?php echo htmlspecialchars($edit_record['user_Name']); ?>" required><br>

                    <label>Password:</label><br>
                    <input type="text" name="user_Pass" value="<?php echo htmlspecialchars($edit_record['user_Pass']); ?>" required><br>

                    <button type="submit">Update</button>
                </form>
                
                <div class="back-link">
                    <a href="signin.php">Back to Search</a>
                </div>

                <?php if ($message): ?>
                    <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html> 
