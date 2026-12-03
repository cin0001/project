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

$sql = "SELECT openplay_id, name, start_time, end_time, lvl, No_of_courts
        FROM OPENPLAY3_FINALS
        ORDER BY openplay_id ASC";
$result = sqlsrv_query($connect, $sql);
if ($result == false) {
    die(print_r(sqlsrv_errors(), true));
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Open Plays | PickleClub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="manageopenplays.css">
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

    <main class="container py-5" id="openp">

        <div class="page-heading">
            <p class="smallheading">ADMIN MANAGEMENT</p>
            <h2>Manage Open Plays</h2>
            <p>Manage your open play schedules and details.</p>
        </div>

        <div class="row g-4 align-items-start">

            <div class="col-12 col-lg-8">
                <div class="row g-4">

                    <?php
                    $counter = 1;
                    while ($row = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)) {
                        $id = $row['openplay_id'];
                        $name = $row['name'];
                        $start = $row['start_time'];
                        $end = $row['end_time'];
                        $lvl = $row['lvl'];
                        $courts = $row['No_of_courts'];
                        $photo = "pic4.jpeg";

                        $startInput = "";
                        $endInput = "";

                        if ($start instanceof DateTime) {
                            $startInput = $start->format('H:i');
                            $start = $start->format('g:i A');
                        } else {
                            $startInput = substr((string)$start, 0, 5);
                        }

                        if ($end instanceof DateTime) {
                            $endInput = $end->format('H:i');
                            $end = $end->format('g:i A');
                        } else {
                            $endInput = substr((string)$end, 0, 5);
                        }

                        if ($courts == 1) {
                            $courtLabel = "Court";
                        } else {
                            $courtLabel = "Courts";
                        }

                        $photoId = "dbphoto" . $counter;
                        $deleteModalId = "deleteModal" . $id;
                        $editModalId = "editModal" . $id;
                        $editFormId = "editForm" . $id;
                    ?>
                    <div class="col-12 col-md-6">

                        <div class="card sagame">

                            <div class="gamephoto">

                                <img src="<?php echo htmlspecialchars($photo); ?>" class="daimg1 card-img-top"
                                    alt="<?php echo htmlspecialchars($name); ?>" id="<?php echo htmlspecialchars($photoId); ?>">

                                <button type="button"
                                    class="deletebutton"
                                    title="Delete Open Play"
                                    aria-label="Delete <?php echo htmlspecialchars($name); ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#<?php echo htmlspecialchars($deleteModalId); ?>">
                                    ×
                                </button>

                            </div>

                            <div class="card-body gameinfo">

                                <h5 class="card-title"><?php echo htmlspecialchars($name); ?></h5>

                                <p class="card-text"><?php echo htmlspecialchars($start); ?> - <?php echo htmlspecialchars($end); ?></p>

                                <p class="details"><?php echo htmlspecialchars($lvl); ?> · <?php echo htmlspecialchars($courts); ?> <?php echo $courtLabel; ?></p>

                                <button type="button"
                                    class="btn joinka w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#<?php echo htmlspecialchars($editModalId); ?>">
                                    EDIT
                                </button>

                            </div>
q
                        </div>

                    </div>

                    <div class="modal fade" id="<?php echo htmlspecialchars($editModalId); ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content delete-modal-content">

                                <div class="modal-header delete-modal-header">
                                    <h5 class="modal-title">Update Open Play</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <form id="<?php echo htmlspecialchars($editFormId); ?>" action="updateopenplay.php" method="POST">
                                    <div class="modal-body delete-modal-body">
                                        <input type="hidden" name="openplay_id" value="<?php echo htmlspecialchars($id); ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Open Play Name</label>
                                            <input type="text" class="form-control" name="name"
                                                value="<?php echo htmlspecialchars($name); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Start Time</label>
                                            <input type="time" class="form-control time" name="start_time"
                                                value="<?php echo htmlspecialchars($startInput); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">End Time</label>
                                            <input type="time" class="form-control time" name="end_time"
                                                value="<?php echo htmlspecialchars($endInput); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Level</label>
                                            <input type="text" class="form-control" name="lvl"
                                                value="<?php echo htmlspecialchars($lvl); ?>" required>
                                        </div>

                                        <div class="mb-0">
                                            <label class="form-label">Number of Courts</label>
                                            <input type="number" class="form-control" name="No_of_courts"
                                                value="<?php echo htmlspecialchars($courts); ?>" min="1" required>
                                        </div>
                                    </div>

                                    <div class="modal-footer delete-modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn joinka">SAVE CHANGES</button>
                                    </div>
                                </form>

                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="<?php echo htmlspecialchars($deleteModalId); ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content delete-modal-content">

                                <div class="modal-header delete-modal-header">
                                    <h5 class="modal-title">Delete Open Play</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <form action="deleteopenplay.php" method="POST">
                                    <div class="modal-body delete-modal-body">
                                        <p class="mb-0">
                                            Are you sure you want to delete <strong><?php echo htmlspecialchars($name); ?></strong>?
                                        </p>
                                        <input type="hidden" name="openplay_id" value="<?php echo htmlspecialchars($id); ?>">
                                    </div>

                                    <div class="modal-footer delete-modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn joinka">Delete</button>
                                    </div>
                                </form>

                            </div>
                        </div>
                    </div>
                    <?php
                        $counter++;
                    }
                    ?>

                </div>
            </div>

            <div class="col-12 col-lg-4">

                <div class="card sagame create-card">

                    <div class="gamephoto">

                        <img src="pic4.jpeg" class="daimg1 card-img-top"
                            alt="New Open Play Photo" id="newgamephoto">

                    </div>

                    <div class="card-body gameinfo">

                        <h5 class="card-title mb-3">Create New Open Play</h5>

                        <form id="createOpenPlayForm" action="submitopenplay.php" method="POST">

                            <div class="mb-3">
                                <label class="form-label">Open Play Name</label>
                                <input type="text" class="form-control"
                                    name="name"
                                    placeholder="Enter open play name"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="time" class="form-control time"
                                    name="start_time"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">End Time</label>
                                <input type="time" class="form-control time"
                                    name="end_time"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Level</label>
                                <input type="text" class="form-control"
                                    name="lvl"
                                    placeholder="Example: All Levels"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Number of Courts</label>
                                <input type="number" class="form-control"
                                    name="No_of_courts"
                                    placeholder="Example: 3"
                                    min="1"
                                    required>
                            </div>

                            <button type="submit" class="btn joinka w-100">
                                CREATE OPEN PLAY
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>