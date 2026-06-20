<?php
session_start();
include('config.php');

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Compare plain text password
            if ($password === $user['password']) {
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } elseif ($user['role'] === 'manager') {
                    header("Location: manager_dashboard.php");
                } elseif ($user['role'] === 'staff') {
                    header("Location: staff_dashboard.php");
                }
                exit();
            } else {
                $error = "❌ Invalid username or password!";
            }
        } else {
            $error = "❌ Invalid username or password!";
        }
    } else {
        $error = "⚠️ Please enter both username and password.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Login - Awash Bank School Fees System</title>
<style>
body {
  font-family: Arial;
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100vh;
  background: #f5f7fa;
}
form {
  background: white;
  padding: 30px;
  border-radius: 10px;
  box-shadow: 0 0 15px rgba(0,0,0,0.2);
  width: 340px;
  text-align: center;
}
input, button {
  width: 90%;
  padding: 10px;
  margin: 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
}
button {
  background: #005baa;
  color: white;
  cursor: pointer;
}
button:hover { background: #004080; }
.error { color: red; margin-top: 10px; }
</style>
</head>
<body>
<form method="POST">
  <img src="logo awash.png" width="60"><br>
  <h2>Awash Bank Login</h2>
  <input type="text" name="username" placeholder="Username" required><br>
  <input type="password" name="password" placeholder="Password" required><br>
  <button type="submit">Login</button>
  <?php if($error) echo "<div class='error'>$error</div>"; ?>
</form>
</body>
</html>
