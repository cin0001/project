
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_name']) && trim((string)$_SESSION['user_name']) !== "";
$userName = $isLoggedIn ? trim((string)$_SESSION['user_name']) : "";

$userAvatar = (isset($_SESSION['user_avatar']) && trim((string)$_SESSION['user_avatar']) !== "")
    ? trim((string)$_SESSION['user_avatar'])
    : "userdefault.png";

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

$passDate = (isset($_GET['date']) && $_GET['date'] != "")
    ? $_GET['date']
    : date("Y-m-d");

$sql = "SELECT openplay_id, name, start_time, end_time, lvl, No_of_courts
        FROM OPENPLAY3_FINALS
        ORDER BY openplay_id ASC";

$result = sqlsrv_query($connect, $sql);

if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Open Plays | PickleClub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="openplays1.css">
</head>

<body>

    <nav class="navbar">
        <div class="container d-flex justify-content-between align-items-center">

            <a href="home.php" class="backhome">
                <span class="back-arrow">&larr;</span> Back to Home
            </a>

            <?php if ($isLoggedIn) { ?>

                <div class="logged-user">

                    <a href="userprofile.php" class="user-account">

                        <img
                            src="<?php echo htmlspecialchars($userAvatar); ?>"
                            alt="Profile Photo"
                            class="user-avatar"
                        >

                        <div class="user-details">
                            <span class="user-name">
                                <?php echo htmlspecialchars($userName); ?>
                            </span>

                            <span class="user-status">
                                Player Account
                            </span>
                        </div>

                    </a>

                    <a href="logout.php" class="logout-btn">
                        Logout
                    </a>

                </div>

            <?php } else { ?>

                <a href="login.php" class="login-btn">
                    Login
                </a>

            <?php } ?>

        </div>
    </nav>

    <main class="container py-5" id="openp">

        <div class="page-heading">

            <p class="smallheading">PICKLEBALL COMMUNITY</p>

            <h2>Explore Open Plays</h2>

            <p>
                Find a game that fits your schedule and enjoy playing with others.
            </p>

        </div>

        <div class="row g-4">

            <?php
            while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {

                $id = $row['openplay_id'];
                $name = $row['name'];
                $start = $row['start_time'];
                $end = $row['end_time'];
                $lvl = $row['lvl'];
                $courts = $row['No_of_courts'];

                $photo = "pic4.jpeg";

                if ($start instanceof DateTime) {
                    $start = $start->format('g:i A');
                }

                if ($end instanceof DateTime) {
                    $end = $end->format('g:i A');
                }

                $courtLabel = ($courts == 1) ? "Court" : "Courts";

                $joinUrl = "courtrental.php?openplay_id="
                    . urlencode($id)
                    . "&date="
                    . urlencode($passDate);
            ?>

                <div class="col-12 col-md-6 col-lg-4">

                    <div class="card sagame h-100">

                        <img
                            src="<?php echo htmlspecialchars($photo); ?>"
                            class="daimg1 card-img-top"
                            alt="<?php echo htmlspecialchars($name); ?>"
                        >

                        <div class="card-body gameinfo d-flex flex-column">

                            <h5 class="card-title">
                                <?php echo htmlspecialchars($name); ?>
                            </h5>

                            <p class="card-text">
                                <?php echo htmlspecialchars($start); ?>
                                -
                                <?php echo htmlspecialchars($end); ?>
                            </p>

                            <p class="details mb-4">
                                <?php echo htmlspecialchars((string)$lvl); ?>
                                <span class="detail-separator">·</span>
                                <?php echo htmlspecialchars((string)$courts); ?>
                                <?php echo $courtLabel; ?>
                            </p>

                            <a
                                href="<?php echo htmlspecialchars($joinUrl); ?>"
                                class="btn joinka w-100 mt-auto"
                            >
                                JOIN GAME
                            </a>

                        </div>

                    </div>

                </div>

            <?php
            }
            ?>

        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
sqlsrv_free_stmt($result);
sqlsrv_close($connect);
?>
