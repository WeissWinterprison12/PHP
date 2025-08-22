<?php
include 'includes/header.php'; 
?>

<style>
    body {
        font-family: 'Segoe UI', sans-serif;
        background-color: #f8f9fa;
    }

    .team-photo {
        width: 90px;
        height: 90px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid #ddd;
    }

    .team-member h5 {
        margin-top: 12px;
        font-size: 18px;
    }

    .team-member p {
        font-size: 14px;
        color: #555;
    }

    .about-header {
        font-weight: 600;
        color: #333;
    }

    .about-description {
        font-size: 17px;
        color: #444;
    }

    .section-divider {
        border-top: 2px solid #e0e0e0;
        margin: 40px 0;
    }
</style>

<head>
    <title>Archive Threads - About Us</title>
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
</head>

<div class="container py-5">
    <h1 class="text-center mb-4 about-header">About Archive Threads</h1>
    <p class="text-center about-description mx-auto" style="max-width: 800px;">
        Archive Threads is a fashion and lifestyle store driven by passion for curated style and individuality.
        We offer a curated selection of apparel and accessories that blend timeless aesthetics with contemporary design. 
        Our mission is to empower self-expression through quality clothing and storytelling.
    </p>

    <div class="section-divider"></div>

    <h2 class="text-center mb-4 about-header">Meet the Team</h2>
    <div class="row text-center justify-content-center">
        <?php
        $team = [
            ['name' => 'Ramon Lorenzo Neri', 'img' => '/ArchieveThreads/archive_threads/images/profiles/Ramon (2).jpg', 'desc' => 'Founder, Full Stack Web Developer, & Product Curator'],
            ['name' => 'Edison Arenas', 'img' => '/ArchieveThreads/archive_threads/images/profiles/Edison.jpg', 'desc' => 'Lead Designer'],
            ['name' => 'John Paul Yap', 'img' => '/ArchieveThreads/archive_threads/images/profiles/JP.jpg', 'desc' => 'Content Editor'],
            ['name' => 'Razel Penasbo', 'img' => '/ArchieveThreads/archive_threads/images/profiles/Razel.jfif', 'desc' => 'Product Curator'],
            ['name' => 'Joshua Navarette', 'img' => '/ArchieveThreads/archive_threads/images/profiles/Joshua (2).jpg', 'desc' => 'Tester'],
            ['name' => 'Kentbryan Maglian', 'img' => '/ArchieveThreads/archive_threads/images/profiles/KentBryan.jfif', 'desc' => 'Assistant Back End Developer']
        ];

        foreach ($team as $member): ?>
            <div class="col-6 col-sm-4 col-md-3 mb-4 team-member">
                <img src="<?= $member['img'] ?>" class="team-photo mb-2" alt="<?= htmlspecialchars($member['name']) ?>">
                <h5><?= htmlspecialchars($member['name']) ?></h5>
                <p><?= htmlspecialchars($member['desc']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include 'includes/footer.php';?>
