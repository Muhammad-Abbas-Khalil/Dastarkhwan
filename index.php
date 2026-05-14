<?php
// index.php — Landing Page
session_start();
require_once 'includes/db_connect.php';

// ---------- Live Impact Stats ----------
$total_delivered = 0;
$total_listings  = 0;
$total_donors    = 0;
$total_receivers = 0;

$r1 = mysqli_query($conn, "SELECT COUNT(id) AS cnt FROM food_listings WHERE status = 'delivered'");
if ($r1) $total_delivered = mysqli_fetch_assoc($r1)['cnt'];

$r2 = mysqli_query($conn, "SELECT COUNT(id) AS cnt FROM food_listings");
if ($r2) $total_listings = mysqli_fetch_assoc($r2)['cnt'];

$r3 = mysqli_query($conn, "SELECT COUNT(id) AS cnt FROM users WHERE role = 'donor' AND is_verified = 1");
if ($r3) $total_donors = mysqli_fetch_assoc($r3)['cnt'];

$r4 = mysqli_query($conn, "SELECT COUNT(id) AS cnt FROM users WHERE role = 'receiver' AND is_verified = 1");
if ($r4) $total_receivers = mysqli_fetch_assoc($r4)['cnt'];

// ---------- Recent delivered listings (last 5) ----------
$recent = mysqli_query($conn,
    "SELECT fl.title, fl.quantity, u.name AS donor_name
     FROM food_listings fl
     JOIN users u ON fl.donor_id = u.id
     WHERE fl.status = 'delivered'
     ORDER BY fl.id DESC
     LIMIT 5"
);

include 'includes/header.php';
?>

<!-- ===== HERO SECTION ===== -->
<section class="dtk-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <p class="text-uppercase fw-600 mb-2" style="color:var(--dtk-orange-light); letter-spacing:1.5px; font-size:0.9rem;">
                    Fighting Food Waste in Pakistan
                </p>
                <h1>
                    Every Meal Saved is<br>
                    <span style="color:var(--dtk-orange-light);">a Life Touched.</span>
                </h1>
                <p class="mt-3 mb-4">
                    Pakistan wastes <strong>36 million tons</strong> of food every year —
                    while millions go hungry. Dastarkhwan connects restaurants and wedding
                    halls with verified NGOs to rescue surplus food before it's too late.
                </p>

                <?php if (!isset($_SESSION['user_id'])): ?>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="auth/register.php" class="dtk-btn-primary btn-lg px-4 py-2" style="font-size:1rem;">
                            <i class="bi bi-heart-fill me-2"></i>Join as Donor
                        </a>
                        <a href="auth/register.php" class="btn btn-outline-light btn-lg px-4 py-2" style="border-radius:8px; font-size:1rem;">
                            <i class="bi bi-building me-2"></i>Register NGO or Individual
                        </a>
                    </div>
                <?php else: ?>
                    <?php if ($_SESSION['role'] === 'donor'): ?>
                        <a href="donor/post_food.php" class="dtk-btn-primary btn-lg px-4 py-2" style="font-size:1rem;">
                            <i class="bi bi-plus-circle me-2"></i>Post Food Now
                        </a>
                    <?php elseif ($_SESSION['role'] === 'receiver'): ?>
                        <a href="receiver/feed.php" class="dtk-btn-primary btn-lg px-4 py-2" style="font-size:1rem;">
                            <i class="bi bi-search me-2"></i>Browse Available Food
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="col-lg-5 d-none d-lg-flex justify-content-center mt-4 mt-lg-0">
                <!-- Decorative stat bubble -->
                <div style="background:rgba(255,255,255,0.1); border:2px solid rgba(255,255,255,0.2);
                            border-radius:20px; padding:2rem 2.5rem; text-align:center; backdrop-filter:blur(6px);">
                    <div style="font-size:4rem;">🍽️</div>
                    <div style="font-family:'Playfair Display',serif; font-size:3rem; font-weight:700; color:var(--dtk-orange-light); line-height:1;">
                        <?php echo number_format($total_delivered); ?>
                    </div>
                    <div style="font-size:0.9rem; opacity:0.85; text-transform:uppercase; letter-spacing:1px;">
                        Meals Delivered
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== LIVE IMPACT TRACKER ===== -->
<section class="dtk-impact py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h2 style="font-size:1.6rem;">
                <span style="color:var(--dtk-green);">Live Impact</span> Tracker
            </h2>
            <p class="text-muted small">Real numbers pulled from our database right now</p>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="impact-number"><?php echo number_format($total_delivered); ?></div>
                    <div class="impact-label">Meals Delivered</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="impact-number"><?php echo number_format($total_listings); ?></div>
                    <div class="impact-label">Total Listings</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="impact-number"><?php echo number_format($total_donors); ?></div>
                    <div class="impact-label">Active Donors</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="impact-number"><?php echo number_format($total_receivers); ?></div>
                    <div class="impact-label">Partner NGOs</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== HOW IT WORKS ===== -->
<section class="py-5" style="background:#fff;">
    <div class="container">
        <div class="text-center mb-5">
            <h2>How <span style="color:var(--dtk-green);">Dastarkhwan</span> Works</h2>
            <p class="text-muted">Three simple steps to rescue food and feed communities</p>
        </div>

        <div class="row g-4">
            <!-- Step 1 -->
            <div class="col-md-4">
                <div class="dtk-card text-center h-100">
                    <div style="font-size:3rem; margin-bottom:1rem;">🏪</div>
                    <div style="background:var(--dtk-green); color:#fff; border-radius:50%;
                                width:32px; height:32px; display:flex; align-items:center;
                                justify-content:center; margin:0 auto 1rem; font-weight:700;">1</div>
                    <h5>Donor Posts Food</h5>
                    <p class="text-muted small">
                        A restaurant or wedding hall logs in and posts surplus food —
                        title, quantity, pickup location, and expiry time.
                    </p>
                </div>
            </div>

            <!-- Step 2 -->
            <div class="col-md-4">
                <div class="dtk-card text-center h-100">
                    <div style="font-size:3rem; margin-bottom:1rem;">🤝</div>
                    <div style="background:var(--dtk-orange); color:#fff; border-radius:50%;
                                width:32px; height:32px; display:flex; align-items:center;
                                justify-content:center; margin:0 auto 1rem; font-weight:700;">2</div>
                    <h5>NGO Claims &amp; Picks Up</h5>
                    <p class="text-muted small">
                        A verified NGO sees the listing, claims it, and drives to the donor.
                        An OTP confirms the handover — no paperwork needed.
                    </p>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="col-md-4">
                <div class="dtk-card text-center h-100">
                    <div style="font-size:3rem; margin-bottom:1rem;">📸</div>
                    <div style="background:var(--dtk-green-light); color:#fff; border-radius:50%;
                                width:32px; height:32px; display:flex; align-items:center;
                                justify-content:center; margin:0 auto 1rem; font-weight:700;">3</div>
                    <h5>Proof of Delivery</h5>
                    <p class="text-muted small">
                        After distributing the food, the NGO uploads a photo as proof.
                        The meal is counted in our Live Impact Tracker.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== RECENT DELIVERIES ===== -->
<?php if ($recent && mysqli_num_rows($recent) > 0): ?>
<section class="py-5" style="background:#f8f9f4;">
    <div class="container">
        <div class="text-center mb-4">
            <h2>Recent <span style="color:var(--dtk-green);">Deliveries</span></h2>
            <p class="text-muted small">The latest meals rescued on our platform</p>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php while ($row = mysqli_fetch_assoc($recent)): ?>
                    <div class="food-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="food-title"><?php echo htmlspecialchars($row['title']); ?></div>
                            <div class="food-meta">
                                <i class="bi bi-person-fill me-1"></i><?php echo htmlspecialchars($row['donor_name']); ?>
                                &nbsp;·&nbsp;
                                <i class="bi bi-box-fill me-1"></i><?php echo $row['quantity']; ?> servings
                            </div>
                        </div>
                        <span class="status-badge badge-delivered">Delivered ✓</span>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== CALL TO ACTION ===== -->
<?php if (!isset($_SESSION['user_id'])): ?>
<section class="py-5 text-center" style="background:linear-gradient(135deg, var(--dtk-green) 0%, #1b4332 100%); color:#fff;">
    <div class="container">
        <h2 class="mb-3">Ready to Make a Difference?</h2>
        <p class="mb-4" style="opacity:0.9; font-size:1.05rem;">
            Join Dastarkhwan today. Whether you have food to give or communities to feed —
            there's a place for you here.
        </p>
        <a href="auth/register.php" class="dtk-btn-primary px-5 py-3" style="font-size:1.05rem;">
            Get Started — It's Free
        </a>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>