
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

$selectedDate = isset($_GET['date']) && $_GET['date'] !== ""
    ? $_GET['date']
    : date("Y-m-d");

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["sched_date"]) &&
    $_POST["sched_date"] !== "") {
    $selectedDate = $_POST["sched_date"];
}

$dateObj = DateTime::createFromFormat("Y-m-d", $selectedDate);

if (!$dateObj) {
    $dateObj = new DateTime();
    $selectedDate = $dateObj->format("Y-m-d");
}

$formattedFullDate = $dateObj->format("l, F j");
$isToday = ($selectedDate === date("Y-m-d"));

$saveMessage = "";
$uploadMessage = "";
$uploadError = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["upload_photo"])) {

    $uploadOpenplayId = isset($_POST["upload_openplay_id"])
        ? (int)$_POST["upload_openplay_id"]
        : 0;

    if ($uploadOpenplayId <= 0) {
        $uploadError = "Invalid Open Play selected.";
    } elseif (
        !isset($_FILES["openplay_photo"]) ||
        $_FILES["openplay_photo"]["error"] !== UPLOAD_ERR_OK
    ) {
        $uploadError = "Please select a photo to upload.";
    } else {

        $file = $_FILES["openplay_photo"];

        $maxFileSize = 5 * 1024 * 1024;

        if ($file["size"] > $maxFileSize) {
            $uploadError = "The photo must not exceed 5 MB.";
        } else {

            $imageInfo = @getimagesize($file["tmp_name"]);

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png"  => "png",
                "image/webp" => "webp"
            ];

            $mimeType = $imageInfo["mime"] ?? "";

            if (!$imageInfo || !isset($allowedTypes[$mimeType])) {
                $uploadError = "Only JPG, PNG, and WEBP images are allowed.";
            } else {

                $checkOpenplaySql = "
                    SELECT openplay_id
                    FROM OPENPLAY3_FINALS
                    WHERE openplay_id = ?
                ";

                $checkOpenplay = sqlsrv_query(
                    $connect,
                    $checkOpenplaySql,
                    [$uploadOpenplayId]
                );

                if ($checkOpenplay === false) {
                    die(print_r(sqlsrv_errors(), true));
                }

                if (!sqlsrv_fetch_array($checkOpenplay, SQLSRV_FETCH_ASSOC)) {
                    $uploadError = "The selected Open Play could not be found.";
                } else {

                    $uploadFolder = "uploads/openplay_photos";
                    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR .
                        "uploads" . DIRECTORY_SEPARATOR .
                        "openplay_photos";

                    if (
                        !is_dir($uploadDirectory) &&
                        !mkdir($uploadDirectory, 0755, true)
                    ) {
                        $uploadError = "Unable to create the upload folder.";
                    } else {

                        $extension = $allowedTypes[$mimeType];
                        $newFilename = "openplay_" .
                            $uploadOpenplayId . "_" .
                            bin2hex(random_bytes(8)) . "." .
                            $extension;

                        $destination = $uploadDirectory .
                            DIRECTORY_SEPARATOR .
                            $newFilename;

                        $relativePath = $uploadFolder . "/" . $newFilename;

                        if (!move_uploaded_file($file["tmp_name"], $destination)) {
                            $uploadError = "The photo could not be uploaded.";
                        } else {

                            $uploadUserId = isset($_SESSION["user_id"])
                                ? (int)$_SESSION["user_id"]
                                : null;

                            $dateUploaded = new DateTime();

                            $insertPhotoSql = "
                                INSERT INTO COURTRENTAL_UPLOAD
                                    (upload_id, filename, filepath, date_uploaded, user_id)
                                VALUES
                                    ((SELECT ISNULL(MAX(upload_id), 0) + 1 FROM COURTRENTAL_UPLOAD), ?, ?, ?, ?)
                            ";

                            $insertParams = [
                                $newFilename,
                                $relativePath,
                                $dateUploaded,
                                $uploadUserId
                            ];

                            $insertPhoto = sqlsrv_query(
                                $connect,
                                $insertPhotoSql,
                                $insertParams
                            );

                            if ($insertPhoto === false) {
                                if (file_exists($destination)) {
                                    unlink($destination);
                                }

                                $uploadError = "The photo could not be saved to the database.";
                            } else {
                                $uploadMessage = "Photo uploaded successfully!";

                                $selectedDate = isset($_POST["sched_date"]) &&
                                    $_POST["sched_date"] !== ""
                                    ? $_POST["sched_date"]
                                    : date("Y-m-d");
                            }
                        }
                    }
                }
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_slots"])) {

    $postOpenplayId = (int)$_POST["openplay_id"];
    $postCourtNo = (int)$_POST["court_no"];
    $postDate = str_replace("'", "''", $_POST["sched_date"]);

    $postSlots = isset($_POST["slots"]) && is_array($_POST["slots"])
        ? $_POST["slots"]
        : [];

    $delSql = "DELETE FROM COURTSCHED_FINALS
               WHERE openplay_id = '$postOpenplayId'
                 AND court_no = '$postCourtNo'
                 AND sched_date = '$postDate'";

    $delRes = sqlsrv_query($connect, $delSql);

    if ($delRes === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    foreach ($postSlots as $slotLabel => $slotStatus) {

        $safeSlot = str_replace("'", "''", $slotLabel);

        if ($slotStatus === "Booked") {
            $safeStatus = "Booked";
        } elseif ($slotStatus === "Selected") {
            $safeStatus = "Selected";
        } else {
            $safeStatus = "Available";
        }

        $insSql = "INSERT INTO COURTSCHED_FINALS
                   (openplay_id, court_no, sched_date, time_slot, status)
                   VALUES
                   ('$postOpenplayId', '$postCourtNo', '$postDate', '$safeSlot', '$safeStatus')";

        $insRes = sqlsrv_query($connect, $insSql);

        if ($insRes === false) {
            die(print_r(sqlsrv_errors(), true));
        }
    }

    $saveMessage = "Court $postCourtNo schedule for $postDate updated.";
    $selectedDate = $postDate;
}

$sql = "SELECT openplay_id, name, start_time, end_time, lvl, No_of_courts
        FROM OPENPLAY3_FINALS
        ORDER BY openplay_id ASC";

$result = sqlsrv_query($connect, $sql);

if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}

$openPlays = [];

while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
    $openPlays[] = $row;
}

$activeOpenplayId = isset($_GET['openplay_id'])
    ? (int)$_GET['openplay_id']
    : (isset($_POST['openplay_id']) ? (int)$_POST['openplay_id'] : 0);

$activeCourtNo = isset($_GET['court_no'])
    ? (int)$_GET['court_no']
    : (isset($_POST['court_no']) ? (int)$_POST['court_no'] : 0);

$activeOpenplay = null;

foreach ($openPlays as $op) {
    if ((int)$op['openplay_id'] === $activeOpenplayId) {
        $activeOpenplay = $op;
        break;
    }
}

if ($activeOpenplay && $activeCourtNo > (int)$activeOpenplay['No_of_courts']) {
    $activeCourtNo = 0;
}

$timeSlots = [];
$activeStartFormatted = "";
$activeEndFormatted = "";
$activeLvl = "";
$activeCourtsCount = 0;

if ($activeOpenplay) {

    $activeLvl = $activeOpenplay['lvl'];
    $activeCourtsCount = (int)$activeOpenplay['No_of_courts'];

    $rawStart = $activeOpenplay['start_time'];
    $rawEnd = $activeOpenplay['end_time'];

    if ($rawStart instanceof DateTime) {
        $startStr = $rawStart->format('H:i');
    } else {
        $startStr = substr((string)$rawStart, 0, 5);
    }

    if ($rawEnd instanceof DateTime) {
        $endStr = $rawEnd->format('H:i');
    } else {
        $endStr = substr((string)$rawEnd, 0, 5);
    }

    $start = DateTime::createFromFormat('H:i', $startStr);
    $end = DateTime::createFromFormat('H:i', $endStr);

    if ($start && $end) {

        $activeStartFormatted = $start->format('g:i A');
        $activeEndFormatted = $end->format('g:i A');

        if ($end < $start) {
            $end->modify('+1 day');
        }

        $current = clone $start;

        while ($current <= $end) {
            $timeSlots[] = $current->format('g:i A');
            $current->modify('+1 hour');
        }
    }
}

$savedSlotStates = [];

if ($activeOpenplay && $activeCourtNo > 0) {

    $slotSql = "
        SELECT time_slot, status
        FROM COURTSCHED_FINALS
        WHERE openplay_id = ?
          AND court_no = ?
          AND sched_date = ?
    ";

    $slotRes = sqlsrv_query(
        $connect,
        $slotSql,
        [$activeOpenplayId, $activeCourtNo, $selectedDate]
    );

    if ($slotRes === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    while ($sRow = sqlsrv_fetch_array($slotRes, SQLSRV_FETCH_ASSOC)) {

        $slotKey = trim((string)$sRow['time_slot']);
        $rawStatus = strtolower(trim((string)$sRow['status']));

        if ($rawStatus === "booked") {
            $savedSlotStates[$slotKey] = "Booked";
        } elseif ($rawStatus === "selected") {
            $savedSlotStates[$slotKey] = "Selected";
        } else {
            $savedSlotStates[$slotKey] = "Available";
        }
    }
}

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Courts | PickleClub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="managecourts1.css">

</head>

<body>

    <nav class="navbar">
        <div class="container">

            <a href="admin.php" class="backhome">
                ← Back to Admin
            </a>

            <span class="adminlabel">
                ADMIN PANEL
            </span>

        </div>
    </nav>

    <section class="container my-5">

        <div class="form-container">

            <div class="form-heading">

                <p class="smallheading">COURT MANAGEMENT</p>

                <h2>Manage Open Play Courts</h2>

                <p>
                    Select an open play from your schedule to view its courts,
                    then pick a court and date to edit.
                </p>

            </div>

            <?php if ($saveMessage !== "") { ?>
                <div class="alert alert-success mb-4">
                    <?php echo htmlspecialchars($saveMessage); ?>
                </div>
            <?php } ?>

            <?php if ($uploadMessage !== "") { ?>
                <div class="alert alert-success mb-4">
                    <?php echo htmlspecialchars($uploadMessage); ?>
                </div>
            <?php } ?>

            <?php if ($uploadError !== "") { ?>
                <div class="alert alert-danger mb-4">
                    <?php echo htmlspecialchars($uploadError); ?>
                </div>
            <?php } ?>

            <div class="mb-4">

                <label class="form-label d-block">Open Plays</label>

                <div class="list-group">

                    <?php foreach ($openPlays as $op) {

                        $opId = (int)$op['openplay_id'];
                        $opName = $op['name'];
                        $opLvl = $op['lvl'];
                        $opCourts = (int)$op['No_of_courts'];

                        $opStart = $op['start_time'];
                        $opEnd = $op['end_time'];

                        if ($opStart instanceof DateTime) {
                            $opStart = $opStart->format('g:i A');
                        } else {
                            $opStart = date('g:i A', strtotime(substr((string)$opStart, 0, 5)));
                        }

                        if ($opEnd instanceof DateTime) {
                            $opEnd = $opEnd->format('g:i A');
                        } else {
                            $opEnd = date('g:i A', strtotime(substr((string)$opEnd, 0, 5)));
                        }

                        $collapseId = "courtsCollapse" . $opId;
                        $uploadInputId = "photoInput" . $opId;

                        $isExpanded = ($opId === $activeOpenplayId) ? "show" : "";

                    ?>

                        <div class="list-group-item py-3">

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                                <div>

                                    <strong>
                                        <?php echo htmlspecialchars($opName); ?>
                                    </strong>

                                    <div class="text-muted small">

                                        <?php echo htmlspecialchars($opStart); ?>
                                        -
                                        <?php echo htmlspecialchars($opEnd); ?>

                                        · <?php echo htmlspecialchars($opLvl); ?>

                                        · <?php echo $opCourts; ?>

                                        <?php echo ($opCourts === 1) ? "Court" : "Courts"; ?>

                                    </div>

                                </div>

                                <div class="openplay-actions">

                                    <button
                                        class="btn btn-sm formbutton"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#<?php echo htmlspecialchars($collapseId); ?>"
                                        aria-expanded="<?php echo $isExpanded ? 'true' : 'false'; ?>">

                                        View Courts

                                    </button>

                                    <form
                                        method="POST"
                                        action="managecourts.php?date=<?php echo urlencode($selectedDate); ?>"
                                        enctype="multipart/form-data"
                                        class="upload-photo-form">

                                        <input
                                            type="hidden"
                                            name="upload_openplay_id"
                                            value="<?php echo $opId; ?>">

                                        <input
                                            type="hidden"
                                            name="sched_date"
                                            value="<?php echo htmlspecialchars($selectedDate); ?>">

                                        <input
                                            type="file"
                                            name="openplay_photo"
                                            id="<?php echo htmlspecialchars($uploadInputId); ?>"
                                            class="upload-file-input"
                                            accept="image/jpeg,image/png,image/webp"
                                            required
                                            onchange="this.form.submit();">

                                        <label
                                            for="<?php echo htmlspecialchars($uploadInputId); ?>"
                                            class="btn btn-sm uploadbutton">

                                            <span>Upload Photo</span>

                                        </label>

                                        <input
                                            type="hidden"
                                            name="upload_photo"
                                            value="1">

                                    </form>

                                </div>

                            </div>

                            <div
                                class="collapse mt-3 <?php echo $isExpanded; ?>"
                                id="<?php echo htmlspecialchars($collapseId); ?>">

                                <div class="d-flex flex-wrap gap-2">

                                    <?php for ($c = 1; $c <= $opCourts; $c++) {

                                        $isCurrentCourt = ($activeOpenplay &&
                                            $opId === $activeOpenplayId &&
                                            $activeCourtNo === $c
                                        );

                                        $courtLink = "managecourts.php?openplay_id=" .
                                            urlencode((string)$opId) .
                                            "&court_no=" . $c .
                                            "&date=" . urlencode($selectedDate);

                                    ?>

                                        <a
                                            href="<?php echo htmlspecialchars($courtLink); ?>"
                                            class="btn btn-sm <?php echo $isCurrentCourt ? 'formbutton' : 'btn-outline-secondary'; ?>">

                                            Court <?php echo $c; ?>

                                        </a>

                                    <?php } ?>

                                </div>

                            </div>

                        </div>

                    <?php } ?>

                </div>

            </div>

            <?php if ($activeOpenplay && $activeCourtNo > 0) { ?>

                <hr class="my-4">

                <div class="mb-3">

                    <p class="smallheading mb-1">
                        EDITING COURT SCHEDULE
                    </p>

                    <h4 class="fw-bold mb-1">

                        <?php echo htmlspecialchars($activeOpenplay['name']); ?>

                        — Court <?php echo $activeCourtNo; ?>

                    </h4>

                    <p class="text-muted mb-0">

                        <?php echo htmlspecialchars($activeStartFormatted); ?>

                        -

                        <?php echo htmlspecialchars($activeEndFormatted); ?>

                        · <?php echo htmlspecialchars($activeLvl); ?>

                        · <?php echo $activeCourtsCount; ?>

                        <?php echo ($activeCourtsCount === 1) ? "Court Total" : "Courts Total"; ?>

                    </p>

                </div>

                <div class="date-heading d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                    <div class="date-title d-flex align-items-center gap-2">

                        <h4 class="mb-0">
                            <?php echo htmlspecialchars($formattedFullDate); ?>
                        </h4>

                        <?php if ($isToday) { ?>
                            <span class="todaybadge badge text-bg-dark">
                                TODAY
                            </span>
                        <?php } ?>

                    </div>

                    <form
                        method="GET"
                        action="managecourts.php"
                        class="d-inline-flex align-items-center gap-2 m-0">

                        <input
                            type="hidden"
                            name="openplay_id"
                            value="<?php echo $activeOpenplayId; ?>">

                        <input
                            type="hidden"
                            name="court_no"
                            value="<?php echo $activeCourtNo; ?>">

                        <input
                            type="date"
                            name="date"
                            value="<?php echo htmlspecialchars($selectedDate); ?>"
                            class="form-control form-control-sm">

                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            Change Date
                        </button>

                    </form>

                </div>

                <form
                    method="POST"
                    action="managecourts.php?openplay_id=<?php echo $activeOpenplayId; ?>&court_no=<?php echo $activeCourtNo; ?>&date=<?php echo urlencode($selectedDate); ?>">

                    <input
                        type="hidden"
                        name="openplay_id"
                        value="<?php echo $activeOpenplayId; ?>">

                    <input
                        type="hidden"
                        name="court_no"
                        value="<?php echo $activeCourtNo; ?>">

                    <input
                        type="hidden"
                        name="sched_date"
                        value="<?php echo htmlspecialchars($selectedDate); ?>">

                    <div class="booking-table mb-4">

                        <div
                            class="time-grid"
                            style="grid-template-columns: repeat(<?php echo max(1, count($timeSlots)); ?>, minmax(120px, 1fr));">

                            <?php foreach ($timeSlots as $slotLabel) {

                                $currentStatus = isset($savedSlotStates[$slotLabel])
                                    ? $savedSlotStates[$slotLabel]
                                    : "Available";

                            ?>

                                <div class="time-cell text-center">

                                    <div class="time-heading mb-2">
                                        <?php echo htmlspecialchars($slotLabel); ?>
                                    </div>

                                    <select
                                        name="slots[<?php echo htmlspecialchars($slotLabel); ?>]"
                                        class="form-select form-select-sm slot-select">

                                        <option value="Available"
                                            <?php echo ($currentStatus === "Available") ? "selected" : ""; ?>>
                                            Available
                                        </option>

                                        <option value="Selected"
                                            <?php echo ($currentStatus === "Selected") ? "selected" : ""; ?>>
                                            Selected
                                        </option>

                                        <option value="Booked"
                                            <?php echo ($currentStatus === "Booked") ? "selected" : ""; ?>>
                                            Booked
                                        </option>

                                    </select>

                                </div>

                            <?php } ?>

                        </div>

                    </div>

                    <button
                        type="submit"
                        name="save_slots"
                        value="1"
                        class="formbutton">

                        SAVE COURT SCHEDULE

                    </button>

                </form>

            <?php } ?>

        </div>

    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

<?php
sqlsrv_free_stmt($result);
sqlsrv_close($connect);
?>
