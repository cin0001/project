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

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$venueName = "PICKLE CLUB";
$isVenueAdmin = false;
$uploadMsg = "";
$uploadErr = "";

if ($userId > 0) {
    $sql = "SELECT TOP 1 name, role
            FROM REGIS_FINALS
            WHERE user_id = ? AND role = 2";
    $stmt = sqlsrv_query($connect, $sql, [$userId]);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    if ($row && (int)$row['role'] === 2) {
        $isVenueAdmin = true;
        if (isset($row['name']) && trim((string)$row['name']) !== "") {
            $venueName = trim((string)$row['name']);
            $_SESSION['user_name'] = $venueName;
            $_SESSION['user_role'] = 2;
        }
    } else if (isset($_SESSION['user_name']) && trim((string)$_SESSION['user_name']) !== "") {
        $venueName = trim((string)$_SESSION['user_name']);
    }
}

// Handle venue photo upload into VENUE_UPLOAD
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["venue_photo"])) {
    if ($userId <= 0 || !$isVenueAdmin) {
        $uploadErr = "Please log in with a venue account (role 2) first.";
    } else if (!isset($_FILES["venue_photo"]["error"]) || $_FILES["venue_photo"]["error"] !== UPLOAD_ERR_OK) {
        $uploadErr = "Please choose a valid image file.";
    } else {
        if (!is_dir("uploads")) {
            mkdir("uploads", 0777, true);
        }

        $origName = basename((string)$_FILES["venue_photo"]["name"]);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ["jpg", "jpeg", "png", "gif", "webp"];

        if (!in_array($ext, $allowedExt, true)) {
            $uploadErr = "Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.";
        } else {
            $newFileName = "venue_" . $userId . "_" . time() . "." . $ext;
            $targetPath  = "uploads/" . $newFileName;

            if (move_uploaded_file($_FILES["venue_photo"]["tmp_name"], $targetPath)) {
                $insSql = "INSERT INTO VENUE_UPLOAD (upload_id, filename, filepath, user_id)
                           VALUES ((SELECT ISNULL(MAX(upload_id), 0) + 1 FROM VENUE_UPLOAD), ?, ?, ?)";
                $insRes = sqlsrv_query($connect, $insSql, [$newFileName, $targetPath, $userId]);

                if ($insRes === false) {
                    die(print_r(sqlsrv_errors(), true));
                }

                $uploadMsg = "Venue photo updated!";
            } else {
                $uploadErr = "Failed to save uploaded image.";
            }
        }
    }
}

// Fetch latest venue photo from VENUE_UPLOAD
$venuePhoto = "";
if ($userId > 0) {
    $picSql = "SELECT TOP 1 filepath
               FROM VENUE_UPLOAD
               WHERE user_id = ?
               ORDER BY upload_id DESC";
    $picRes = sqlsrv_query($connect, $picSql, [$userId]);
    if ($picRes === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    $picRow = sqlsrv_fetch_array($picRes, SQLSRV_FETCH_ASSOC);
    if ($picRow && isset($picRow['filepath']) && trim((string)$picRow['filepath']) !== "") {
        $venuePhoto = trim((string)$picRow['filepath']);
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($venueName); ?> | Admin Page</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="admin.css">
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar bg-white py-3">

        <div class="container d-flex justify-content-between align-items-center">

            <a href="home.php" class="backhome">
                ← Back to Home
            </a>

            <div class="d-flex align-items-center gap-3">
                <span class="adminlabel">ADMIN PANEL</span>
                <?php if ($userId > 0) { ?>
                    <a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
                <?php } ?>
            </div>

        </div>

    </nav>


    <!-- MAIN ADMIN CONTENT -->
    <section class="container my-5">

        <?php if ($uploadMsg !== "") { ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($uploadMsg); ?></div>
        <?php } ?>

        <?php if ($uploadErr !== "") { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($uploadErr); ?></div>
        <?php } ?>

        <div class="row align-items-center g-5">

            <!-- LEFT SIDE: MANAGEMENT OPTIONS -->
            <div class="col-12 col-md-5">

                <!-- MANAGE OPEN PLAYS -->
                <a href="manageopenplays.php" class="management-link">

                    <div class="card management-card">

                        <div class="card-body">

                            <h4>MANAGE OPEN PLAYS</h4>

                            <p>Create and Edit Open Plays</p>

                            <div class="card-photo"></div>

                        </div>

                    </div>

                </a>


                <!-- MANAGE COURTS -->
                <a href="managecourts.php" class="management-link">

                    <div class="card management-card">

                        <div class="card-body">

                            <h4>MANAGE COURTS</h4>

                            <p>Court rentals and bookings</p>

                            <div class="card-photo"></div>

                        </div>

                    </div>

                </a>

            </div>


            <!-- RIGHT SIDE: VENUE PROFILE -->
            <div class="col-12 col-md-7 venue-section">

                <h1><?php echo htmlspecialchars($venueName); ?></h1>

                <p class="admin-subtitle">ADMIN PAGE</p>

                <!-- Venue photo area -->
                <div class="venue-photo" style="overflow: hidden;">
                    <?php if ($venuePhoto !== "") { ?>
                        <img src="<?php echo htmlspecialchars($venuePhoto); ?>"
                             alt="<?php echo htmlspecialchars($venueName); ?>"
                             style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;">
                    <?php } ?>
                </div>

                <a href="#" class="change-photo" id="changePhotoToggle">
                    CHANGE VENUE PHOTO
                </a>

                <form method="POST" enctype="multipart/form-data" id="venuePhotoForm" class="mt-3" style="display: none;">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <input type="file" name="venue_photo" accept="image/*" class="form-control" style="max-width: 300px;" required>
                        <button type="submit" class="btn btn-dark btn-sm">Save Photo</button>
                    </div>
                </form>

            </div>

        </div>

    </section>

    <script>
        const changePhotoToggle = document.getElementById("changePhotoToggle");
        const venuePhotoForm = document.getElementById("venuePhotoForm");

        if (changePhotoToggle && venuePhotoForm) {
            changePhotoToggle.addEventListener("click", function (e) {
                e.preventDefault();
                venuePhotoForm.style.display = (venuePhotoForm.style.display === "none") ? "block" : "none";
            });
        }
    </script>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
<?php
sqlsrv_close($connect);
?>