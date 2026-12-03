<?php
$serverName = "LAPTOP-3S9OQJTN\SQLEXPRESS";
$connectionOptions = [
    "Database" => "DLSU",
    "Uid" => "",
    "PWD" => ""
];

$connect = sqlsrv_connect($serverName, $connectionOptions);

if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

if (isset($_GET['date']) && $_GET['date'] !== "") {
    $selectedDate = $_GET['date'];
} else {
    $selectedDate = date("Y-m-d");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["sched_date"]) && $_POST["sched_date"] !== "") {
    $selectedDate = $_POST["sched_date"];
}

$dateObj = DateTime::createFromFormat("Y-m-d", $selectedDate);

if (!$dateObj) {
    $dateObj = new DateTime();
    $selectedDate = $dateObj->format("Y-m-d");
}

$formattedFullDate = $dateObj->format("l, F j");
$isToday = ($selectedDate === date("Y-m-d"));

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

$rawOpenplayId = "";
if (isset($_POST['openplay_id']) && $_POST['openplay_id'] !== "") {
    $rawOpenplayId = $_POST['openplay_id'];
} elseif (isset($_GET['openplay_id']) && $_GET['openplay_id'] !== "") {
    $rawOpenplayId = $_GET['openplay_id'];
}

if ($rawOpenplayId !== "") {
    $selectedOpenplayId = (int)$rawOpenplayId;
} elseif (!empty($openPlays)) {
    $selectedOpenplayId = (int)$openPlays[0]['openplay_id'];
} else {
    $selectedOpenplayId = 0;
}

$activeOpenplay = null;

foreach ($openPlays as $op) {
    if ((int)$op['openplay_id'] === $selectedOpenplayId) {
        $activeOpenplay = $op;
        break;
    }
}

if (!$activeOpenplay && !empty($openPlays)) {
    $activeOpenplay = $openPlays[0];
    $selectedOpenplayId = (int)$activeOpenplay['openplay_id'];
}

function toTimeObj($val, $anchorDate) {
    if ($val instanceof DateTime) {
        $timeStr = $val->format("H:i:s");
    } elseif ($val !== null && (string)$val !== "") {
        $raw = trim((string)$val);
        $ts = strtotime($raw);
        if ($ts === false) {
            return null;
        }
        $timeStr = date("H:i:s", $ts);
    } else {
        return null;
    }

    $dt = DateTime::createFromFormat("Y-m-d H:i:s", $anchorDate . " " . $timeStr);
    if ($dt) {
        return $dt;
    }
    return null;
}

$timeSlots = [];
$courtCount = 1;
$activeTitle = "Open Play";
$activeLevel = "All Levels";

if ($activeOpenplay) {
    $activeTitle = $activeOpenplay['name'];
    $activeLevel = $activeOpenplay['lvl'];
    $courtCount = (int)$activeOpenplay['No_of_courts'];
    if ($courtCount < 1) {
        $courtCount = 1;
    }

    $start = toTimeObj($activeOpenplay['start_time'], $selectedDate);
    $end   = toTimeObj($activeOpenplay['end_time'], $selectedDate);

    if ($start && $end) {
        if ($end < $start) {
            $end->modify("+1 day");
        }

        $current = clone $start;
        $safety = 0;

        while ($current <= $end && $safety < 24) {
            $timeSlots[] = $current->format("g:i A");
            $current->modify("+1 hour");
            $safety++;
        }
    }
}

if (empty($timeSlots)) {
    $timeSlots = ["10:00 AM", "11:00 AM"];
}

$pendingSlots = [];
$pendingLabels = [];
$bookedSummary = [];
$bookingError = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["review_booking"])) {
    if (isset($_POST["selected_slots"]) && is_array($_POST["selected_slots"])) {
        $chosenRaw = $_POST["selected_slots"];
    } else {
        $chosenRaw = [];
    }

    if (empty($chosenRaw)) {
        $bookingError = "Please select at least one available time slot before clicking Continue.";
    } else {
        $safeSqlId = $selectedOpenplayId;
        $safeSqlDate = str_replace("'", "''", (string)$selectedDate);

        foreach ($chosenRaw as $packedSlot) {
            $parts = explode("||", (string)$packedSlot, 2);
            if (count($parts) !== 2) {
                continue;
            }
            $cNo = (int)$parts[0];
            $tLabel = trim($parts[1]);
            if ($cNo < 1 || $cNo > $courtCount || !in_array($tLabel, $timeSlots, true)) {
                continue;
            }

            $safeSlot = str_replace("'", "''", $tLabel);
            $chkSql = "SELECT status
                       FROM COURTSCHED_FINALS
                       WHERE openplay_id = '$safeSqlId'
                         AND court_no = '$cNo'
                         AND sched_date = '$safeSqlDate'
                         AND time_slot = '$safeSlot'";
            $chkRes = sqlsrv_query($connect, $chkSql);
            if ($chkRes === false) {
                die(print_r(sqlsrv_errors(), true));
            }

            $isAlreadyBooked = false;
            if ($chkRow = sqlsrv_fetch_array($chkRes, SQLSRV_FETCH_ASSOC)) {
                $stVal = isset($chkRow['status']) ? strtolower(trim((string)$chkRow['status'])) : "";
                if ($stVal === "booked" || $stVal === "unavailable" || $stVal === "selected") {
                    $isAlreadyBooked = true;
                }
            }

            if ($isAlreadyBooked) {
                continue;
            }

            $cleanPacked = $cNo . "||" . $tLabel;
            $pendingSlots[] = $cleanPacked;
            $pendingLabels[] = "Court " . $cNo . " (" . $tLabel . ")";
        }

        if (empty($pendingSlots)) {
            $bookingError = "The selected slot(s) are already booked or unavailable. Please choose an available slot.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["finalize_booking"])) {
    if (isset($_POST["selected_slots"]) && is_array($_POST["selected_slots"])) {
        $chosenRaw = $_POST["selected_slots"];
    } else {
        $chosenRaw = [];
    }

    if (empty($chosenRaw)) {
        $bookingError = "No slots were selected to confirm.";
    } else {
        $safeSqlId = $selectedOpenplayId;
        $safeSqlDate = str_replace("'", "''", (string)$selectedDate);

        foreach ($chosenRaw as $packedSlot) {
            $parts = explode("||", (string)$packedSlot, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $cNo = (int)$parts[0];
            $tLabel = trim($parts[1]);

            if ($cNo < 1 || $cNo > $courtCount || !in_array($tLabel, $timeSlots, true)) {
                continue;
            }

            $safeSlot = str_replace("'", "''", $tLabel);

            $checkSql = "SELECT status
                         FROM COURTSCHED_FINALS
                         WHERE openplay_id = '$safeSqlId'
                           AND court_no = '$cNo'
                           AND sched_date = '$safeSqlDate'
                           AND time_slot = '$safeSlot'";
            $checkRes = sqlsrv_query($connect, $checkSql);
            if ($checkRes === false) {
                die(print_r(sqlsrv_errors(), true));
            }

            $exists = false;
            $alreadyBooked = false;

            if ($cRow = sqlsrv_fetch_array($checkRes, SQLSRV_FETCH_ASSOC)) {
                $exists = true;
                $rowStatus = isset($cRow['status']) ? $cRow['status'] : "";
                $existingStatus = strtolower(trim((string)$rowStatus));
                if ($existingStatus === "booked" || $existingStatus === "unavailable" || $existingStatus === "selected") {
                    $alreadyBooked = true;
                }
            }

            if ($alreadyBooked) {
                continue;
            }

            if ($exists) {
                $updSql = "UPDATE COURTSCHED_FINALS
                           SET status = 'Booked'
                           WHERE openplay_id = '$safeSqlId'
                             AND court_no = '$cNo'
                             AND sched_date = '$safeSqlDate'
                             AND time_slot = '$safeSlot'";
                $updRes = sqlsrv_query($connect, $updSql);
                if ($updRes === false) {
                    die(print_r(sqlsrv_errors(), true));
                }
            } else {
                $insSql = "INSERT INTO COURTSCHED_FINALS (openplay_id, court_no, sched_date, time_slot, status)
                           VALUES ('$safeSqlId', '$cNo', '$safeSqlDate', '$safeSlot', 'Booked')";
                $insRes = sqlsrv_query($connect, $insSql);
                if ($insRes === false) {
                    die(print_r(sqlsrv_errors(), true));
                }
            }

            $bookedSummary[] = "Court " . $cNo . " (" . $tLabel . ")";
        }

        if (empty($bookedSummary)) {
            $bookingError = "One or more selected slots were already booked.";
        }
    }
}

$photoPath = "pic4.jpeg";
$photoSql = "SELECT TOP 1 filepath
             FROM COURTRENTAL_UPLOAD
             ORDER BY upload_id DESC";
$photoRes = sqlsrv_query($connect, $photoSql);
if ($photoRes && ($pRow = sqlsrv_fetch_array($photoRes, SQLSRV_FETCH_ASSOC))) {
    if (!empty($pRow['filepath']) && trim((string)$pRow['filepath']) !== "") {
        $photoPath = trim((string)$pRow['filepath']);
    }
}

$statusMap = [];

if ($selectedOpenplayId > 0) {
    $safeSqlId = $selectedOpenplayId;
    $safeSqlDate = str_replace("'", "''", (string)$selectedDate);

    $schedSql = "SELECT court_no, time_slot, status
                 FROM COURTSCHED_FINALS
                 WHERE openplay_id = '$safeSqlId'
                   AND sched_date = '$safeSqlDate'";

    $schedRes = sqlsrv_query($connect, $schedSql);
    if ($schedRes === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    while ($sRow = sqlsrv_fetch_array($schedRes, SQLSRV_FETCH_ASSOC)) {
        $cNum = (int)$sRow['court_no'];
        $tSlot = trim((string)$sRow['time_slot']);
        $rawStatusVal = isset($sRow['status']) ? $sRow['status'] : "Available";
        $rawStatus = strtolower(trim((string)$rawStatusVal));

        if ($rawStatus === "booked" || $rawStatus === "unavailable" || $rawStatus === "selected") {
            $statusMap[$cNum][$tSlot] = "Booked";
        } elseif ($rawStatus === "open") {
            $statusMap[$cNum][$tSlot] = "Open";
        } else {
            $statusMap[$cNum][$tSlot] = "Available";
        }
    }
}

$returnUrl = "courtrental.php?openplay_id=" . urlencode((string)$selectedOpenplayId) . "&date=" . urlencode($selectedDate);
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Court Rental | PickleClub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="courtrental.css">
</head>

<body>

    <nav class="navbar">
        <div class="container">

            <a class="navbar-brand" href="home.php">
                <span>PICKLEBALL CLUB</span>
            </a>

        </div>
    </nav>

    <main class="container-fluid rental-container">

        <?php if ($bookingError !== "") { ?>
            <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
                <?php echo htmlspecialchars($bookingError); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php } ?>

        <div class="row g-4">

            <div class="col-lg-5">

                <div class="court-card">

                    <div class="court-image">

                        <img
                            src="<?php echo htmlspecialchars($photoPath); ?>"
                            alt="<?php echo htmlspecialchars($activeTitle); ?>"
                        >

                        <span class="court-badge">
                            FEATURED VENUE
                        </span>

                    </div>

                    <div class="court-info">

                        <p class="venue-label">
                            OPEN PLAY & COURT RENTAL
                        </p>

                        <h3>
                            <?php echo htmlspecialchars($activeTitle); ?>
                        </h3>

                        <p class="court-location">
                            <?php echo htmlspecialchars($activeLevel); ?>
                            ·
                            <?php echo $courtCount; ?>
                            <?php echo ($courtCount === 1) ? "Court" : "Courts"; ?>
                        </p>

                    </div>

                </div>

            </div>

            <div class="col-lg-7">

                <div class="booking-card">

                    <div class="booking-tabs">

                        <a class="active">Book</a>

                        <a href="openplays.php?date=<?php echo urlencode($selectedDate); ?>">Open Plays</a>

                    </div>

                    <div class="booking-notice">

                        <h6>Find Your Perfect Court</h6>

                        <p>
                            Choose your preferred court and time slot for
                            <strong><?php echo htmlspecialchars($activeTitle); ?></strong>.
                        </p>

                    </div>

                    <div class="date-heading">

                        <div class="date-title">

                            <h4>
                                <?php echo htmlspecialchars($formattedFullDate); ?>
                            </h4>

                            <?php if ($isToday) { ?>

                                <span class="todaybadge">
                                    TODAY
                                </span>

                            <?php } ?>

                        </div>

                        <form
                            method="GET"
                            action="courtrental.php"
                            class="d-inline-flex align-items-center gap-2 m-0"
                        >

                            <input
                                type="hidden"
                                name="openplay_id"
                                value="<?php echo $selectedOpenplayId; ?>"
                            >

                            <input
                                type="date"
                                name="date"
                                value="<?php echo htmlspecialchars($selectedDate); ?>"
                                class="form-control form-control-sm date-input-clean"
                            >

                            <button
                                type="submit"
                                class="datecheckbtn"
                                title="Apply Date"
                                aria-label="Apply Date"
                            >
                                ✓
                            </button>

                        </form>

                    </div>

                    <form
                        method="POST"
                        action="<?php echo htmlspecialchars($returnUrl); ?>"
                    >

                        <input
                            type="hidden"
                            name="openplay_id"
                            value="<?php echo $selectedOpenplayId; ?>"
                        >

                        <input
                            type="hidden"
                            name="sched_date"
                            value="<?php echo htmlspecialchars($selectedDate); ?>"
                        >

                        <div class="table-responsive my-4">

                            <table class="table table-bordered align-middle rental-matrix-table mb-0">

                                <thead>

                                    <tr>

                                        <th class="rental-court-col">
                                            COURT
                                        </th>

                                        <?php foreach ($timeSlots as $slotTime) { ?>

                                            <th class="text-center rental-time-col">
                                                <?php echo htmlspecialchars($slotTime); ?>
                                            </th>

                                        <?php } ?>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php for ($c = 1; $c <= $courtCount; $c++) { ?>

                                        <tr>

                                            <td class="rental-court-label">

                                                <div class="fw-bold">
                                                    Court <?php echo $c; ?>
                                                </div>

                                            </td>

                                            <?php foreach ($timeSlots as $slotTime) {

                                                if (isset($statusMap[$c][$slotTime])) {
                                                    $slotStatus = $statusMap[$c][$slotTime];
                                                } else {
                                                    $slotStatus = "Available";
                                                }
                                                $statusLower = strtolower($slotStatus);
                                                $isBooked = ($slotStatus === "Booked");
                                                $inputId = "slot_" . $c . "_" . preg_replace("/[^a-zA-Z0-9]/", "", $slotTime);
                                                $packedValue = $c . "||" . $slotTime;

                                            ?>

                                                <td class="rental-slot-cell">

                                                    <?php if ($isBooked) { ?>
                                                        <button
                                                            type="button"
                                                            class="slot booked w-100"
                                                            disabled
                                                            aria-disabled="true"
                                                        >
                                                            Booked
                                                        </button>
                                                    <?php } else { ?>
                                                        <input
                                                            type="checkbox"
                                                            class="slot-checkbox d-none"
                                                            id="<?php echo htmlspecialchars($inputId); ?>"
                                                            name="selected_slots[]"
                                                            value="<?php echo htmlspecialchars($packedValue); ?>"
                                                        >
                                                        <label
                                                            for="<?php echo htmlspecialchars($inputId); ?>"
                                                            class="slot <?php echo htmlspecialchars($statusLower); ?> w-100 d-block m-0"
                                                        >
                                                            <?php echo htmlspecialchars($slotStatus); ?>
                                                        </label>
                                                    <?php } ?>

                                                </td>

                                            <?php } ?>

                                        </tr>

                                    <?php } ?>

                                </tbody>

                            </table>

                        </div>

                        <div class="booking-legend">

                            <span>
                                <i class="legend-dot available-dot"></i>
                                Available / Open
                            </span>

                            <span>
                                <i class="legend-dot selected-dot"></i>
                                Selected / Booked
                            </span>

                        </div>

                        <div class="booking-footer">

                            <p>
                                Select an available time to continue.
                            </p>

                            <button type="submit" name="review_booking" value="1" class="btn continuebutton">
                                CONTINUE
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </main>

    <?php if (!empty($pendingSlots)) { ?>
        <div class="modal fade show d-block" id="bookingReviewModal" tabindex="-1" aria-modal="true" style="background-color: rgba(20, 47, 85, 0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content confirm-modal-card">
                    <div class="modal-header border-0 pb-1">
                        <div>
                            <p class="venue-label mb-1">CONFIRM BOOKING</p>
                            <h5 class="modal-title fw-bold">
                                <?php echo htmlspecialchars($activeTitle); ?>
                            </h5>
                        </div>
                        <a href="<?php echo htmlspecialchars($returnUrl); ?>"
                           class="btn-close"
                           aria-label="Close"></a>
                    </div>

                    <form method="POST" action="<?php echo htmlspecialchars($returnUrl); ?>">
                        <input type="hidden" name="openplay_id" value="<?php echo $selectedOpenplayId; ?>">
                        <input type="hidden" name="sched_date" value="<?php echo htmlspecialchars($selectedDate); ?>">
                        <?php foreach ($pendingSlots as $pSlot) { ?>
                            <input type="hidden" name="selected_slots[]" value="<?php echo htmlspecialchars($pSlot); ?>">
                        <?php } ?>

                        <div class="modal-body pt-2">
                            <p class="mb-2">
                                Confirm booking the following slot(s) on
                                <strong><?php echo htmlspecialchars($formattedFullDate); ?></strong>?
                            </p>
                            <ul class="list-group list-group-flush mb-3">
                                <?php foreach ($pendingLabels as $pLabel) { ?>
                                    <li class="list-group-item px-0 fw-semibold">
                                        ✓ <?php echo htmlspecialchars($pLabel); ?>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>

                        <div class="modal-footer border-0 pt-0 d-flex justify-content-end gap-2">
                            <a href="<?php echo htmlspecialchars($returnUrl); ?>" class="btn cancelconfirmbtn">
                                CANCEL
                            </a>
                            <button type="submit" name="finalize_booking" value="1" class="btn continuebutton">
                                YES
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php } ?>

    <?php if (!empty($bookedSummary)) { ?>
        <div class="modal fade show d-block" id="bookingConfirmModal" tabindex="-1" aria-modal="true" style="background-color: rgba(20, 47, 85, 0.45);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content confirm-modal-card">
                    <div class="modal-header border-0 pb-1">
                        <div>
                            <p class="venue-label mb-1">BOOKING CONFIRMED</p>
                            <h5 class="modal-title fw-bold">
                                <?php echo htmlspecialchars($activeTitle); ?>
                            </h5>
                        </div>
                        <a href="<?php echo htmlspecialchars($returnUrl); ?>"
                           class="btn-close"
                           aria-label="Close"></a>
                    </div>
                    <div class="modal-body pt-2">
                        <p class="mb-2">
                            You booked the following slot(s) on
                            <strong><?php echo htmlspecialchars($formattedFullDate); ?></strong>:
                        </p>
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($bookedSummary as $item) { ?>
                                <li class="list-group-item px-0 fw-semibold">
                                    ✓ <?php echo htmlspecialchars($item); ?>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <a href="<?php echo htmlspecialchars($returnUrl); ?>"
                           class="btn continuebutton">
                            CLOSE
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
<?php
sqlsrv_close($connect);
?>