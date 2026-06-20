<?php
include 'header.php'; // Assuming this includes session, db, and basic HTML head with Bootstrap
?>

<div class="container mt-5">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 100px; margin-top: 100px;">
    <h2 class="text-center mb-4">Contact Us </h2>

    <div class="row">
        <!-- Contact Details -->
        <div class="col-md-6 mb-4">
            <h4>Contact Information</h4>
            <p><strong>Head Office:</strong><br>
            Awash Tower, Ras Abebe Aregay St.<br>
            Addis Ababa, Ethiopia</p>
            <p><strong>Phone:</strong> +251-115-57-01-36 | 8980 (Toll-Free)</p>
            <p><strong>Email:</strong> contactcenter@awashbank.com</p>
            <p><strong>Website:</strong> <a href="https://awashbank.com/" target="_blank">awashbank.com</a></p>
        </div>

        <!-- Social Media -->
        <div class="col-md-6 mb-4">
            <h4>Follow Us</h4>
            <div class="row">
                <div class="col-3"><a href="https://www.facebook.com/bankawash" target="_blank" class="btn btn-primary btn-sm">Facebook</a></div>
                <div class="col-3"><a href="https://t.me/awash_bank_official" target="_blank" class="btn btn-info btn-sm">Telegram</a></div>
                <div class="col-3"><a href="https://www.linkedin.com/company/awash-bank-s-c/" target="_blank" class="btn btn-primary btn-sm">LinkedIn</a></div>
                <div class="col-3"><a href="https://wa.me/251115570136" target="_blank" class="btn btn-success btn-sm">WhatsApp</a></div>
                <!-- Assuming Instagram and YouTube; replace with actual if available -->
                <div class="col-3 mt-2"><a href="https://www.instagram.com/awashbankofficial/" target="_blank" class="btn btn-secondary btn-sm">Instagram</a></div>
                <div class="col-3 mt-2"><a href="https://www.youtube.com/awashbank" target="_blank" class="btn btn-danger btn-sm">YouTube</a></div>
            </div>
        </div>
    </div>

    <!-- Simple Map Embed (Optional) -->
    <div class="text-center mb-4">
        <h5>Location Map</h5>
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3940.123456789!2d38.761!3d9.030!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zOcKwMDEnNDguMSJOIDM4wrA0NSc0Mi4zIkU!5e0!3m2!1sen!2set!4v1234567890" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
    </div>

    <a href="info.php" class="btn btn-info">Back to Info</a>
    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 6px; margin-bottom: 10px;">
    <p>&copy; 2025 Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia</p>
</footer>

</body>
</html>