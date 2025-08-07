<footer class="site-footer bg-dark text-light py-4 mt-5">
    <div class="container">
        <div class="row text-center text-md-start">
            <div class="col-12 col-md-6 mb-3 mb-md-0 d-flex flex-column flex-md-row justify-content-center justify-content-md-start gap-3">
                <a href="about.php" class="footer-link">About Us</a>
                <a href="privacy.php" class="footer-link">Privacy Policy</a>
                <a href="faq.php" class="footer-link">Help & FAQ</a>
                <a href="terms.php" class="footer-link">Terms & Conditions</a>
                <a href="contact.php" class="footer-link">Contact Us</a>
            </div>
            <div class="col-12 col-md-6 text-center text-md-end">
                <p class="mb-0 small">&copy; <?= date('Y'); ?> Archive Threads. All rights reserved.</p>
            </div>
        </div>
    </div>
</footer>

<style>
    .site-footer {
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .footer-link {
        color: #cccccc;
        text-decoration: none;
        transition: color 0.3s ease;
        font-weight: 500;
    }

    .footer-link:hover {
        color: #ffffff;
        text-decoration: underline;
    }

    @media (max-width: 767px) {
        .footer-link {
            display: block;
            margin-bottom: 8px;
        }
    }
</style>
