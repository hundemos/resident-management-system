<?php
// =======================================
// MODERN RESIDENT LOGIN PAGE
// =======================================

session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';

if (isset($_POST['login'])) {

    $first_name = trim($_POST['first_name']);
    $kebele_id = trim($_POST['kebele_id']);

    // FIND RESIDENT

    $stmt = $conn->prepare("
        SELECT id, fname, lname, mname, kebele_id, phone, email, status, id_card_expiry_date
        FROM individual
        WHERE fname = ? AND kebele_id = ? AND status = 'active'
    ");

    $stmt->bind_param("ss", $first_name, $kebele_id);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $resident = $result->fetch_assoc();

        // SESSION

        $_SESSION['resident_id'] = $resident['id'];
        $_SESSION['resident_name'] = $resident['fname'] . ' ' . $resident['lname'];
        $_SESSION['resident_kebele_id'] = $resident['kebele_id'];
        $_SESSION['resident_login'] = true;
        $_SESSION['user_role'] = 'resident';

        header("Location: resident/dashboard.php");
        exit();
    } else {

        $error = "Invalid First Name or Kebele ID.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resident Portal</title>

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
            background: linear-gradient(135deg, #052e16, #064e3b, #065f46);
            position: relative;
        }

        /* BACKGROUND EFFECTS */

        .bg-circle {
            position: absolute;
            border-radius: 50%;
            filter: blur(90px);
            opacity: 0.4;
            animation: float 8s infinite ease-in-out;
        }

        .circle1 {
            width: 260px;
            height: 260px;
            background: #22c55e;
            top: -80px;
            left: -80px;
        }

        .circle2 {
            width: 240px;
            height: 240px;
            background: #10b981;
            bottom: -70px;
            right: -70px;
            animation-delay: 2s;
        }

        .circle3 {
            width: 170px;
            height: 170px;
            background: #34d399;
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
                transform: translateY(-18px);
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
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg,
                    rgba(34, 197, 94, 0.22),
                    rgba(16, 185, 129, 0.12));
        }

        /* COMMUNITY VISUAL */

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
            background: linear-gradient(135deg, #22c55e, #10b981);
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 34px;
            z-index: 5;
            box-shadow: 0 0 35px rgba(34, 197, 94, 0.45);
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

        /* LINES */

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
            border: 2px solid #22c55e;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.12);
        }

        /* BUTTON */

        .login-btn {
            width: 100%;
            height: 56px;
            border: none;
            border-radius: 16px;
            background: linear-gradient(135deg, #22c55e, #10b981);
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(34, 197, 94, 0.35);
        }

        /* INFO BOX */

        .info-box {
            margin-top: 20px;
            background: #ecfdf5;
            border-left: 4px solid #22c55e;
            padding: 14px;
            border-radius: 14px;
            font-size: 13px;
            color: #166534;
        }

        /* FOOTER */

        .footer {
            margin-top: 22px;
            text-align: center;
        }

        .footer a {
            color: #16a34a;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .footer a:hover {
            color: #15803d;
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
                    <h2>Resident Portal</h2>
                    <p>Login with your resident information</p>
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
                                name="first_name"
                                class="form-control"
                                placeholder="First Name"
                                required
                                autofocus>

                        </div>

                    </div>

                    <div class="form-group">

                        <div class="input-box">

                            <i class="fas fa-id-card"></i>

                            <input
                                type="text"
                                name="kebele_id"
                                class="form-control"
                                placeholder="KEB-2025-0001"
                                required>

                        </div>

                    </div>

                    <button type="submit" name="login" class="login-btn">

                        <i class="fas fa-right-to-bracket"></i>
                        Access Portal

                    </button>

                </form>

                <div class="info-box">

                    <i class="fas fa-circle-info"></i>
                    Your Kebele ID is printed on your resident ID card.

                </div>

                <div class="footer">

                    <a href="login.php">

                        <i class="fas fa-user-shield"></i>
                        Staff / Admin Login

                    </a>

                </div>

            </div>

        </div>

    </div>

</body>

</html>