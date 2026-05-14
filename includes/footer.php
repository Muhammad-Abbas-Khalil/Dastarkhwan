<?php // includes/footer.php ?>

<footer class="dtk-footer mt-auto">
    <div class="container">

        <!-- Main Footer Content -->
        <div class="row g-4 py-5">

            <!-- Brand Column -->
            <div class="col-md-4">
                <span class="dtk-brand fs-5 d-block mb-2">
                    <span class="brand-icon">🍽</span>
                    <span class="brand-text">Dastarkhwan</span>
                </span>
                <p style="color:#ccc; font-size:0.92rem; line-height:1.7;">
                    Rescue Food. Feed Lives.<br>
                    A zero food waste platform connecting donors
                    with NGOs and individuals across Pakistan.
                </p>
            </div>

            <!-- Quick Links -->
            <div class="col-6 col-md-2">
                <h6 style="color:#fff; font-weight:700; margin-bottom:0.8rem; font-size:0.9rem; text-transform:uppercase; letter-spacing:1px;">
                    Platform
                </h6>
                <ul style="list-style:none; padding:0; margin:0;">
                    <li class="mb-2"><a href="/dastarkhwan/index.php" class="footer-link">Home</a></li>
                    <li class="mb-2"><a href="/dastarkhwan/auth/register.php" class="footer-link">Register</a></li>
                    <li class="mb-2"><a href="/dastarkhwan/auth/login.php" class="footer-link">Login</a></li>
                </ul>
            </div>

            <!-- Roles -->
            <div class="col-6 col-md-3">
                <h6 style="color:#fff; font-weight:700; margin-bottom:0.8rem; font-size:0.9rem; text-transform:uppercase; letter-spacing:1px;">
                    Get Involved
                </h6>
                <ul style="list-style:none; padding:0; margin:0;">
                    <li class="mb-2"><a href="/dastarkhwan/auth/register.php" class="footer-link">🏪 Join as Donor</a></li>
                    <li class="mb-2"><a href="/dastarkhwan/auth/register.php" class="footer-link">🏢 Register NGO</a></li>
                    <li class="mb-2"><a href="/dastarkhwan/auth/register.php" class="footer-link">👤 Join as Individual</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="col-md-3">
                <h6 style="color:#fff; font-weight:700; margin-bottom:0.8rem; font-size:0.9rem; text-transform:uppercase; letter-spacing:1px;">
                    Contact
                </h6>
                <ul style="list-style:none; padding:0; margin:0;">
                    <li class="mb-2" style="color:#ccc; font-size:0.9rem;">
                        <i class="bi bi-envelope me-2" style="color:var(--dtk-orange-light);"></i>support@dastarkhwan.pk
                    </li>
                    <li class="mb-2" style="color:#ccc; font-size:0.9rem;">
                        <i class="bi bi-telephone me-2" style="color:var(--dtk-orange-light);"></i>+92 300 1234567
                    </li>
                    <li class="mb-2" style="color:#ccc; font-size:0.9rem;">
                        <i class="bi bi-geo-alt me-2" style="color:var(--dtk-orange-light);"></i>Peshawar, Pakistan
                    </li>
                </ul>
            </div>

        </div>

        <!-- Bottom Bar -->
        <div class="py-3" style="border-top:1px solid rgba(255,255,255,0.1);">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p style="color:#999; font-size:0.85rem; margin:0;">
                        &copy; <?php echo date('Y'); ?> Dastarkhwan. Fighting food waste in Pakistan.
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <p style="color:#999; font-size:0.85rem; margin:0;">
                        Built with <span style="color:var(--dtk-orange);">❤</span> for Web Engineering
                    </p>
                </div>
            </div>
        </div>

    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="/dastarkhwan/assets/js/script.js"></script>

</body>
</html>