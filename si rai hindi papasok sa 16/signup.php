<?php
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = trim($_POST['user_id'] ?? '');
    $user_name = trim($_POST['user_name'] ?? '');
    $user_pass = trim($_POST['user_pass'] ?? '');
    $confirm_pass = trim($_POST['confirm_pass'] ?? '');

    // Validation
    if (empty($user_id) || empty($user_name) || empty($user_pass) || empty($confirm_pass)) {
        $message = "All fields are required.";
        $error = true;
    } elseif ($user_pass !== $confirm_pass) {
        $message = "Passwords do not match.";
        $error = true;
    } elseif (strlen($user_pass) < 4) {
        $message = "Password must be at least 4 characters long.";
        $error = true;
    } else {
        // Check if user_id already exists
        $stmt = mysqli_prepare($sql_connect, "SELECT user_id FROM signup WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "s", $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($res) > 0) {
            $message = "User ID already exists. Please choose a different one.";
            $error = true;
        } else {
            // Insert new user
            $stmt = mysqli_prepare($sql_connect, "INSERT INTO signup (user_id, user_Name, user_Pass) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $user_id, $user_name, $user_pass);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Account created successfully! You can now log in.";
                $error = false;
                // Clear form fields
                $user_id = '';
                $user_name = '';
                $user_pass = '';
                $confirm_pass = '';
                // Redirect to signin
                header("Location: signin.php");
                exit();
            } else {
                $message = "Error creating account: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
        }
        mysqli_stmt_close($stmt);
    }
}

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .signup-container {
            background: white;
            padding: 40px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 14px;
            box-sizing: border-box;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
        }
        button {
            width: 100%;
            padding: 10px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background: #218838;
        }
        .message {
            padding: 10px;
            margin: 20px 0;
            border-radius: 3px;
            text-align: center;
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
        .link-section {
            text-align: center;
            margin-top: 20px;
        }
        .link-section a {
            color: #007bff;
            text-decoration: none;
        }
        .link-section a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <h1>Create Account</h1>
        <form method="post" action="signup.php">
            <div class="form-group">
                <label for="user_id">Username</label>
                <input type="text" id="user_id" name="user_id" value="<?php echo htmlspecialchars($_POST['user_id'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label for="user_name">Full Name</label>
                <input type="text" id="user_name" name="user_name" value="<?php echo htmlspecialchars($_POST['user_name'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label for="user_pass">Password</label>
                <input type="password" id="user_pass" name="user_pass" required>
            </div>

            <div class="form-group">
                <label for="confirm_pass">Confirm Password</label>
                <input type="password" id="confirm_pass" name="confirm_pass" required>
            </div>

            <button type="submit">Sign Up</button>
        </form>

        <?php if ($message): ?>
            <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="link-section">
            <p>Already have an account? <a href="login.php">Log in here</a></p>
        </div>
    </div>
</body>
</html>
