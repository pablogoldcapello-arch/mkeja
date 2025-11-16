// public/js/landlord.js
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

// Send reminders to all tenants
function sendReminderToAll() {
    if (confirm('Send payment reminders to all tenants with pending invoices?')) {
        // Show loading state
        const button = event.target;
        const originalText = button.innerHTML;
        button.innerHTML = 'Sending...';
        button.disabled = true;

        // Simulate API call
        setTimeout(() => {
            alert('Reminders sent successfully to all tenants!');
            button.innerHTML = originalText;
            button.disabled = false;
        }, 2000);
    }
}

// Export functionality
function exportReports() {
    alert('Export functionality would generate Excel/PDF reports in a real application.');
}

// Generate receipt
function generateReceipt(paymentId) {
    // In a real app, this would generate a PDF receipt
    window.open(`receipt.php?payment_id=${paymentId}`, '_blank');
}

// Initialize date filters
document.addEventListener('DOMContentLoaded', function() {
    // Set today's date as default for date inputs
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (!input.value) {
            input.valueAsDate = new Date();
        }
    });
});

// Chart data simulation (for demo purposes)
function initializeCharts() {
    // In a real app, you would use Chart.js or similar
    console.log('Charts would be initialized here with real data');
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', initializeCharts);