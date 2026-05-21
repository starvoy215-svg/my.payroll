<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$server = "localhost";
$user = "root";
$db_pass = "";
$db_table = "payroll";

$sql_connect = mysqli_connect($server, $user, $db_pass, $db_table);
if (!$sql_connect) {
    die("Connection failed: " . mysqli_connect_error());
}

$message = '';
$error = false;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $orig_id = (int)$_POST['original_id'];
        $new_name = trim($_POST['name']);
        $new_position = trim($_POST['position']);
        $new_rate = (float)$_POST['rate'];
        $new_daily_rate = (float)$_POST['daily_rate'];

        if (empty($new_name) || empty($new_position) || $new_rate <= 0 || $new_daily_rate < 0) {
            $message = "All fields are required and rates must be valid.";
            $error = true;
        } else {
            $stmt = mysqli_prepare($sql_connect, "UPDATE employees SET name = ?, position = ?, rate_per_hour = ?, daily_rate = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssddi", $new_name, $new_position, $new_rate, $new_daily_rate, $orig_id);
            mysqli_stmt_execute($stmt);
            if (mysqli_stmt_affected_rows($stmt) >= 0) {
                $message = "Employee updated successfully!";
                $error = false;
            } else {
                $message = "Update failed: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action === 'add') {
        $name = trim($_POST['name']);
        $position = trim($_POST['position']);
        $rate = (float)$_POST['rate'];
        $daily_rate = (float)$_POST['daily_rate'];

        if (empty($name) || empty($position) || $rate <= 0 || $daily_rate < 0) {
            $message = "All fields are required and rates must be valid.";
            $error = true;
        } else {
            $stmt = mysqli_prepare($sql_connect, "INSERT INTO employees (name, position, rate_per_hour, daily_rate) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssdd", $name, $position, $rate, $daily_rate);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Employee added successfully!";
                $error = false;
            } else {
                $message = "Add failed: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($action === 'add_schedule') {
        $schedule_employee_id = (int)($_POST['schedule_employee_id'] ?? 0);
        $day_of_week = trim($_POST['day_of_week'] ?? '');
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? '';
        $scheduled_hours = (float)($_POST['scheduled_hours'] ?? 0);

        if (!$schedule_employee_id || empty($day_of_week) || empty($start_time) || empty($end_time) || $scheduled_hours <= 0) {
            $message = "All schedule fields are required and hours must be positive.";
            $error = true;
        } else {
            $stmt = mysqli_prepare($sql_connect, "INSERT INTO schedules (employee_id, day_of_week, start_time, end_time, scheduled_hours) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssd", $schedule_employee_id, $day_of_week, $start_time, $end_time, $scheduled_hours);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Schedule added successfully!";
                $error = false;
            } else {
                $message = "Schedule add failed: " . htmlspecialchars(mysqli_error($sql_connect));
                $error = true;
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($sql_connect, "DELETE FROM employees WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Employee deleted successfully!";
        $error = false;
    } else {
        $message = "Delete failed: " . htmlspecialchars(mysqli_error($sql_connect));
        $error = true;
    }
    mysqli_stmt_close($stmt);
}

if (isset($_GET['delete_schedule'])) {
    $schedule_id = (int)$_GET['delete_schedule'];
    $stmt = mysqli_prepare($sql_connect, "DELETE FROM schedules WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $schedule_id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Schedule removed successfully!";
        $error = false;
    } else {
        $message = "Schedule delete failed: " . htmlspecialchars(mysqli_error($sql_connect));
        $error = true;
    }
    mysqli_stmt_close($stmt);
}

// Handle edit
$edit_record = null;
$edit_mode = false;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($sql_connect, "SELECT id, name, position, rate_per_hour, daily_rate FROM employees WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) > 0) {
        $edit_record = mysqli_fetch_assoc($res);
        $edit_mode = true;
    }
    mysqli_stmt_close($stmt);
}

// Fetch all employees
$query = "SELECT id, name, position, rate_per_hour, daily_rate FROM employees ORDER BY id ASC";
$result = mysqli_query($sql_connect, $query);

// Fetch existing schedules
$schedules_query = "SELECT s.id, s.employee_id, s.day_of_week, s.start_time, s.end_time, s.scheduled_hours, e.name AS employee_name FROM schedules s JOIN employees e ON s.employee_id = e.id ORDER BY FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), s.employee_id";
$schedules_result = mysqli_query($sql_connect, $schedules_query);

mysqli_close($sql_connect);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Directory</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .header {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .header a {
            color: white;
            text-decoration: none;
            background: #0056b3;
            padding: 5px 10px;
            border-radius: 3px;
            margin-left: 10px;
        }
        .header a:hover {
            background: #004085;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
        }
        h1 {
            color: #333;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background: #007bff;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        tr:hover {
            background: #f0f0f0;
        }
        .nav-links {
            margin-bottom: 20px;
            text-align: center;
        }
        .nav-links a {
            display: inline-block;
            padding: 10px 15px;
            margin: 5px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 3px;
        }
        .nav-links a:hover {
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
        form {
            margin-bottom: 20px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        button {
            padding: 10px 15px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        button:hover {
            background: #218838;
        }
        a {
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="header">
        <div><h2>Employee Directory</h2></div>
        <div>
            <a href="attendance.php">Attendance</a>
            <a href="payroll.php">Payroll</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h1>All Employees</h1>

        <?php if ($message): ?>
            <div class="message <?php echo $error ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="nav-links">
            <a href="?add=1">Add New Employee</a>
        </div>
        
        <?php if ($edit_mode && $edit_record): ?>
            <h2>Edit Employee</h2>
            <form method="post" action="employees.php">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="original_id" value="<?php echo $edit_record['id']; ?>">
                <label>Name: <input type="text" name="name" value="<?php echo htmlspecialchars($edit_record['name']); ?>" required></label><br>
                <label>Position: <input type="text" name="position" value="<?php echo htmlspecialchars($edit_record['position']); ?>" required></label><br>
                <label>Rate Per Hour: <input type="number" step="0.01" name="rate" value="<?php echo $edit_record['rate_per_hour']; ?>" required></label><br>
                <label>Daily Rate: <input type="number" step="0.01" name="daily_rate" value="<?php echo $edit_record['daily_rate']; ?>" required></label><br>
                <button type="submit">Update</button>
                <a href="employees.php">Cancel</a>
            </form>
        <?php elseif (isset($_GET['add'])): ?>
            <h2>Add New Employee</h2>
            <form method="post" action="employees.php">
                <input type="hidden" name="action" value="add">
                <label>Name: <input type="text" name="name" required></label><br>
                <label>Position: <input type="text" name="position" required></label><br>
                <label>Rate Per Hour: <input type="number" step="0.01" name="rate" required></label><br>
                <label>Daily Rate: <input type="number" step="0.01" name="daily_rate" required></label><br>
                <button type="submit">Add</button>
                <a href="employees.php">Cancel</a>
            </form>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Rate Per Hour (₱)</th>
                    <th>Daily Rate (₱)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['position']); ?></td>
                        <td><?php echo htmlspecialchars($row['rate_per_hour']); ?></td>
                        <td><?php echo htmlspecialchars($row['daily_rate']); ?></td>
                        <td>
                            <a href="?edit=<?php echo $row['id']; ?>">Edit</a> |
                            <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <h2>Employee Schedules</h2>
        <form method="post" action="employees.php">
            <input type="hidden" name="action" value="add_schedule">
            <label>Employee:
                <select name="schedule_employee_id" required>
                    <option value="">Select employee</option>
                    <?php mysqli_data_seek($result, 0); while ($emp = mysqli_fetch_assoc($result)): ?>
                        <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['name'] . ' (' . $emp['position'] . ')'); ?></option>
                    <?php endwhile; ?>
                </select>
            </label>
            <label>Day of Week: <select name="day_of_week" required>
                    <option value="">Select day</option>
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                    <option value="Saturday">Saturday</option>
                    <option value="Sunday">Sunday</option>
                </select>
            </label>
            <label>Start Time: <input type="time" name="start_time" required></label>
            <label>End Time: <input type="time" name="end_time" required></label>
            <label>Scheduled Hours: <input type="number" step="0.25" name="scheduled_hours" required></label>
            <button type="submit">Add Schedule</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Schedule ID</th>
                    <th>Employee</th>
                    <th>Day</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Hours</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($schedules_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['employee_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['day_of_week']); ?></td>
                        <td><?php echo htmlspecialchars($row['start_time']); ?></td>
                        <td><?php echo htmlspecialchars($row['end_time']); ?></td>
                        <td><?php echo htmlspecialchars($row['scheduled_hours']); ?></td>
                        <td><a href="?delete_schedule=<?php echo $row['id']; ?>" onclick="return confirm('Remove this schedule?')">Delete</a></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
