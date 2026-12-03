
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_name']) && trim((string)$_SESSION['user_name']) !== "";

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

$query = isset($_GET['q']) ? trim((string)$_GET['q']) : "";
$passDate = (isset($_GET['date']) && $_GET['date'] !== "")
    ? $_GET['date']
    : date("Y-m-d");

$sql = "SELECT user_id, name, email, role
        FROM REGIS_FINALS
        WHERE role = 2";

$params = [];

if ($query !== "") {
    $sql .= " AND name LIKE ?";
    $params[] = "%" . $query . "%";
}

$sql .= " ORDER BY name ASC";

$result = sqlsrv_query($connect, $sql, $params);

if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}

$venues = [];

while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
    if (isset($row['name']) && trim((string)$row['name']) !== "") {
        $vId = (int)$row['user_id'];
        $uploadedPhoto = "";

        $upSql = "SELECT TOP 1 filepath
                  FROM VENUE_UPLOAD
                  WHERE user_id = ?
                  ORDER BY upload_id DESC";
        $upRes = sqlsrv_query($connect, $upSql, [$vId]);

        if ($upRes === false) {
            die(print_r(sqlsrv_errors(), true));
        }

        $upRow = sqlsrv_fetch_array($upRes, SQLSRV_FETCH_ASSOC);
        if ($upRow && isset($upRow['filepath']) && trim((string)$upRow['filepath']) !== "") {
            $uploadedPhoto = trim((string)$upRow['filepath']);
        }

        $row['venue_photo'] = $uploadedPhoto;
        $venues[] = $row;
    }
}

$venueCount = count($venues);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Search Venues | Pickleball Club</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="venue.css">
</head>

<body>

    <nav class="navbar">
        <div class="container d-flex justify-content-between align-items-center">

            <a href="home.php" class="backhome">
                ← Back to Home
            </a>

            <a class="navbar-brand" href="home.php">
                <span class="bname">PICKLEBALL CLUB</span>
                <img src="logo2.png" alt="Pickleball Club Logo">
            </a>

            <?php if ($isLoggedIn) { ?>

                <a href="logout.php" class="btn btn-sm btn-outline-secondary">
                    Logout
                </a>

            <?php } else { ?>

                <a href="login.php" class="btn btn-sm"
                   style="background-color: #F28C28; color: #FFFFFF; font-weight: bold;">
                    Login
                </a>

            <?php } ?>

        </div>
    </nav>

    <section class="venue-header">

        <div class="container">

            <p class="section-tag">FIND YOUR NEXT GAME</p>

            <h1>Explore Pickleball Venues</h1>

            <p class="header-description">
                Discover courts, explore different venues, and find the perfect
                place for your next pickleball game.
            </p>

            <form class="venue-search" id="venueSearch" action="search.php" method="GET">

                <input
                    type="search"
                    id="searchInput"
                    name="q"
                    value="<?php echo htmlspecialchars($query); ?>"
                    placeholder="Search venue name..."
                    aria-label="Search venue name"
                >

                <button type="submit">Search</button>

            </form>

        </div>

    </section>

    <main class="venue-section">

        <div class="container">

            <div class="results-heading">

                <div>
                    <p class="section-tag">AVAILABLE PLACES</p>
                    <h2>Discover Venues</h2>
                </div>

                <span class="results-count" id="resultsCount">
                    <?php echo $venueCount . " " . ($venueCount === 1 ? "Venue" : "Venues"); ?>
                </span>

            </div>

            <?php if ($venueCount > 0) { ?>

                <div class="row g-4" id="venueList">

                    <?php foreach ($venues as $index => $venue) {

                        $venueName = trim((string)$venue['name']);

                        $fallbackImg = ($index % 3 === 0)
                            ? "pic1.jpg"
                            : (($index % 3 === 1) ? "pic3.jpeg" : "pic5.jpg");

                        $venueImg = ($venue['venue_photo'] !== "")
                            ? $venue['venue_photo']
                            : $fallbackImg;

                    ?>

                        <div class="col-lg-4 col-md-6 venue-item">

                            <div class="venue-card h-100 d-flex flex-column">

                                <div class="venue-image">

                                    <img
                                        src="<?php echo htmlspecialchars($venueImg); ?>"
                                        alt="<?php echo htmlspecialchars($venueName); ?>"
                                    >

                                    <span class="venue-label">Venue</span>

                                </div>

                                <div class="venue-info d-flex flex-column flex-grow-1">

                                    <h3>
                                        <?php echo htmlspecialchars($venueName); ?>
                                    </h3>

                                    <p>
                                        Check open plays and find your next
                                        pickleball game at
                                        <?php echo htmlspecialchars($venueName); ?>.
                                    </p>

                                    <div class="mt-auto pt-2">

                                        <a
                                            href="openplays.php?date=<?php echo urlencode($passDate); ?>"
                                            class="view-venue"
                                        >
                                            Open Plays <span>→</span>
                                        </a>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php } ?>

                </div>

            <?php } else { ?>

                <div class="no-results" id="noResults" style="display: block;">

                    <h3>No venues found</h3>

                    <p>
                        We couldn't find a venue matching your search.
                        Try searching for another name.
                    </p>

                </div>

            <?php } ?>

        </div>

    </main>

    <footer class="footer">

        <div class="container text-center">

            <h5>PICKLEBALL CLUB</h5>

            <p>Find your court. Find your game.</p>

            <div class="footer-links">

                <a href="home.php">Home</a>
                <a href="home.php#courts">Explore Courts</a>
                <a href="openplay.php">Open Plays</a>

            </div>

            <p class="copyright">
                © 2026 Pickleball Club. All Rights Reserved.
            </p>

        </div>

    </footer>

</body>
</html>

<?php
sqlsrv_free_stmt($result);
sqlsrv_close($connect);
?>
