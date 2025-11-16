// public/js/manager.js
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

// Auto-generate invoices function
function autoGenerateInvoices() {
    if (confirm('This will generate invoices for all occupied units for the next month. Continue?')) {
        fetch('../cron/generate_invoices.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Invoices generated successfully! ' + data.message);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to generate invoices.');
            });
    }
}

// Send reminders function
function sendReminders() {
    if (confirm('Send reminder messages to tenants with pending invoices?')) {
        fetch('../cron/send_reminders.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Reminders sent successfully! ' + data.message);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to send reminders.');
            });
    }
}

// Calculate arrears scores
function calculateArrearsScores() {
    if (confirm('Calculate arrears scores for all tenants? This runs monthly.')) {
        fetch('../cron/calculate_scores.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Arrears scores calculated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to calculate scores.');
            });
    }
}