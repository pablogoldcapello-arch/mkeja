// public/js/tenant.js
// Modal functionality
function toggleModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.toggle('show');
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
});

// Payment functionality
function payInvoice(invoiceId) {
    if (confirm('Are you sure you want to pay this invoice?')) {
        // Show loading state
        const buttons = document.querySelectorAll(`button[onclick="payInvoice(${invoiceId})"]`);
        buttons.forEach(button => {
            const originalText = button.innerHTML;
            button.innerHTML = 'Processing...';
            button.disabled = true;
        });

        // Simulate STK Push payment
        simulateSTKPayment(invoiceId);
    }
}

function simulateSTKPayment(invoiceId) {
    // In a real app, this would call your backend to initiate STK Push
    setTimeout(() => {
        alert('STK Push sent to your phone! Please enter your M-Pesa PIN to complete payment.');
        
        // Simulate payment confirmation
        confirmPayment(invoiceId);
    }, 2000);
}

function confirmPayment(invoiceId) {
    fetch('../api/confirm_payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            invoice_id: invoiceId,
            transaction_ref: 'MPE' + Date.now(),
            status: 'completed'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Payment completed successfully! Receipt has been generated.');
            location.reload();
        } else {
            alert('Payment failed: ' + data.message);
            // Reset buttons
            const buttons = document.querySelectorAll(`button[onclick="payInvoice(${invoiceId})"]`);
            buttons.forEach(button => {
                button.innerHTML = 'Pay';
                button.disabled = false;
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Payment processing error. Please try again.');
        // Reset buttons
        const buttons = document.querySelectorAll(`button[onclick="payInvoice(${invoiceId})"]`);
        buttons.forEach(button => {
            button.innerHTML = 'Pay';
            button.disabled = false;
        });
    });
}

// Receipt functionality
function printReceipt() {
    window.print();
}

function downloadReceipt(paymentId) {
    // In a real app, this would generate a PDF receipt
    window.open(`generate_receipt.php?payment_id=${paymentId}`, '_blank');
}

function downloadAllReceipts() {
    alert('All receipts would be downloaded as a ZIP file in a real application.');
}

function exportReceipts() {
    alert('Receipts would be exported to Excel in a real application.');
}

// Profile functionality
function exportMyData() {
    if (confirm('This will export all your personal data and payment history. Continue?')) {
        // Show loading state
        const button = event.target;
        const originalText = button.innerHTML;
        button.innerHTML = 'Exporting...';
        button.disabled = true;

        setTimeout(() => {
            alert('Your data export has been initiated. You will receive an email with the download link.');
            button.innerHTML = originalText;
            button.disabled = false;
        }, 2000);
    }
}

function requestAccountDeletion() {
    if (confirm('Are you sure you want to request account deletion? This action cannot be undone.')) {
        const button = event.target;
        const originalText = button.innerHTML;
        button.innerHTML = 'Submitting...';
        button.disabled = true;

        setTimeout(() => {
            alert('Account deletion request has been submitted. Our team will contact you shortly.');
            button.innerHTML = originalText;
            button.disabled = false;
        }, 2000);
    }
}

// Password strength indicator
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('new_password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function(e) {
            const password = e.target.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrength(strength);
        });
    }
});

function checkPasswordStrength(password) {
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
    if (password.match(/\d/)) strength++;
    if (password.match(/[^a-zA-Z\d]/)) strength++;
    return strength;
}

function updatePasswordStrength(strength) {
    let indicator = document.getElementById('passwordStrength');
    if (!indicator) {
        const group = document.querySelector('#new_password').parentElement;
        indicator = document.createElement('div');
        indicator.id = 'passwordStrength';
        indicator.className = 'password-strength';
        indicator.style.fontSize = '0.875rem';
        indicator.style.marginTop = '5px';
        indicator.style.fontWeight = '600';
        group.appendChild(indicator);
    }
    
    const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
    const colors = ['#ef4444', '#f59e0b', '#eab308', '#84cc16', '#22c55e'];
    
    indicator.textContent = `Password Strength: ${texts[strength]}`;
    indicator.style.color = colors[strength];
}

// Filter functionality
function filterInvoices() {
    const statusFilter = document.getElementById('statusFilter').value;
    const rows = document.querySelectorAll('#invoicesTable tbody tr');
    
    rows.forEach(row => {
        if (!statusFilter || row.getAttribute('data-status') === statusFilter) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function filterPayments() {
    const statusFilter = document.getElementById('statusFilter').value;
    const dateFilter = document.getElementById('dateFilter').value;
    const rows = document.querySelectorAll('#paymentsTable tbody tr');
    const today = new Date();
    
    rows.forEach(row => {
        const status = row.getAttribute('data-status');
        const paymentDate = new Date(row.getAttribute('data-date'));
        
        let dateMatch = true;
        if (dateFilter === 'month') {
            const oneMonthAgo = new Date();
            oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1);
            dateMatch = paymentDate >= oneMonthAgo;
        } else if (dateFilter === 'quarter') {
            const threeMonthsAgo = new Date();
            threeMonthsAgo.setMonth(threeMonthsAgo.getMonth() - 3);
            dateMatch = paymentDate >= threeMonthsAgo;
        } else if (dateFilter === 'year') {
            const oneYearAgo = new Date();
            oneYearAgo.setFullYear(oneYearAgo.getFullYear() - 1);
            dateMatch = paymentDate >= oneYearAgo;
        }
        
        const statusMatch = !statusFilter || status === statusFilter;
        
        if (statusMatch && dateMatch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}