<?php
include "config/db.php"; 

session_start();
$message = "";

if(isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Fetch user
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        // Verify password
        if(password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role']; // admin or user
            header("Location: index.php/");
             exit();
        } else {
            $message = '<div class="alert alert-danger">Incorrect password!</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Email Not Found!</div>';
    }
}
?>



<title>Login Form</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: linear-gradient(to right, #c0b9bfff, #d68658ff, #cead4cff);
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: Arial, sans-serif;
}

.card {
    border-radius: 15px;
    width: 100%;
    max-width: 400px;
}

.card-header {
    border-top-left-radius: 15px;
    border-top-right-radius: 15px;
    background: #343a40;
    color: #fff;
    text-align: center;
}
</style>
</head>

<body>

    <div class="card shadow-lg">
        <div class="card-header">
            <h4>Login</h4>
        </div>
        <div class="card-body">
            <?= $message ?>
            <form method="POST" action="">
                <!-- Email -->
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email"
                        required>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                        placeholder="Enter your password" required>
                </div>

                <!-- Remember Me -->
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="remember">
                    <label class="form-check-label" for="remember">Remember Me</label>
                </div>

                <!-- Submit Button -->
                <div class="d-grid">
                    <button type="submit" name="login" class="btn btn-primary btn-lg">Login</button>
                </div>

                <!-- Forgot Password -->
                <div class="text-center mt-3">
                    <a href="#" class="text-decoration-none">Forgot Password?</a>
                    <!-- <a href="index.php" class="text-decoration-none">Index </a> -->
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>