<?php
// ================================
// MODERN LOGIN PAGE
// ================================

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $sql = "SELECT * FROM users WHERE username = ? AND status = 'active'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $user = $result->fetch_assoc();

        if ($user['password'] == md5($password)) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_fullname'] = $user['full_name'];

            $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");

            switch ($user['role']) {

                case 'super_admin':
                    header("Location: index.php");
                    break;

                case 'kebele_manager':
                    header("Location: dashboard/manager.php");
                    break;

                case 'registration_officer':
                    header("Location: dashboard/officer.php");
                    break;

                case 'data_clerk':
                    header("Location: dashboard/clerk.php");
                    break;

                default:
                    header("Location: index.php");
            }

            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Username not found or account inactive!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Modern Resident Login</title>

    <!-- GOOGLE FONT -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- FONT AWESOME -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            background: linear-gradient(135deg, #0f172a, #1e1b4b, #312e81);
            position: relative;
        }

        /* BACKGROUND EFFECT */

        .bg-circle {
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            opacity: 0.45;
            animation: float 8s infinite ease-in-out;
        }

        .circle1 {
            width: 280px;
            height: 280px;
            background: #6366f1;
            top: -80px;
            left: -80px;
        }

        .circle2 {
            width: 240px;
            height: 240px;
            background: #8b5cf6;
            bottom: -70px;
            right: -70px;
            animation-delay: 2s;
        }

        .circle3 {
            width: 180px;
            height: 180px;
            background: #06b6d4;
            top: 45%;
            left: 60%;
            animation-delay: 4s;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-20px);
            }
        }

        /* CONTAINER */

        .container {
            width: 100%;
            max-width: 850px;
            padding: 20px;
            position: relative;
            z-index: 10;
        }

        .login-wrapper {
            display: grid;
            grid-template-columns: 0.9fr 1fr;
            border-radius: 28px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
        }

        /* LEFT SIDE */

        .left-side {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg,
                    rgba(99, 102, 241, 0.25),
                    rgba(139, 92, 246, 0.12));
            overflow: hidden;
        }

        /* COMMUNITY NETWORK */

        .community-visual {
            position: relative;
            width: 260px;
            height: 260px;
        }

        .center-circle {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 34px;
            z-index: 5;
            box-shadow: 0 0 35px rgba(99, 102, 241, 0.5);
        }

        .mini-circle {
            position: absolute;
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 18px;
            animation: float 5s infinite ease-in-out;
            z-index: 4;
        }

        .c1 {
            top: 0;
            left: 50%;
            transform: translateX(-50%);
        }

        .c2 {
            top: 25%;
            right: 0;
        }

        .c3 {
            bottom: 15%;
            right: 15%;
        }

        .c4 {
            bottom: 15%;
            left: 15%;
        }

        .c5 {
            top: 25%;
            left: 0;
        }

        /* CONNECTION LINES */

        .line {
            position: absolute;
            height: 2px;
            background: rgba(255, 255, 255, 0.15);
            transform-origin: left center;
            z-index: 1;
        }

        .l1 {
            width: 75px;
            top: 58px;
            left: 128px;
            transform: rotate(90deg);
        }

        .l2 {
            width: 85px;
            top: 90px;
            left: 145px;
            transform: rotate(25deg);
        }

        .l3 {
            width: 85px;
            top: 175px;
            left: 145px;
            transform: rotate(-25deg);
        }

        .l4 {
            width: 85px;
            top: 175px;
            left: 45px;
            transform: rotate(25deg);
        }

        .l5 {
            width: 85px;
            top: 90px;
            left: 45px;
            transform: rotate(-25deg);
        }

        /* RIGHT SIDE */

        .right-side {
            background: rgba(255, 255, 255, 0.96);
            padding: 40px 35px;
        }

        .login-header {
            margin-bottom: 28px;
        }

        .login-header h2 {
            font-size: 30px;
            color: #111827;
            margin-bottom: 6px;
        }

        .login-header p {
            font-size: 14px;
            color: #6b7280;
        }

        /* ERROR */

        .error-box {
            background: #fee2e2;
            color: #dc2626;
            padding: 14px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 14px;
            border: 1px solid #fecaca;
        }

        /* FORM */

        .form-group {
            margin-bottom: 20px;
        }

        .input-box {
            position: relative;
        }

        .input-box i {
            position: absolute;
            top: 50%;
            left: 18px;
            transform: translateY(-50%);
            color: #6b7280;
        }

        .form-control {
            width: 100%;
            height: 56px;
            border: none;
            border-radius: 16px;
            background: #f1f5f9;
            padding-left: 50px;
            font-size: 15px;
            transition: 0.3s;
        }

        .form-control:focus {
            outline: none;
            background: white;
            border: 2px solid #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        /* BUTTON */

        .login-btn {
            width: 100%;
            height: 56px;
            border: none;
            border-radius: 16px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.35);
        }

        /* DIVIDER */

        .divider {
            text-align: center;
            margin: 24px 0;
            color: #6b7280;
            font-size: 13px;
            position: relative;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: #d1d5db;
        }

        .divider::before {
            left: 0;
        }

        .divider::after {
            right: 0;
        }

        /* RESIDENT BUTTON */

        .resident-btn {
            width: 100%;
            height: 54px;
            border-radius: 16px;
            background: #eef2ff;
            color: #4f46e5;
            text-decoration: none;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            transition: 0.3s;
        }

        .resident-btn:hover {
            background: #6366f1;
            color: white;
            transform: translateY(-2px);
        }

        /* FOOTER */

        .footer {
            margin-top: 22px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
        }

        /* MOBILE */

        @media(max-width:850px) {

            .login-wrapper {
                grid-template-columns: 1fr;
            }

            .left-side {
                display: none;
            }

            .right-side {
                padding: 35px 25px;
            }
        }
    </style>

</head>

<body>

    <!-- BACKGROUND -->

    <div class="bg-circle circle1"></div>
    <div class="bg-circle circle2"></div>
    <div class="bg-circle circle3"></div>

    <!-- CONTAINER -->

    <div class="container">

        <div class="login-wrapper">

            <!-- LEFT SIDE -->

            <div class="left-side">

                <div class="community-visual">

                    <div class="center-circle">
                        <i class="fas fa-users"></i>
                    </div>

                    <div class="mini-circle c1">
                        <i class="fas fa-user"></i>
                    </div>

                    <div class="mini-circle c2">
                        <i class="fas fa-user"></i>
                    </div>

                    <div class="mini-circle c3">
                        <i class="fas fa-user"></i>
                    </div>

                    <div class="mini-circle c4">
                        <i class="fas fa-user"></i>
                    </div>

                    <div class="mini-circle c5">
                        <i class="fas fa-user"></i>
                    </div>

                    <div class="line l1"></div>
                    <div class="line l2"></div>
                    <div class="line l3"></div>
                    <div class="line l4"></div>
                    <div class="line l5"></div>

                </div>

            </div>

            <!-- RIGHT SIDE -->

            <div class="right-side">

                <div class="login-header">
                    <h2>Welcome Back</h2>
                    <p>Sign in to continue</p>
                </div>

                <?php if ($error): ?>

                    <div class="error-box">
                        <i class="fas fa-circle-exclamation"></i>
                        <?php echo $error; ?>
                    </div>

                <?php endif; ?>

                <form method="POST">

                    <div class="form-group">

                        <div class="input-box">

                            <i class="fas fa-user"></i>

                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                placeholder="Username"
                                required
                                autofocus>

                        </div>

                    </div>

                    <div class="form-group">

                        <div class="input-box">

                            <i class="fas fa-lock"></i>

                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                placeholder="Password"
                                required>

                        </div>

                    </div>

                    <button type="submit" name="login" class="login-btn">

                        <i class="fas fa-right-to-bracket"></i>
                        Login

                    </button>

                </form>

                <div class="divider">OR</div>

                <a href="resident-login.php" class="resident-btn">

                    <i class="fas fa-users"></i>
                    Resident Portal

                </a>

                <div class="footer">
                    © <?php echo date('Y'); ?> Resident System
                </div>

            </div>

        </div>

    </div>

</body>

</html>