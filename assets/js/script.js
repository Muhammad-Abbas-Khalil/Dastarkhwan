// ============================================
//  DASTARKHWAN - Frontend JavaScript
//  File: assets/js/script.js
// ============================================

// ---------- Auto-dismiss alerts after 4 seconds ----------
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert.auto-dismiss');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.6s ease';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 600);
        }, 4000);
    });
});

// ---------- Register form validation ----------
function validateRegisterForm() {
    const name = document.getElementById('name')?.value.trim();
    const email = document.getElementById('email')?.value.trim();
    const password = document.getElementById('password')?.value;
    const phone = document.getElementById('phone')?.value.trim();

    if (!name || name.length < 3) {
        showError('Name must be at least 3 characters.'); return false;
    }
    if (!email || !email.includes('@')) {
        showError('Please enter a valid email address.'); return false;
    }
    if (!password || password.length < 6) {
        showError('Password must be at least 6 characters.'); return false;
    }
    if (!phone || phone.length < 10) {
        showError('Please enter a valid phone number.'); return false;
    }
    return true;
}

// ---------- Login form validation ----------
function validateLoginForm() {
    const email = document.getElementById('email')?.value.trim();
    const password = document.getElementById('password')?.value;

    if (!email || !email.includes('@')) {
        showError('Please enter a valid email address.'); return false;
    }
    if (!password) {
        showError('Please enter your password.'); return false;
    }
    return true;
}

// ---------- Post Food form validation ----------
function validatePostFoodForm() {
    const title = document.getElementById('title')?.value.trim();
    const quantity = document.getElementById('quantity')?.value;
    const location = document.getElementById('location')?.value.trim();
    const expiry = document.getElementById('expiry_time')?.value;

    if (!title || title.length < 3) {
        showError('Please enter a food title (e.g. "20kg Biryani").'); return false;
    }
    if (!quantity || quantity < 1) {
        showError('Quantity must be at least 1.'); return false;
    }
    if (!location || location.length < 5) {
        showError('Please enter a pickup location.'); return false;
    }
    if (!expiry) {
        showError('Please set an expiry time.'); return false;
    }

    // Expiry must be in the future
    const expiryDate = new Date(expiry);
    if (expiryDate <= new Date()) {
        showError('Expiry time must be in the future.'); return false;
    }
    return true;
}

// ---------- OTP input: numbers only ----------
function otpNumbersOnly(input) {
    input.value = input.value.replace(/[^0-9]/g, '').slice(0, 4);
}

// ---------- Helper: show a red error box ----------
function showError(message) {
    // Remove existing error
    const existing = document.getElementById('js-error-box');
    if (existing) existing.remove();

    const box = document.createElement('div');
    box.id = 'js-error-box';
    box.className = 'alert alert-danger dtk-alert auto-dismiss mt-3';
    box.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + message;

    // Insert before the submit button or at top of form
    const form = document.querySelector('form');
    if (form) form.prepend(box);
}

// ---------- Confirm before claiming food ----------
function confirmClaim(foodTitle) {
    return confirm('Claim "' + foodTitle + '"?\n\nYou will receive an OTP to hand over at pickup.');
}

// ---------- Confirm before admin approve/reject ----------
function confirmAction(action, userName) {
    return confirm(action + ' user "' + userName + '"?');
}