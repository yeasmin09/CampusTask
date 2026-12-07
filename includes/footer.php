<?php
/**
 * CampusTask - Shared Premium Footer Layout
 * 
 * Midnight Navy + Champagne Gold Theme (2026 UI/UX)
 * Centered footer with thin top border, toast container & motion scripts
 */
?>

<?php if (empty($full_width_layout)): ?>
</div> <!-- End of .container.main-wrapper -->
<?php endif; ?>

<!-- Toast Notification Container for Flash Messages & Alerts -->
<div class="toast-container" id="toastContainer"></div>

<!-- Centered Premium Footer -->
<footer class="footer-creative">
    <div class="container">
        <!-- Brand Signature -->
        <div class="footer-brand-wrap">
            <a href="<?= BASE_URL ?>/index.php" class="nav-brand" style="justify-content: center;">
                <span class="nav-brand-text">Campus<span class="nav-brand-task">Task</span></span>
            </a>
        </div>

        <!-- Centered Navigation Links -->
        <div class="footer-links">
            <a href="<?= BASE_URL ?>/index.php">Home</a>
            <span class="nav-dot">•</span>
            <a href="<?= BASE_URL ?>/student/tasks.php">Marketplace</a>
            <span class="nav-dot">•</span>
            <a href="<?= BASE_URL ?>/index.php#categories">Categories</a>
            <span class="nav-dot">•</span>
            <a href="<?= BASE_URL ?>/index.php#how-it-works">How It Works</a>
            <span class="nav-dot">•</span>
            <a href="<?= BASE_URL ?>/register.php">Join Free</a>
        </div>

        <!-- Copyright Attribution -->
        <div class="footer-copy">
            &copy; <?= date('Y') ?> <strong style="color: var(--white);">CampusTask</strong>. University Student Freelance Task Marketplace. All rights reserved.
        </div>
    </div>
</footer>

<!-- Motion & Interaction Scripts -->
<script src="<?= BASE_URL ?>/assets/js/main.js" defer></script>
</body>
</html>
