// public/js/payments.js
function payRent(invoiceId) {
    if (confirm('Are you sure you want to pay this rent invoice?')) {
        // Show loading state
        const button = event.target;
        const originalText = button.innerHTML;
        button.innerHTML = 'Processing...';
        button.disabled = true;

        // Simulate STK Push (in real app, this would call your PHP backend)
        setTimeout(() => {
            // Mock successful payment
            alert('STK Push sent to your phone! Please enter your M-Pesa PIN to complete payment.');
            
            // Simulate payment confirmation
            simulatePaymentConfirmation(invoiceId);
            
            // Reset button
            button.innerHTML = originalText;
            button.disabled = false;
        }, 2000);
    }
}

function simulatePaymentConfirmation(invoiceId) {
    // In real app, this would be handled by M-Pesa callback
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
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Payment processing error. Please try again.');
    });
}