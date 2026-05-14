<?php
// ============================================
//  DASTARKHWAN - User Registration
//  File: auth/register.php
//  Supports: Donor, NGO Receiver, Individual Receiver
// ============================================
session_start();
require_once '../includes/db_connect.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: /dastarkhwan/index.php');
    exit;
}

$errors  = [];
$success = '';

// ---------- Handle form submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name          = trim($_POST['name']          ?? '');
    $email         = trim($_POST['email']         ?? '');
    $phone         = trim($_POST['phone']         ?? '');
    $password      = $_POST['password']           ?? '';
    $confirm       = $_POST['confirm']            ?? '';
    $role          = $_POST['role']               ?? '';
    $receiver_type = $_POST['receiver_type']      ?? '';
    $org_name      = trim($_POST['org_name']      ?? '');
    $org_address   = trim($_POST['org_address']   ?? '');
    $reg_number    = trim($_POST['reg_number']    ?? '');
    $cnic_number   = trim($_POST['cnic_number']   ?? '');

    // --- Basic Validation ---
    if (strlen($name) < 3)            $errors[] = 'Name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($phone) < 10)          $errors[] = 'Phone number must be at least 10 digits.';
    if (strlen($password) < 6)        $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)        $errors[] = 'Passwords do not match.';
    if (!in_array($role, ['donor', 'receiver'])) $errors[] = 'Please select a valid role.';

    // --- Receiver-specific Validation ---
    if ($role === 'receiver') {
        if (!in_array($receiver_type, ['ngo', 'individual'])) {
            $errors[] = 'Please select your receiver type (NGO or Individual).';
        }

        if ($receiver_type === 'ngo') {
            if (strlen($org_name) < 3)     $errors[] = 'Organization name must be at least 3 characters.';
            if (strlen($org_address) < 5)  $errors[] = 'Organization address must be at least 5 characters.';
            if (strlen($reg_number) < 3)   $errors[] = 'Registration/license number is required.';
        }

        if ($receiver_type === 'individual') {
            if (strlen($cnic_number) < 13) $errors[] = 'CNIC number must be 13 digits (e.g. 1730112345671).';
        }

        // Document upload validation
        if (!isset($_FILES['verification_doc']) || $_FILES['verification_doc']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = ($receiver_type === 'ngo')
                ? 'Please upload your NGO registration certificate.'
                : 'Please upload a photo of your CNIC.';
        } else {
            $file     = $_FILES['verification_doc'];
            $max_size = 5 * 1024 * 1024; // 5MB
            $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mime     = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, $allowed)) {
                $errors[] = 'Document must be JPG, PNG, WebP, or PDF (max 5 MB).';
            } elseif ($file['size'] > $max_size) {
                $errors[] = 'Document file must be under 5 MB.';
            }
        }
    }

    // --- Check duplicate email ---
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = 'This email is already registered.';
        }
        mysqli_stmt_close($stmt);
    }

    // --- Upload document (if receiver) ---
    $doc_filename = null;
    if (empty($errors) && $role === 'receiver') {
        $ext          = pathinfo($_FILES['verification_doc']['name'], PATHINFO_EXTENSION);
        $doc_filename = 'doc_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $upload_dir   = __DIR__ . '/../assets/uploads/docs/';
        $dest         = $upload_dir . $doc_filename;

        // Create docs directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        if (!move_uploaded_file($_FILES['verification_doc']['tmp_name'], $dest)) {
            $errors[] = 'Failed to save document. Please try again.';
            $doc_filename = null;
        }
    }

    // --- Insert user ---
    if (empty($errors)) {
        $hashed      = password_hash($password, PASSWORD_DEFAULT);
        // Donors are auto-verified, receivers need admin approval
        $is_verified = ($role === 'donor') ? 1 : 0;

        // Set NULL for non-receiver fields
        $rt  = ($role === 'receiver') ? $receiver_type : null;
        $on  = ($receiver_type === 'ngo') ? $org_name    : null;
        $oa  = ($receiver_type === 'ngo') ? $org_address : null;
        $rn  = ($receiver_type === 'ngo') ? $reg_number  : null;
        $cn  = ($receiver_type === 'individual') ? $cnic_number : null;
        $doc = $doc_filename;

        $stmt = mysqli_prepare($conn,
            "INSERT INTO users (name, email, password, role, phone, is_verified,
                                receiver_type, org_name, org_address, reg_number, cnic_number, verification_doc)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'sssssissssss',
            $name, $email, $hashed, $role, $phone, $is_verified,
            $rt, $on, $oa, $rn, $cn, $doc
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = 'Registration successful!';
            if ($role === 'receiver') {
                $success .= ' Your documents have been submitted for admin verification. You will be notified once approved.';
            } else {
                $success .= ' You can now log in.';
            }
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
        mysqli_stmt_close($stmt);
    }
}

include '../includes/header.php';
?>

<!-- ===== REGISTRATION PAGE ===== -->
<section class="dtk-auth-page">
    <div class="container">
        <div class="dtk-form-card" style="max-width:560px;">

            <div class="text-center mb-4">
                <div style="font-size:2.5rem;">🤝</div>
                <h3 style="color:var(--dtk-green);">Join Dastarkhwan</h3>
                <p class="text-muted small">Create your account to start rescuing food</p>
            </div>

            <!-- Errors -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger dtk-alert auto-dismiss">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo implode('<br>', $errors); ?>
                </div>
            <?php endif; ?>

            <!-- Success -->
            <?php if ($success): ?>
                <div class="alert alert-success dtk-alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $success; ?>
                    <div class="mt-2">
                        <a href="login.php" class="dtk-btn-primary btn-sm">Go to Login</a>
                    </div>
                </div>
            <?php else: ?>

            <!-- Registration Form -->
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateRegisterForm()">

                <div class="mb-3">
                    <label for="name" class="form-label">
                        <i class="bi bi-person me-1"></i>Full Name
                    </label>
                    <input type="text" class="form-control" id="name" name="name"
                           placeholder="e.g. Ahmed Khan"
                           value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="bi bi-envelope me-1"></i>Email Address
                    </label>
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">
                        <i class="bi bi-telephone me-1"></i>Phone Number
                    </label>
                    <input type="text" class="form-control" id="phone" name="phone"
                           placeholder="03001234567"
                           value="<?php echo htmlspecialchars($phone ?? ''); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="role" class="form-label">
                        <i class="bi bi-people me-1"></i>I am a...
                    </label>
                    <select class="form-select" id="role" name="role" required onchange="toggleReceiverFields()">
                        <option value="" disabled selected>Select your role</option>
                        <option value="donor"    <?php echo (($role ?? '') === 'donor')    ? 'selected' : ''; ?>>
                            🏪 Donor (Restaurant / Wedding Hall)
                        </option>
                        <option value="receiver" <?php echo (($role ?? '') === 'receiver') ? 'selected' : ''; ?>>
                            📥 Receiver (NGO / Individual)
                        </option>
                    </select>
                </div>

                <!-- ===== RECEIVER TYPE SELECTION (hidden by default) ===== -->
                <div id="receiver-fields" style="display:none;">

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="bi bi-shield-check me-1"></i>Receiver Type
                        </label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="receiver_type" id="type_ngo"
                                       value="ngo" <?php echo (($receiver_type ?? '') === 'ngo') ? 'checked' : ''; ?>
                                       onchange="toggleReceiverSubFields()">
                                <label class="btn btn-outline-success w-100 py-3" for="type_ngo">
                                    <i class="bi bi-building d-block" style="font-size:1.5rem;"></i>
                                    <strong>NGO / Shelter</strong>
                                    <small class="d-block text-muted mt-1">Organization</small>
                                </label>
                            </div>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="receiver_type" id="type_individual"
                                       value="individual" <?php echo (($receiver_type ?? '') === 'individual') ? 'checked' : ''; ?>
                                       onchange="toggleReceiverSubFields()">
                                <label class="btn btn-outline-primary w-100 py-3" for="type_individual">
                                    <i class="bi bi-person-badge d-block" style="font-size:1.5rem;"></i>
                                    <strong>Individual</strong>
                                    <small class="d-block text-muted mt-1">Personal need</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- NGO Fields -->
                    <div id="ngo-fields" style="display:none;">
                        <div class="p-3 mb-3" style="background:#f0fdf4; border-radius:10px; border:1px solid #bbf7d0;">
                            <small class="text-muted d-block mb-2">
                                <i class="bi bi-info-circle me-1"></i>NGO / Organization Details
                            </small>

                            <div class="mb-2">
                                <label for="org_name" class="form-label small">Organization Name</label>
                                <input type="text" class="form-control" id="org_name" name="org_name"
                                       placeholder="e.g. Al-Khidmat Foundation"
                                       value="<?php echo htmlspecialchars($org_name ?? ''); ?>">
                            </div>

                            <div class="mb-2">
                                <label for="org_address" class="form-label small">Organization Address</label>
                                <input type="text" class="form-control" id="org_address" name="org_address"
                                       placeholder="e.g. Office 12, GT Road, Peshawar"
                                       value="<?php echo htmlspecialchars($org_address ?? ''); ?>">
                            </div>

                            <div class="mb-2">
                                <label for="reg_number" class="form-label small">Registration / License Number</label>
                                <input type="text" class="form-control" id="reg_number" name="reg_number"
                                       placeholder="e.g. NGO-REG-2024-1234"
                                       value="<?php echo htmlspecialchars($reg_number ?? ''); ?>">
                            </div>

                        </div>
                    </div>

                    <!-- Individual Fields -->
                    <div id="individual-fields" style="display:none;">
                        <div class="p-3 mb-3" style="background:#eff6ff; border-radius:10px; border:1px solid #bfdbfe;">
                            <small class="text-muted d-block mb-2">
                                <i class="bi bi-info-circle me-1"></i>Identity Verification
                            </small>

                            <div class="mb-2">
                                <label for="cnic_number" class="form-label small">CNIC Number (13 digits)</label>
                                <input type="text" class="form-control" id="cnic_number" name="cnic_number"
                                       placeholder="e.g. 1730112345671" maxlength="13"
                                       value="<?php echo htmlspecialchars($cnic_number ?? ''); ?>">
                            </div>
                        </div>

                        <div class="alert alert-info small py-2 px-3">
                            <i class="bi bi-info-circle me-1"></i>
                            As an individual, you can claim up to <strong>2 food listings</strong> at a time.
                        </div>
                    </div>

                    <!-- Shared file upload (shown for both types) -->
                    <div id="doc-upload-field" style="display:none;">
                        <div class="mb-3">
                            <label for="verification_doc" class="form-label">
                                <i class="bi bi-file-earmark-arrow-up me-1"></i>
                                <span id="doc-upload-label">Upload Verification Document</span>
                            </label>
                            <input type="file" class="form-control" id="verification_doc"
                                   name="verification_doc" accept="image/*,.pdf">
                            <small class="text-muted" id="doc-upload-hint">JPG, PNG, or PDF — max 5 MB</small>
                        </div>
                    </div>

                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="bi bi-lock me-1"></i>Password
                    </label>
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Minimum 6 characters" required>
                </div>

                <div class="mb-4">
                    <label for="confirm" class="form-label">
                        <i class="bi bi-lock-fill me-1"></i>Confirm Password
                    </label>
                    <input type="password" class="form-control" id="confirm" name="confirm"
                           placeholder="Re-enter password" required>
                </div>

                <button type="submit" class="dtk-btn-primary w-100 py-2" style="font-size:1rem;">
                    <i class="bi bi-check-circle me-2"></i>Create Account
                </button>
            </form>

            <div class="auth-divider">or</div>
            <p class="text-center mb-0">
                Already have an account?
                <a href="login.php" style="color:var(--dtk-green); font-weight:600;">Log In</a>
            </p>

            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Inline JS for toggling receiver fields -->
<script>
function toggleReceiverFields() {
    const role = document.getElementById('role').value;
    const rf   = document.getElementById('receiver-fields');
    rf.style.display = (role === 'receiver') ? 'block' : 'none';

    if (role !== 'receiver') {
        document.getElementById('ngo-fields').style.display = 'none';
        document.getElementById('individual-fields').style.display = 'none';
        document.getElementById('doc-upload-field').style.display = 'none';
        document.querySelectorAll('input[name="receiver_type"]').forEach(r => r.checked = false);
    }
}

function toggleReceiverSubFields() {
    const type = document.querySelector('input[name="receiver_type"]:checked')?.value;
    document.getElementById('ngo-fields').style.display        = (type === 'ngo')        ? 'block' : 'none';
    document.getElementById('individual-fields').style.display = (type === 'individual') ? 'block' : 'none';

    // Show the shared upload field and update its label
    const uploadField = document.getElementById('doc-upload-field');
    const label       = document.getElementById('doc-upload-label');
    const hint        = document.getElementById('doc-upload-hint');

    if (type === 'ngo') {
        uploadField.style.display = 'block';
        label.textContent = 'Upload NGO Registration Certificate';
        hint.textContent  = 'JPG, PNG, or PDF — max 5 MB';
    } else if (type === 'individual') {
        uploadField.style.display = 'block';
        label.textContent = 'Upload CNIC Photo';
        hint.textContent  = 'Front of CNIC — JPG, PNG, or PDF — max 5 MB';
    } else {
        uploadField.style.display = 'none';
    }
}

// On page load, restore state if form was submitted with errors
document.addEventListener('DOMContentLoaded', function() {
    toggleReceiverFields();
    toggleReceiverSubFields();
});
</script>

<?php include '../includes/footer.php'; ?>
