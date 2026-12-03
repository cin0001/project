
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$serverName = "LAPTOP-3S9OQJTN\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$connect = sqlsrv_connect($serverName, $connectionOptions);
if ($connect === false) {
    die(print_r(sqlsrv_errors(), true));
}

$errorMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = isset($_POST["email"]) ? trim((string)$_POST["email"]) : "";
    $pass  = isset($_POST["pass"]) ? trim((string)$_POST["pass"]) : "";

    $safeEmail = str_replace("'", "''", $email);
    $safePass  = str_replace("'", "''", $pass);

    $sql2 = "SELECT user_id, name, email, password, role
             FROM REGIS_FINALS
             WHERE email = '$safeEmail' AND password = '$safePass'";
    $result2 = sqlsrv_query($connect, $sql2);
    if ($result2 === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $accarray = sqlsrv_fetch_array($result2, SQLSRV_FETCH_ASSOC);

    if ($accarray != null) {
        $forrole = $accarray['role'];

        $_SESSION['user_id']    = $accarray['user_id'];
        $_SESSION['user_name']  = trim((string)$accarray['name']) !== "" ? trim((string)$accarray['name']) : $accarray['email'];
        $_SESSION['user_email'] = $accarray['email'];
        $_SESSION['user_role']  = $forrole;

        if ($forrole == 2) {
            header("Location: admin.php");
            exit;
        } else {
            header("Location: openplays.php");
            exit;
        }
    } else {
        header("Location: error.html");
        exit;
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Pickleball Club</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="login1.3.css">

</head>

<body>

    <nav class="navbar">
        <div class="container d-flex align-items-center justify-content-between">

            <a href="home.php" class="backhome">
                ← Back to Home
            </a>

            <a class="navbar-brand" href="home.php">
                <span class="bname">PICKLEBALL CLUB</span>
                <img src="logo2.png" alt="Pickleball Club Logo">
            </a>

        </div>
    </nav>

    <div class="container min-vh-100 d-flex justify-content-center align-items-center">

        <div class="card dacard p-4 shadow">

            <h2 class="text-center mb-2">Welcome Back!</h2>

            <p class="text-center text-muted mb-4">
                Login to your account
            </p>

            <form action="login.php" method="post" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        placeholder="Enter your email"
                        required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>

                    <input
                        type="password"
                        name="pass"
                        class="form-control"
                        placeholder="Enter your password"
                        required>
                </div>

                <button type="submit" name="submit" class="btn btnforlogin w-100">
                    Log In
                </button>

            </form>

            <p class="text-center mt-4 mb-0">
                Don't have an account?
                <a href="Registration.html">Sign Up</a>
            </p>

        </div>

    </div>

</body>
</html>
