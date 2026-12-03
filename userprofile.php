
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

$savedMsg = "";
$errorMsg = "";

$dbName = "";

if ($userId > 0) {
    $selSql = "SELECT name FROM REGIS_FINALS WHERE user_id = ?";
    $selRes = sqlsrv_query($connect, $selSql, [$userId]);

    if ($selRes === false) {
        die(print_r(sqlsrv_errors(), true));
    }

    $userRow = sqlsrv_fetch_array($selRes, SQLSRV_FETCH_ASSOC);

    if ($userRow && isset($userRow['name'])) {
        $dbName = trim((string)$userRow['name']);
    }

    sqlsrv_free_stmt($selRes);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = isset($_POST["name"])
        ? trim((string)$_POST["name"])
        : "";

    $skill = isset($_POST["skill"])
        ? trim((string)$_POST["skill"])
        : "";

    if ($name === "" || $skill === "") {

        $errorMsg = "Please complete all required fields.";

    } else {

        if ($userId > 0) {

            $updSql = "UPDATE REGIS_FINALS SET name = ? WHERE user_id = ?";
            $updRes = sqlsrv_query($connect, $updSql, [$name, $userId]);

            if ($updRes === false) {
                die(print_r(sqlsrv_errors(), true));
            }

            sqlsrv_free_stmt($updRes);
        }

        $_SESSION["user_name"] = $name;
        $_SESSION["user_skill"] = $skill;

        $dbName = $name;

        if (
            isset($_FILES["avatar"]) &&
            $_FILES["avatar"]["error"] === UPLOAD_ERR_OK
        ) {

            $ext = strtolower(
                pathinfo($_FILES["avatar"]["name"], PATHINFO_EXTENSION)
            );

            $allowedExt = ["jpg", "jpeg", "png", "gif", "webp"];

            if (in_array($ext, $allowedExt, true)) {

                if (!is_dir("uploads")) {
                    mkdir("uploads", 0777, true);
                }

                $fileName = "uploads/avatar_"
                    . ($userId > 0 ? $userId . "_" : "")
                    . time()
                    . "."
                    . $ext;

                if (move_uploaded_file(
                    $_FILES["avatar"]["tmp_name"],
                    $fileName
                )) {
                    $_SESSION["user_avatar"] = $fileName;
                }
            }
        }

        $savedMsg = "Profile updated!";
    }
}

$currentName = $dbName !== ""
    ? $dbName
    : (isset($_SESSION["user_name"])
        ? trim((string)$_SESSION["user_name"])
        : "");

if ($currentName !== "") {
    $_SESSION["user_name"] = $currentName;
}

$currentSkill = isset($_SESSION["user_skill"])
    ? (string)$_SESSION["user_skill"]
    : "";

$currentAvatar = (
    isset($_SESSION["user_avatar"]) &&
    trim((string)$_SESSION["user_avatar"]) !== ""
)
    ? trim((string)$_SESSION["user_avatar"])
    : "userdefault.png";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Pickleball Club</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="userprofile.css">
</head>

<body>

    <nav class="navbar">

        <div class="container d-flex align-items-center justify-content-between">

            <a href="openplays.php" class="backhome">
                &larr; Back to Open Plays
            </a>

            <a class="navbar-brand" href="home.php">

                <img src="logo2.png" alt="Pickleball Club Logo">

                <span class="bname">PICKLEBALL CLUB</span>

            </a>

        </div>

    </nav>

    <div class="container profile-container">

        <div class="page-heading">

            <p class="subtitle">YOUR ACCOUNT</p>

            <h2>My Profile</h2>

            <p>
                Manage your personal information and make your profile yours.
            </p>

        </div>

        <?php if ($savedMsg !== "") { ?>

            <div class="alert alert-success mb-4">
                <?php echo htmlspecialchars($savedMsg); ?>
            </div>

        <?php } ?>

        <?php if ($errorMsg !== "") { ?>

            <div class="alert alert-danger mb-4">
                <?php echo htmlspecialchars($errorMsg); ?>
            </div>

        <?php } ?>

        <div class="row g-4">

            <div class="col-lg-7">

                <div class="profile-card">

                    <h4>Basic Information</h4>

                    <p class="section-description">
                        Update the information displayed on your profile.
                    </p>

                    <form
                        action="userprofile.php"
                        method="POST"
                        enctype="multipart/form-data"
                        id="profileForm"
                    >

                        <div class="photo-section">

                            <div class="avatar-container">

                                <img
                                    src="<?php echo htmlspecialchars($currentAvatar); ?>"
                                    id="avatarPreview"
                                    alt="Profile Photo"
                                >

                            </div>

                            <div>

                                <label class="form-label">
                                    Profile Photo
                                </label>

                                <p class="photo-description">
                                    Choose a photo for your profile.
                                </p>

                                <input
                                    type="file"
                                    class="form-control"
                                    id="avatar"
                                    name="avatar"
                                    accept="image/*"
                                >

                            </div>

                        </div>

                        <hr>

                        <div class="mb-4">

                            <label for="name" class="form-label">
                                Name to Display
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="name"
                                name="name"
                                value="<?php echo htmlspecialchars($currentName); ?>"
                                placeholder="Enter your full name or nickname"
                                required
                            >

                        </div>

                        <div class="mb-4">

                            <label for="skill" class="form-label">
                                Skill Level
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="skill"
                                name="skill"
                                value="<?php echo htmlspecialchars($currentSkill); ?>"
                                placeholder="Enter your skill level"
                                required
                            >

                        </div>

                        <div class="button-group">

                            <button
                                type="reset"
                                class="btn-cancel"
                                id="cancelButton"
                                <?php echo $savedMsg !== "" ? "hidden" : ""; ?>
                            >
                                Cancel
                            </button>

                            <button type="submit" class="btn-save">
                                Save Changes
                            </button>

                        </div>

                    </form>

                </div>

            </div>

            <div class="col-lg-5">

                <div class="preview-card">

                    <p class="preview-label">
                        PROFILE PREVIEW
                    </p>

                    <div class="preview-avatar">

                        <img
                            src="<?php echo htmlspecialchars($currentAvatar); ?>"
                            id="previewAvatar"
                            alt="Profile Preview"
                        >

                    </div>

                    <h4 id="previewName">
                        <?php echo htmlspecialchars(
                            $currentName !== "" ? $currentName : "Your Name"
                        ); ?>
                    </h4>

                    <p id="previewSkill">
                        <?php echo htmlspecialchars(
                            $currentSkill !== "" ? $currentSkill : "Your Skill Level"
                        ); ?>
                    </p>

                    <div class="preview-divider"></div>

                    <div class="pickleball-card">

                        <div class="pickleball-decoration"></div>

                        <p class="pickleball-small">
                            YOUR COURT, YOUR JOURNEY
                        </p>

                        <h5>
                            Every game is a new opportunity.
                        </h5>

                        <p>
                            Keep learning, keep playing, and enjoy
                            every moment on the court.
                        </p>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <script>

        const profileForm = document.getElementById("profileForm");

        const nameInput = document.getElementById("name");
        const skillInput = document.getElementById("skill");

        const avatarInput = document.getElementById("avatar");

        const previewName = document.getElementById("previewName");
        const previewSkill = document.getElementById("previewSkill");

        const avatarPreview = document.getElementById("avatarPreview");
        const previewAvatar = document.getElementById("previewAvatar");

        const cancelButton = document.getElementById("cancelButton");

        function showCancelButton() {
            cancelButton.hidden = false;
        }

        nameInput.addEventListener("input", function () {

            previewName.textContent = this.value.trim() || "Your Name";

            showCancelButton();

        });

        skillInput.addEventListener("input", function () {

            previewSkill.textContent = this.value.trim() || "Your Skill Level";

            showCancelButton();

        });

        avatarInput.addEventListener("change", function () {

            const file = this.files[0];

            if (file) {

                if (!file.type.startsWith("image/")) {
                    alert("Please select a valid image file.");
                    this.value = "";
                    return;
                }

                const reader = new FileReader();

                reader.onload = function (e) {

                    avatarPreview.src = e.target.result;
                    previewAvatar.src = e.target.result;

                };

                reader.readAsDataURL(file);

                showCancelButton();

            }

        });

        profileForm.addEventListener("reset", function () {

            setTimeout(function () {

                previewName.textContent =
                    nameInput.value.trim() || "Your Name";

                previewSkill.textContent =
                    skillInput.value.trim() || "Your Skill Level";

                previewAvatar.src = avatarPreview.src;

                cancelButton.hidden = true;

            }, 0);

        });

        <?php if ($savedMsg !== "") { ?>
            cancelButton.hidden = true;
        <?php } ?>

    </script>

</body>
</html>

<?php
sqlsrv_close($connect);
?>
