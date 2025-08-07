<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom Styles -->
<style>
    #searchInput {
        box-shadow: 0 0 10px rgba(128, 128, 128, 0.4);
        transition: box-shadow 0.3s ease-in-out;
        position: relative;
        z-index: 2;
    }

    #searchInput:focus {
        box-shadow: 0 0 15px rgba(128, 128, 128, 0.6);
        outline: none;
    }

    .search-wrapper {
        position: relative;
        width: 100%;
    }

    .search-suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        background-color: #fff;
        border: 1px solid #ccc;
        border-top: none;
        width: 100%;
        z-index: 1;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        display: none;
        opacity: 0;
        transform: translateY(10px);
        transition: all 0.3s ease;
    }

    .search-suggestions.show {
        display: block;
        opacity: 1;
        transform: translateY(0);
    }

    .search-suggestions a {
        display: block;
        padding: 10px 15px;
        color: #333;
        text-decoration: none;
        transition: background 0.2s;
    }

    .search-suggestions a:hover {
        background-color: #f0f0f0;
    }

    .nav-username {
        padding-top: 8px;
        padding-bottom: 8px;
        max-width: 150px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: inline-block;
        animation: fadeSlideIn 0.6s ease forwards;
    }

    @keyframes fadeSlideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<nav class="navbar navbar-expand-lg navbar-light bg-light py-3 px-4 shadow-sm">
    <div class="container-fluid">

        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="images/logo.png" alt="Archive Threads" style="height: 48px; margin-right: 10px;">
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
            aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">

            <div class="search-wrapper ms-4 flex-grow-1">
                <form class="d-flex" action="search_results.php" method="GET" autocomplete="off">
                    <input class="form-control form-control-lg me-2" type="search" name="q" id="searchInput" placeholder="Search for products..." aria-label="Search">
                </form>
                <div class="search-suggestions" id="searchSuggestions">
                    <a href="search_results.php?q=Womenswear">Womenswear</a>
                    <a href="search_results.php?q=Menswear">Menswear</a>
                    <a href="search_results.php?q=Kidswear">Kidswear</a>
                    <a href="search_results.php?q=Unisex">Unisex</a>
                </div>
            </div>

            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item"><a class="nav-link fs-5 fw-semibold" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link fs-5 fw-semibold" href="cart.php">Cart</a></li>
                <li class="nav-item"><a class="nav-link fs-5 fw-semibold" href="orders.php">Orders</a></li>
                <li class="nav-item"><a class="nav-link fs-5 fw-semibold" href="user_profile.php">Profile</a></li>

                <?php if (isset($_SESSION['user'])): ?>
                    <span class="nav-link fs-5 fw-semibold text-dark nav-username">
                        Hi, <?= htmlspecialchars($_SESSION['user']['full_name']) ?>
                    </span>
                    <li class="nav-item"><a class="nav-link text-danger fs-5 fw-bold" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link fs-5" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link fs-5" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script>
    const searchInput = document.getElementById('searchInput');
    const suggestions = document.getElementById('searchSuggestions');

    searchInput.addEventListener('focus', () => {
        suggestions.classList.add('show');
    });

    searchInput.addEventListener('blur', () => {
        setTimeout(() => suggestions.classList.remove('show'), 200);
    });
</script>
