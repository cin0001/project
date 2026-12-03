<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_name']) && trim((string)$_SESSION['user_name']) !== "";
$userName   = $isLoggedIn ? trim((string)$_SESSION['user_name']) : "";

$userAvatar = (isset($_SESSION['user_avatar']) && trim((string)$_SESSION['user_avatar']) !== "")
    ? trim((string)$_SESSION['user_avatar'])
    : "userdefault.png";
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pickleball Club</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="home.css">

    <style>
        html {
            scroll-behavior: smooth;
        }

        /* HERO SEARCH BAR */
        .hero-search {
            width: 100%;
            max-width: 580px;
            margin: 35px auto 0;
        }

        .search-input-wrapper {
            display: flex;
            align-items: center;
            background-color: #FFFFFF;
            padding: 7px;
            border-radius: 50px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .search-input-wrapper input {
            flex: 1;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            padding: 12px 20px;
            font-size: 15px;
            color: #142F55;
        }

        .search-input-wrapper input::placeholder {
            color: #8993A0;
        }

        .search-input-wrapper button {
            background-color: #C87945;
            color: #FFFFFF;
            border: none;
            border-radius: 50px;
            padding: 12px 28px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s ease;
        }

        .search-input-wrapper button:hover {
            background-color: #A95D32;
        }

        /* MOBILE SEARCH BAR */
        @media (max-width: 576px) {
            .hero-search {
                max-width: 100%;
                margin-top: 25px;
            }

            .search-input-wrapper input {
                font-size: 13px;
                padding: 10px 12px;
            }

            .search-input-wrapper button {
                padding: 10px 18px;
                font-size: 13px;
            }
        }
    </style>

</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <div class="container">

            <a class="navbar-brand" href="home.php">
                <img src="logo2.png" alt="Pickleball Club Logo" width="50">
                <label class="bname">PICKLEBALL CLUB</label>
            </a>

            <ul class="navbar-nav mx-auto flex-row gap-4">

                <li class="nav-item">
                    <a class="nav-link fw-bold" href="home.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#courts">Explore Courts</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#open-plays">Open Plays</a>
                </li>

            </ul>

            <!-- LOGGED-IN USER -->
            <?php if ($isLoggedIn) { ?>

                <div class="logged-user">

                    <a href="userprofile.php" class="user-account">

                        <img src="<?php echo htmlspecialchars($userAvatar); ?>"
                             alt="Profile Photo"
                             class="user-avatar">

                        <div class="user-details">

                            <span class="user-name">
                                <?php echo htmlspecialchars($userName); ?>
                            </span>

                            <span class="user-status">
                                Logged in
                            </span>

                        </div>

                    </a>

                    <a href="logout.php" class="logout-btn">
                        Logout
                    </a>

                </div>

            <?php } else { ?>

                <a class="btn btnforlogin" href="login.php">
                    Login
                </a>

            <?php } ?>

        </div>

    </nav>


    <!-- HERO SECTION -->
    <header id="hero">

        <div class="container text-center">

            <p class="herotag">WELCOME TO PICKLEBALL CLUB</p>

            <h1>
                Pick the right court for you.<br>
                Let <span>PICKle ball</span>
            </h1>

            <p class="lead">
                Find courts near you and be part of the growing pickleball community.
            </p>

            <?php if ($isLoggedIn) { ?>

                <!-- SEARCH BAR FOR LOGGED-IN USERS -->
                <form action="search.php" method="GET" class="hero-search">

                    <div class="search-input-wrapper">

                        <input
                            type="search"
                            name="q"
                            placeholder="Search for a venue..."
                            aria-label="Search for a venue"
                            required
                        >

                        <button type="submit">
                            Search
                        </button>

                    </div>

                </form>

            <?php } else { ?>

                <!-- REGISTRATION BUTTONS FOR GUESTS -->
                <div class="datwobtns">

                    <a class="btn register" href="Registration.html">
                        Register Player
                    </a>

                    <a class="btn venue" href="venueregist.html">
                        Venue Registration
                    </a>

                </div>

            <?php } ?>

        </div>

    </header>


    <!-- MOVING IMAGE GALLERY -->
    <div class="pangmove">

        <div class="pangrepeat">

            <img src="pic1.jpg" alt="Pickleball game">
            <img src="pic2.jpg" alt="Pickleball paddles">
            <img src="pic3.jpeg" alt="Pickleball court">
            <img src="pic4.jpeg" alt="Pickleball balls">
            <img src="pic5.jpg" alt="Pickleball players">

            <!-- DUPLICATE IMAGES FOR CONTINUOUS SLIDING -->
            <img src="pic1.jpg" alt="Pickleball game">
            <img src="pic2.jpg" alt="Pickleball paddles">
            <img src="pic3.jpeg" alt="Pickleball court">
            <img src="pic4.jpeg" alt="Pickleball balls">
            <img src="pic5.jpg" alt="Pickleball players">

        </div>

    </div>


    <main>

        <!-- FEATURED COURTS -->
        <section id="courts" class="courtsection">

            <div class="container">

                <div class="sectionheading text-center">

                    <p class="sectiontag">FIND YOUR NEXT GAME</p>

                    <h2>Explore Pickleball Courts</h2>

                    <p>
                        Discover courts and find a place to enjoy your next pickleball game.
                    </p>

                </div>


                <div class="row g-4">

                    <!-- COURT CARD 1 -->
                    <div class="col-md-4">

                        <div class="card courtcard h-100">

                            <img src="pic1.jpg" class="card-img-top" alt="Pickleball court">

                            <div class="card-body">

                                <h5 class="card-title">Find a Court</h5>

                                <p class="card-text">
                                    Explore available pickleball venues and their facilities.
                                </p>

                                <a href="#courts" class="courtlink">
                                    Explore Courts →
                                </a>

                            </div>

                        </div>

                    </div>


                    <!-- COURT CARD 2 -->
                    <div class="col-md-4">

                        <div class="card courtcard h-100">

                            <img src="pic3.jpeg" class="card-img-top" alt="Pickleball court">

                            <div class="card-body">

                                <h5 class="card-title">Choose Your Location</h5>

                                <p class="card-text">
                                    Find a convenient place to play with other pickleball enthusiasts.
                                </p>

                                <a href="#courts" class="courtlink">
                                    Explore Courts →
                                </a>

                            </div>

                        </div>

                    </div>


                    <!-- COURT CARD 3 -->
                    <div class="col-md-4">

                        <div class="card courtcard h-100">

                            <img src="pic5.jpg" class="card-img-top" alt="Pickleball players">

                            <div class="card-body">

                                <h5 class="card-title">Start Playing</h5>

                                <p class="card-text">
                                    Get ready for your next game and enjoy the pickleball experience.
                                </p>

                                <a href="#courts" class="courtlink">
                                    Explore Courts →
                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- OPEN PLAYS SECTION -->
        <section id="open-plays" class="openplaysection">

            <div class="container">

                <div class="row align-items-center g-4">

                    <div class="col-md-6">

                        <p class="sectiontag">MEET THE COMMUNITY</p>

                        <h2>Don't Play Alone.<br>Find Your Game.</h2>

                        <p>
                            Join open plays, meet new people, and enjoy pickleball
                            with players of different skill levels.
                        </p>

                        <a href="<?php echo $isLoggedIn ? 'openplay.php' : 'login.php'; ?>"
                           class="btn explorebutton">

                            Explore Open Plays

                        </a>

                    </div>


                    <div class="col-md-6">

                        <img src="pic4.jpeg"
                             class="img-fluid openplayimage"
                             alt="Pickleball equipment">

                    </div>

                </div>

            </div>

        </section>


        <!-- HOW IT WORKS -->
        <section id="how-it-works" class="howsection">

            <div class="container">

                <div class="sectionheading text-center">

                    <p class="sectiontag">GET STARTED</p>

                    <h2>How PickleClub Works</h2>

                    <p>Getting started is simple. Just follow these three steps.</p>

                </div>


                <div class="row g-4 text-center">

                    <div class="col-md-4">

                        <div class="stepcard">

                            <div class="stepnumber">01</div>

                            <h5>Find a Court</h5>

                            <p>
                                Browse available pickleball courts and choose your preferred venue.
                            </p>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="stepcard">

                            <div class="stepnumber">02</div>

                            <h5>Choose Your Game</h5>

                            <p>
                                Explore open plays and find a game that matches your schedule.
                            </p>

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="stepcard">

                            <div class="stepnumber">03</div>

                            <h5>Start Playing</h5>

                            <p>
                                Get on the court, meet other players, and enjoy the game.
                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="footer">

        <div class="container text-center">

            <h5>PICKLEBALL CLUB</h5>

            <p>Find your court. Find your game.</p>

            <div class="footerlinks">

                <a href="home.php">Home</a>
                <a href="#courts">Explore Courts</a>
                <a href="openplays.php">Open Plays</a>

            </div>

            <p class="copyright">
                © 2026 Pickleball Club. All Rights Reserved.
            </p>

        </div>

    </footer>


    <!-- BOOTSTRAP JAVASCRIPT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>