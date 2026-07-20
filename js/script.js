// Interactive behaviors for CraveBites Online Food Ordering System

document.addEventListener('DOMContentLoaded', function () {
    console.log("CraveBites loaded.");
    initTooltips();
    initTimeline();
});

/**
 * Initialize Bootstrap Tooltips if available
 */
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    if (typeof bootstrap !== 'undefined') {
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
}

/**
 * Validates Registration Form inputs before submission
 */
function validateRegisterForm(event) {
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const phone = document.getElementById('phone').value.trim();

    let isValid = true;

    // Clear previous invalid states
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

    if (username.length < 3) {
        document.getElementById('username').classList.add('is-invalid');
        isValid = false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        document.getElementById('email').classList.add('is-invalid');
        isValid = false;
    }

    if (password.length < 6) {
        document.getElementById('password').classList.add('is-invalid');
        isValid = false;
    }

    if (password !== confirmPassword) {
        document.getElementById('confirm_password').classList.add('is-invalid');
        isValid = false;
    }

    // Phone must contain digits and length >= 10
    const phoneDigits = phone.replace(/\D/g, '');
    if (phoneDigits.length < 10) {
        document.getElementById('phone').classList.add('is-invalid');
        isValid = false;
    }

    if (!isValid) {
        event.preventDefault();
        event.stopPropagation();
        return false;
    }

    return true;
}

/**
 * Validates Login Form inputs before submission
 */
function validateLoginForm(event) {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    let isValid = true;
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        document.getElementById('email').classList.add('is-invalid');
        isValid = false;
    }

    if (password.length === 0) {
        document.getElementById('password').classList.add('is-invalid');
        isValid = false;
    }

    if (!isValid) {
        event.preventDefault();
        event.stopPropagation();
        return false;
    }
    return true;
}

/**
 * Updates shopping cart quantity dynamically via AJAX (fetch)
 */
function updateCartQuantity(menuId, change) {
    const input = document.getElementById('qty-' + menuId);
    if (!input) return;

    let currentQty = parseInt(input.value);
    let newQty = currentQty + change;

    if (newQty < 1) return;

    input.value = newQty;

    fetch('update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `menu_id=${menuId}&quantity=${newQty}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update item subtotal
                const subtotalEl = document.getElementById('subtotal-' + menuId);
                if (subtotalEl) {
                    subtotalEl.innerText = '$' + data.item_subtotal.toFixed(2);//  <!-- $ to RS-->
                }
                // Update total price
                const totalEl = document.getElementById('cart-total');
                if (totalEl) {
                    totalEl.innerText = '$' + data.cart_total.toFixed(2);//  <!-- $ to RS-->
                }
                // Update cart count in navbar
                const countEl = document.getElementById('cart-count');
                if (countEl) {
                    countEl.innerText = data.cart_count;
                }
            } else {
                console.error(data.message || 'Error updating quantity');
            }
        })
        .catch(error => console.error('Error:', error));
}

/**
 * Removes an item from the cart
 */
function removeFromCart(menuId) {
    Swal.fire({
        title: 'Remove item?',
        text: "Are you sure you want to remove this item from your cart?",
        icon: 'warning',
        showCancelButton: true,
        background: '#1c1c21',
        color: '#f8f9fa',
        confirmButtonColor: '#ff5e2c',
        cancelButtonColor: '#333339',
        confirmButtonText: 'Yes, remove it!'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `menu_id=${menuId}&action=remove`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove row from DOM
                        const row = document.getElementById('cart-row-' + menuId);
                        if (row) row.remove();

                        // If cart is empty, reload page to show empty state
                        if (data.cart_count === 0) {
                            window.location.reload();
                        } else {
                            // Update cart counters and totals
                            const totalEl = document.getElementById('cart-total');
                            if (totalEl) totalEl.innerText = '$' + data.cart_total.toFixed(2);//  <!-- $ to RS-->

                            const countEl = document.getElementById('cart-count');
                            if (countEl) countEl.innerText = data.cart_count;
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
        }
    });
}

/**
 * Animates the progress line on the track_order page
 */
function initTimeline() {
    const progressLine = document.querySelector('.timeline-progress');
    if (!progressLine) return;

    const steps = document.querySelectorAll('.timeline-step');
    let activeIndex = 0;

    steps.forEach((step, idx) => {
        if (step.classList.contains('active') || step.classList.contains('completed')) {
            activeIndex = idx;
        }
    });

    // Calculate percentage based on steps count
    const totalSteps = steps.length;
    let percentage = 0;

    if (totalSteps > 1) {
        percentage = (activeIndex / (totalSteps - 1)) * 90; // Limit within visual center
    }

    // Animate progress line width or height
    setTimeout(() => {
        if (window.innerWidth <= 576) {
            progressLine.style.height = `${(activeIndex / (totalSteps - 1)) * 80}%`;
            progressLine.style.width = '4px';
        } else {
            progressLine.style.width = `${percentage}%`;
            progressLine.style.height = '4px';
        }
    }, 300);
}
