<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $plan = "Basic";

    
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if($result->num_rows > 0){
        echo "<script>alert('Email already registered!');</script>";
    } else {

        $stmt = $conn->prepare("INSERT INTO users (name,email,password,plan) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss",$name,$email,$password,$plan);

        if($stmt->execute()){

            // IMPORTANT: Set message BEFORE redirect
            $_SESSION['message'] = "🎉 Registration Successful! You are now a Basic Member!";

            header("Location: login.php");
            exit();
        } else {
            echo "<script>alert('Registration Failed!');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Register</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
<h2>Register</h2>

<form method="POST">
<input type="text" name="name" placeholder="Name" required>
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password" required>
<button type="submit">Register</button>
</form>

</div>

</body>
</html>