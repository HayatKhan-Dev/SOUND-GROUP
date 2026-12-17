<?php
session_start();

// Database connection
include __DIR__ . "/config/db.php";

// Page configuration
$pageTitle = "SOUND | Entertainment Platform";
$pageStylesheet = "assets/css/pages/home.css";

// Reusable header
include __DIR__ . "/includes/header.php";

?>

<main class="site-main">

    <!-- =================================
         HOMEPAGE HERO SECTION
    ================================== -->

    <section class="home-hero" aria-labelledby="hero-title">

        <div class="hero-container">

            <!-- Hero Content -->
            <div class="hero-content">

                <div class="hero-eyebrow">
                    <span class="eyebrow-dot"></span>
                    MUSIC · VIDEO · DISCOVERY
                </div>

                <h1 class="hero-title" id="hero-title">
                    Your next
                    <span class="hero-highlight">favorite sound</span>
                    starts here.
                </h1>

                <p class="hero-description">
                    Discover music that moves you, videos that inspire you,
                    and artists worth knowing. Everything you love,
                    all in one place.
                </p>

                <!-- Hero Buttons -->
                <div class="hero-actions">

                    <a href="music.php" class="hero-btn hero-btn-primary">
                        <i class="fa-solid fa-music" aria-hidden="true"></i>
                        <span>Explore Music</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>

                    <a href="videos.php" class="hero-btn hero-btn-secondary">
                        <i class="fa-solid fa-circle-play" aria-hidden="true"></i>
                        <span>Explore Videos</span>
                    </a>

                </div>

                <!-- Supporting Text -->
                <div class="hero-note">
                    <i class="fa-solid fa-sparkles" aria-hidden="true"></i>
                    <span>One destination. Endless discovery.</span>
                </div>

            </div>


            <!-- Decorative Hero Visual -->
            <div class="hero-visual" aria-hidden="true">

                <div class="hero-glow"></div>

                <div class="hero-visual-card">

                    <div class="visual-card-top">
                        <span class="visual-card-label">
                            THE SOUND EXPERIENCE
                        </span>

                        <span class="visual-status">
                            <span class="status-dot"></span>
                            DISCOVER
                        </span>
                    </div>


                    <!-- Central Visual -->
                    <div class="visual-center">

                        <div class="visual-orbit visual-orbit-one"></div>
                        <div class="visual-orbit visual-orbit-two"></div>

                        <div class="visual-disc">

                            <div class="visual-disc-inner">
                                <i class="fa-solid fa-wave-square"></i>
                            </div>

                        </div>

                    </div>


                    <!-- Decorative Waveform -->
                    <div class="hero-waveform">

                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span><span></span><span></span>
                        <span></span>

                    </div>


                    <!-- Visual Card Bottom -->
                    <div class="visual-card-bottom">

                        <div class="visual-card-info">
                            <small>YOUR WORLD OF ENTERTAINMENT</small>
                            <h3>Discover something new.</h3>
                        </div>

                        <div class="visual-card-icon">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <?php
    $sql = "SELECT m.id, m.title, a.artist_name, m.release_year, m.thumbnail_path, m.media_file_path, m.created_at
        FROM media AS m LEFT JOIN artists AS a ON m.artist_id = a.id WHERE m.media_type = 'music' ORDER BY m.created_at DESC LIMIT 5";

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        die("Query Failed: " . mysqli_error($conn));
    }
    ?>


    <!-- =========================================
     LATEST MUSIC SECTION
========================================= -->

    <section class="latest-section music-section" id="latest-music">

        <div class="section-container">

            <!-- Section Heading -->
            <div class="section-heading">

                <div class="section-heading-content">

                    <span class="section-eyebrow">
                        <span class="eyebrow-dot"></span>
                        FRESH FROM THE LIBRARY
                    </span>

                    <h2 class="section-title">
                        Latest <span>Music.</span>
                    </h2>

                    <p class="section-description">
                        Discover the latest additions to our music collection.
                        Find something new to add to your favorites.
                    </p>

                </div>

                <a href="music.php" class="section-view-all">
                    <span>Explore All Music</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>

            </div>


            <!-- Music Grid -->
            <div class="music-grid">

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <?php
                        $title = htmlspecialchars(
                            $row['title'] ?? 'Untitled',
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $artistRaw = trim($row['artist_name'] ?? '');

                        $artist = htmlspecialchars(
                            $artistRaw !== '' ? $artistRaw : 'Unknown Artist',
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $yearRaw = $row['release_year'] ?? '';

                        $year = htmlspecialchars(
                            $yearRaw !== '' ? (string) $yearRaw : 'N/A',
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $thumbnailPath = trim($row['thumbnail_path'] ?? '');

                        $thumbnail = htmlspecialchars(
                            $thumbnailPath,
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $audio = htmlspecialchars(
                            trim($row['media_file_path'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $description = htmlspecialchars(
                            $row['description'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $createdTimestamp = !empty($row['created_at'])
                            ? strtotime($row['created_at'])
                            : false;

                        $addedDate = $createdTimestamp !== false
                            ? date('M j, Y', $createdTimestamp)
                            : 'Date unavailable';

                        $addedDateSafe = htmlspecialchars(
                            $addedDate,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>

                        <article class="music-card">

                            <!-- Artwork -->
                            <div class="music-card-artwork">

                                <?php if ($thumbnailPath !== ''): ?>

                                    <img src="<?= $thumbnail ?>" alt="<?= $title ?> artwork" loading="lazy">

                                <?php else: ?>

                                    <div class="music-artwork-icon">
                                        <i class="fa-solid fa-wave-square"></i>
                                    </div>

                                <?php endif; ?>


                                <span class="music-card-type">
                                    <i class="fa-solid fa-music"></i>
                                    MUSIC
                                </span>

                                <span class="music-card-year">
                                    <?= $year ?>
                                </span>

                            </div>


                            <!-- Information -->
                            <div class="music-card-info">

                                <h3 class="music-card-title">
                                    <?= $title ?>
                                </h3>

                                <p class="music-card-artist">
                                    <i class="fa-solid fa-user"></i>
                                    <?= $artist ?>
                                </p>

                                <div class="music-card-meta">

                                    <span>
                                        <i class="fa-regular fa-calendar"></i>
                                        <?= $addedDateSafe ?>
                                    </span>

                                </div>

                            </div>


                            <!-- Modal Trigger -->
                            <button type="button" class="media-modal-trigger" data-media-type="music" data-title="<?= $title ?>"
                                data-artist="<?= $artist ?>" data-year="<?= $year ?>" data-thumbnail="<?= $thumbnail ?>" data-audio="<?= $audio ?>"
                                data-description="<?= $description ?>" data-added="<?= $addedDateSafe ?>"
                                data-genre="Not specified" data-album="Not specified"
                                aria-label="View details for <?= $title ?>" aria-haspopup="dialog" aria-controls="media-modal">
                            </button>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="music-empty-state">

                        <i class="fa-solid fa-music"></i>

                        <h3>No Music Available Yet</h3>

                        <p>
                            Our music collection is waiting for its first addition.
                            Check back soon for something new.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =========================================
     LATEST VIDEOS SECTION
========================================= -->

    <section class="latest-section video-section" id="latest-videos">

        <div class="section-container">

            <!-- Section Heading -->
            <div class="section-heading">

                <div class="section-heading-content">

                    <span class="section-eyebrow">
                        <span class="eyebrow-dot"></span>
                        WATCH SOMETHING NEW
                    </span>

                    <h2 class="section-title">
                        Latest <span>Videos.</span>
                    </h2>

                    <p class="section-description">
                        Explore fresh videos, discover talented artists,
                        and find something worth watching.
                    </p>

                </div>

                <a href="videos.php" class="section-view-all">
                    <span>Explore All Videos</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>

            </div>


            <!-- Video Grid -->
            <div class="video-grid">


                <!-- VIDEO 01 -->
                <article class="video-card">

                    <div class="video-thumbnail thumbnail-one">

                        <div class="video-thumbnail-art">
                            <i class="fa-solid fa-film"></i>
                        </div>

                        <span class="video-category">
                            <i class="fa-solid fa-video"></i>
                            VIDEO
                        </span>

                        <span class="video-play-button">
                            <i class="fa-solid fa-play"></i>
                        </span>

                        <span class="video-number">01</span>

                    </div>

                    <div class="video-card-content">

                        <h3 class="video-title">Midnight Stories</h3>

                        <div class="video-details">

                            <span class="video-artist">
                                <i class="fa-solid fa-user"></i>
                                Artist Name
                            </span>

                            <span class="video-year">2026</span>

                        </div>

                    </div>

                    <button type="button" class="media-modal-trigger" data-media-type="video"
                        data-title="Midnight Stories" data-artist="Artist Name" data-year="2026" data-thumbnail=""
                        data-description="Discover the story behind Midnight Stories and explore the creative work of its artist."
                        data-added="" data-genre="Not specified" data-album="Not applicable"
                        aria-label="View details for Midnight Stories" aria-haspopup="dialog"
                        aria-controls="media-modal">
                    </button>

                </article>


                <!-- VIDEO 02 -->
                <article class="video-card">

                    <div class="video-thumbnail thumbnail-two">

                        <div class="video-thumbnail-art">
                            <i class="fa-solid fa-camera-retro"></i>
                        </div>

                        <span class="video-category">
                            <i class="fa-solid fa-video"></i>
                            VIDEO
                        </span>

                        <span class="video-play-button">
                            <i class="fa-solid fa-play"></i>
                        </span>

                        <span class="video-number">02</span>

                    </div>

                    <div class="video-card-content">

                        <h3 class="video-title">Beyond The Frame</h3>

                        <div class="video-details">

                            <span class="video-artist">
                                <i class="fa-solid fa-user"></i>
                                Artist Name
                            </span>

                            <span class="video-year">2026</span>

                        </div>

                    </div>

                    <button type="button" class="media-modal-trigger" data-media-type="video"
                        data-title="Beyond The Frame" data-artist="Artist Name" data-year="2026" data-thumbnail=""
                        data-description="Explore Beyond The Frame, a creative video release from SOUND." data-added=""
                        data-genre="Not specified" data-album="Not applicable"
                        aria-label="View details for Beyond The Frame" aria-haspopup="dialog"
                        aria-controls="media-modal">
                    </button>

                </article>


                <!-- VIDEO 03 -->
                <article class="video-card">

                    <div class="video-thumbnail thumbnail-three">

                        <div class="video-thumbnail-art">
                            <i class="fa-solid fa-clapperboard"></i>
                        </div>

                        <span class="video-category">
                            <i class="fa-solid fa-video"></i>
                            VIDEO
                        </span>

                        <span class="video-play-button">
                            <i class="fa-solid fa-play"></i>
                        </span>

                        <span class="video-number">03</span>

                    </div>

                    <div class="video-card-content">

                        <h3 class="video-title">Visual Rhythm</h3>

                        <div class="video-details">

                            <span class="video-artist">
                                <i class="fa-solid fa-user"></i>
                                Artist Name
                            </span>

                            <span class="video-year">2025</span>

                        </div>

                    </div>

                    <button type="button" class="media-modal-trigger" data-media-type="video" data-title="Visual Rhythm"
                        data-artist="Artist Name" data-year="2025" data-thumbnail=""
                        data-description="Explore Visual Rhythm and discover the creative vision behind this release."
                        data-added="" data-genre="Not specified" data-album="Not applicable"
                        aria-label="View details for Visual Rhythm" aria-haspopup="dialog" aria-controls="media-modal">
                    </button>

                </article>


                <!-- VIDEO 04 -->
                <article class="video-card">

                    <div class="video-thumbnail thumbnail-four">

                        <div class="video-thumbnail-art">
                            <i class="fa-solid fa-film"></i>
                        </div>

                        <span class="video-category">
                            <i class="fa-solid fa-video"></i>
                            VIDEO
                        </span>

                        <span class="video-play-button">
                            <i class="fa-solid fa-play"></i>
                        </span>

                        <span class="video-number">04</span>

                    </div>

                    <div class="video-card-content">

                        <h3 class="video-title">The Art of Sound</h3>

                        <div class="video-details">

                            <span class="video-artist">
                                <i class="fa-solid fa-user"></i>
                                Artist Name
                            </span>

                            <span class="video-year">2025</span>

                        </div>

                    </div>

                    <button type="button" class="media-modal-trigger" data-media-type="video"
                        data-title="The Art of Sound" data-artist="Artist Name" data-year="2025" data-thumbnail=""
                        data-description="Discover The Art of Sound and its creative entertainment experience."
                        data-added="" data-genre="Not specified" data-album="Not applicable"
                        aria-label="View details for The Art of Sound" aria-haspopup="dialog"
                        aria-controls="media-modal">
                    </button>

                </article>


                <!-- VIDEO 05 -->
                <article class="video-card">

                    <div class="video-thumbnail thumbnail-five">

                        <div class="video-thumbnail-art">
                            <i class="fa-solid fa-camera"></i>
                        </div>

                        <span class="video-category">
                            <i class="fa-solid fa-video"></i>
                            VIDEO
                        </span>

                        <span class="video-play-button">
                            <i class="fa-solid fa-play"></i>
                        </span>

                        <span class="video-number">05</span>

                    </div>

                    <div class="video-card-content">

                        <h3 class="video-title">New Perspectives</h3>

                        <div class="video-details">

                            <span class="video-artist">
                                <i class="fa-solid fa-user"></i>
                                Artist Name
                            </span>

                            <span class="video-year">2024</span>

                        </div>

                    </div>

                    <button type="button" class="media-modal-trigger" data-media-type="video"
                        data-title="New Perspectives" data-artist="Artist Name" data-year="2024" data-thumbnail=""
                        data-description="Discover New Perspectives and explore another creative video release."
                        data-added="" data-genre="Not specified" data-album="Not applicable"
                        aria-label="View details for New Perspectives" aria-haspopup="dialog"
                        aria-controls="media-modal">
                    </button>

                </article>


                <!-- EXPLORE MORE -->
                <a href="videos.php" class="video-explore-card">

                    <div class="explore-decoration explore-decoration-one"></div>
                    <div class="explore-decoration explore-decoration-two"></div>

                    <div class="explore-card-top">

                        <span class="explore-card-icon">
                            <i class="fa-solid fa-clapperboard"></i>
                        </span>

                        <span class="explore-card-label">
                            KEEP EXPLORING
                        </span>

                    </div>

                    <div class="explore-card-content">

                        <h3>
                            There's more
                            <span>to discover.</span>
                        </h3>

                        <p>
                            Your next favorite video is waiting.
                            Explore the complete SOUND video collection.
                        </p>

                        <span class="video-explore-link">

                            <span>Explore All Videos</span>

                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>

                        </span>

                    </div>

                    <div class="explore-card-bottom">

                        <span>MORE TO WATCH</span>

                        <i class="fa-solid fa-arrow-up-right-from-square"></i>

                    </div>

                </a>


            </div>

        </div>

    </section>



    <!-- =========================================
     SOUND — CINEMATIC STORY SECTION
========================================= -->

    <section class="sound-story" id="about" aria-labelledby="story-title">

        <div class="story-container">

            <!-- Story Introduction -->
            <div class="story-intro">

                <div class="story-intro-label">
                    <span class="eyebrow-dot"></span>
                    THE STORY OF SOUND
                    <span class="story-edition">001 / DISCOVERY</span>
                </div>

                <h2 class="story-main-title" id="story-title">

                    Every journey begins
                    with a

                    <span class="story-main-highlight">
                        sound.
                    </span>

                    <span class="story-main-ending">
                        Ours leads to
                        <span>discovery.</span>
                    </span>

                </h2>

                <p class="story-intro-description">
                    Some moments are made of melodies.
                    Others are told through images, stories and creativity.

                    At SOUND, we bring these experiences together
                    in one place, waiting for you to explore.
                </p>

                <div class="story-scroll-indicator">

                    <span class="story-scroll-line"></span>

                    <span>
                        SCROLL TO DISCOVER OUR STORY
                    </span>

                </div>

            </div>


            <!-- Story Chapters -->
            <div class="story-chapters">


                <!-- =================================
                 CHAPTER 01 — MUSIC
            ================================== -->

                <article class="story-chapter">

                    <!-- Visual Panel -->
                    <div class="chapter-visual chapter-music-visual">

                        <div class="chapter-visual-number">
                            01
                        </div>

                        <div class="chapter-visual-rings">

                            <span></span>
                            <span></span>
                            <span></span>

                        </div>

                        <div class="chapter-visual-center">

                            <i class="fa-solid fa-wave-square"></i>

                        </div>

                        <div class="chapter-visual-caption">
                            <span>01 / THE FIRST NOTE</span>
                            <span>LISTEN</span>
                        </div>

                    </div>


                    <!-- Story Content -->
                    <div class="chapter-content">

                        <span class="chapter-label">
                            CHAPTER 01
                            <span></span>
                            MUSIC
                        </span>

                        <h3 class="chapter-title">
                            First, there is
                            <span>a sound.</span>
                        </h3>

                        <p class="chapter-description">
                            A melody that stays with you.
                            A rhythm that changes your mood.
                            An artist whose music feels familiar,
                            even when you hear it for the first time.
                        </p>

                        <p class="chapter-secondary">
                            Discover music, explore albums and
                            find artists worth listening to.
                        </p>

                        <a href="#latest-music" class="chapter-link">

                            <span>Explore the music</span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                </article>


                <!-- =================================
                 CHAPTER 02 — VIDEOS
            ================================== -->

                <article class="story-chapter">

                    <!-- Visual Panel -->
                    <div class="chapter-visual chapter-video-visual">

                        <div class="chapter-visual-number">
                            02
                        </div>

                        <div class="chapter-visual-rings">

                            <span></span>
                            <span></span>
                            <span></span>

                        </div>

                        <div class="chapter-visual-center">

                            <i class="fa-solid fa-clapperboard"></i>

                        </div>

                        <div class="chapter-visual-caption">
                            <span>02 / THE MOVING PICTURE</span>
                            <span>WATCH</span>
                        </div>

                    </div>


                    <!-- Story Content -->
                    <div class="chapter-content">

                        <span class="chapter-label">
                            CHAPTER 02
                            <span></span>
                            VISUAL STORIES
                        </span>

                        <h3 class="chapter-title">
                            Then, the picture
                            <span>comes alive.</span>
                        </h3>

                        <p class="chapter-description">
                            Every frame tells a story.
                            Every visual offers a new perspective.
                            Entertainment becomes more than
                            something you hear.
                        </p>

                        <p class="chapter-secondary">
                            Explore videos, discover creative content
                            and experience stories in motion.
                        </p>

                        <a href="#latest-videos" class="chapter-link">

                            <span>Explore the videos</span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                </article>


                <!-- =================================
                 CHAPTER 03 — DISCOVERY
            ================================== -->

                <article class="story-chapter">

                    <!-- Visual Panel -->
                    <div class="chapter-visual chapter-discovery-visual">

                        <div class="chapter-visual-number">
                            03
                        </div>

                        <div class="chapter-visual-rings">

                            <span></span>
                            <span></span>
                            <span></span>

                        </div>

                        <div class="chapter-visual-center">

                            <i class="fa-solid fa-compass"></i>

                        </div>

                        <div class="chapter-visual-caption">
                            <span>03 / WHAT COMES NEXT</span>
                            <span>DISCOVER</span>
                        </div>

                    </div>


                    <!-- Story Content -->
                    <div class="chapter-content">

                        <span class="chapter-label">
                            CHAPTER 03
                            <span></span>
                            DISCOVERY
                        </span>

                        <h3 class="chapter-title">
                            And the journey
                            <span>never ends.</span>
                        </h3>

                        <p class="chapter-description">
                            Behind every great track and every
                            unforgettable video is a creator
                            with a story worth discovering.
                        </p>

                        <p class="chapter-secondary">
                            Explore different artists, albums,
                            genres and the creativity behind them.
                        </p>

                        <a href="artists.php" class="chapter-link">

                            <span>Discover artists</span>

                            <i class="fa-solid fa-arrow-right"></i>

                        </a>

                    </div>

                </article>


            </div>


            <!-- Final Story Statement -->
            <div class="story-finale">

                <span class="story-finale-label">
                    THE END OF THIS STORY?
                </span>

                <h2>
                    Not even
                    <span>close.</span>
                </h2>

                <p>
                    There's always another sound to hear,
                    another story to watch and another artist to discover.
                </p>

                <a href="#latest-music" class="story-finale-link">

                    <span>Start exploring</span>

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

                <div class="story-finale-wordmark">
                    SOUND<span>.</span>
                </div>

            </div>

        </div>

    </section>




    <!-- =========================================
     SOUND — MEDIA DETAILS MODAL
========================================= -->

    <div class="media-modal" id="media-modal" aria-hidden="true" hidden>

        <!-- Backdrop -->
        <div class="media-modal-backdrop" data-modal-close>
        </div>


        <!-- Dialog -->
        <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="media-modal-title"
            aria-describedby="media-modal-description" tabindex="-1">

            <!-- Close Button -->
            <button type="button" class="media-modal-close" data-modal-close aria-label="Close modal">
                <i class="fa-solid fa-xmark"></i>
            </button>


            <div class="media-modal-layout">


                <!-- Artwork -->
                <div class="media-modal-artwork">

                    <img src="" alt="" id="media-modal-image" hidden>

                    <div class="media-modal-art-fallback" id="media-modal-art-fallback">
                        <i class="fa-solid fa-wave-square" id="media-modal-art-icon">
                        </i>
                    </div>

                    <span class="media-modal-type" id="media-modal-type">
                        MUSIC
                    </span>

                </div>


                <!-- Information -->
                <div class="media-modal-content">

                    <span class="media-modal-eyebrow">
                        SOUND LIBRARY
                    </span>

                    <h2 id="media-modal-title">
                        Media Title
                    </h2>


                    <!-- Artist -->
                    <p class="media-modal-artist">

                        <i class="fa-solid fa-user"></i>

                        <span id="media-modal-artist">
                            Artist Name
                        </span>

                    </p>


                    <!-- Description -->
                    <div class="media-modal-description-wrapper">

                        <h3>About this release</h3>

                        <p id="media-modal-description">
                            Discover more about this release and its artist.
                        </p>

                    </div>


                    <!-- Metadata -->
                    <div class="media-modal-details">

                        <div class="modal-detail-item">
                            <span>Release Year</span>
                            <strong id="media-modal-year">N/A</strong>
                        </div>

                        <div class="modal-detail-item">
                            <span>Media Type</span>
                            <strong id="media-modal-kind">Music</strong>
                        </div>

                        <div class="modal-detail-item">
                            <span>Genre</span>
                            <strong id="media-modal-genre">Not specified</strong>
                        </div>

                        <div class="modal-detail-item">
                            <span>Album</span>
                            <strong id="media-modal-album">Not specified</strong>
                        </div>

                        <div class="modal-detail-item">
                            <span>Added On</span>
                            <strong id="media-modal-added">N/A</strong>
                        </div>

                    </div>


                    <!-- Audio Player -->
                    <div class="media-modal-audio-wrapper" id="media-modal-audio-wrap" hidden>
                        <audio id="media-modal-audio" controls preload="none" style="width:100%;margin:16px 0;"></audio>
                    </div>


                    <!-- Footer -->
                    <div class="media-modal-footer">

                        <span>
                            <i class="fa-solid fa-wave-square"></i>
                            DISCOVER MORE WITH SOUND
                        </span>

                        <button type="button" class="modal-close-btn" data-modal-close>
                            Close Details
                        </button>

                    </div>

                </div>

            </div>

        </section>

    </div>


    <!-- Music player for the media modal -->
    <script>
        (function () {
            var modal = document.getElementById('media-modal');
            var wrap = document.getElementById('media-modal-audio-wrap');
            var player = document.getElementById('media-modal-audio');

            if (!modal || !wrap || !player) return;

            function stopAudio() {
                player.pause();
                player.removeAttribute('src');
                player.load();
            }

            // When a card is opened, load its audio (music only)
            document.addEventListener('click', function (e) {
                var trigger = e.target.closest('.media-modal-trigger');
                if (!trigger) return;

                var src = trigger.getAttribute('data-audio') || '';

                stopAudio();

                if (trigger.getAttribute('data-media-type') === 'music' && src !== '') {
                    player.src = src;
                    wrap.hidden = false;
                } else {
                    wrap.hidden = true;
                }
            });

            // When the modal closes, stop the music
            new MutationObserver(function () {
                if (modal.hidden || modal.getAttribute('aria-hidden') === 'true') {
                    stopAudio();
                }
            }).observe(modal, { attributes: true, attributeFilter: ['hidden', 'aria-hidden'] });
        })();
    </script>


</main>


<?php

// Reusable footer
include __DIR__ . "/includes/footer.php";

?>