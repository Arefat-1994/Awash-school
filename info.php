<?php
include 'header.php'; // Assuming this includes session, db, and basic HTML head with Bootstrap
?>

<div class="container mt-5">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 50px; margin-top: 50px;">
    <h2 class="text-center mb-4">Awash Bank School Management System - Information </h2>

    <!-- About the System -->
    <section class="mb-5">
        <h3>About the Awash Bank School Management System</h3>
        <p>The Awash Bank School Management System is a secure, user-friendly digital platform designed to simplify school fee payments and management for students, parents, and school administrators. Integrated with Awash Bank's robust banking infrastructure, it enables seamless registration, fee selection, and instant payments via mobile banking, online portals, or branches. Key features include:</p>
        <ul>
            <li>Easy student registration with photo upload and account generation.</li>
            <li>Real-time payment receipts with QR codes for verification.</li>
            <li>Admin approval workflow for secure processing.</li>
            <li>Support for multiple fee types (e.g., registration, monthly, yearly).</li>
            <li>Integration with school accounts for direct transfers.</li>
        </ul>
        <p>This system ensures transparency, reduces administrative burdens, and promotes financial inclusion for educational institutions across Ethiopia.</p>
    </section>

    <!-- About Awash Bank -->
    <section class="mb-5">
        <h3>About Awash Bank</h3>
        <p>Awash Bank S.C., established on November 10, 1994, is Ethiopia's pioneering private commercial bank and a cornerstone of the nation's financial sector. As the first private bank post-socialist era, it has grown to over 500 branches, serving millions with innovative products like mobile banking (AwashBirr), Sharia-compliant services, diaspora remittances, and specialized accounts for students, women, and elders. With a commitment to "Nurturing Like The River," Awash Bank supports economic development through SME financing, international trade, and digital transformation. In 2024/25, it achieved a record pre-tax profit of over 22 billion Birr, reflecting its resilience amid economic reforms.</p>
        <p><a href="https://awashbank.com/" target="_blank" class="btn btn-primary">Visit Official Website</a></p>
    </section>

    <!-- Recent News -->
    <section class="mb-5">
        <h3>Recent News</h3>
        <div class="row">
            <div class="col-md-6 mb-3">
                <h5>July 2025: Record Profit of 22 Billion Birr</h5>
                <p>Awash Bank reports a 113% increase in pre-tax profit for FY 2024/25, the highest in its history, driven by digital expansion and new branches.</p>
                <a href="https://www.addisinsight.net/2025/07/02/awash-bank-posts-record-22-billion-birr-annual-profit-signaling-strength-amid-economic-reforms/" target="_blank">Read More</a>
            </div>
            <div class="col-md-6 mb-3">
                <h5>July 2025: Investment Banking Subsidiary Launch</h5>
                <p>Awash Bank announces a new subsidiary with 200 million Birr capital to tap into Ethiopia's emerging capital market.</p>
                <a href="https://addisfortune.news/awash-bank-stakes-claim-in-budding-capital-market-with-investment-banking-arm/" target="_blank">Read More</a>
            </div>
            <div class="col-md-6 mb-3">
                <h5>July 2025: 77% Digital Services Milestone</h5>
                <p>The bank achieves 77% digital service delivery and opens 52 new branches nationwide.</p>
                <a href="https://www.facebook.com/bankawash/posts/1634406394062353" target="_blank">Read More</a>
            </div>
        </div>
    </section>

    <!-- Annual Reports -->
    <section class="mb-5">
        <h3>Annual Reports</h3>
        <p>Access Awash Bank's financial reports and performance highlights:</p>
        <ul>
            <li><a href="https://awashbank.com/annual-report-2/" target="_blank">Latest Annual Report (2024/25)</a></li>
            <li><a href="https://nbe.gov.et/publications-statistics/statistics/annual-report/" target="_blank">Related National Bank Reports</a></li>
        </ul>
    </section>

    <a href="contact.php" class="btn btn-info">Contact Us</a>
    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
</div>

<div class="footer" style="text-align:center; padding:10px; background:#005baa; color:white; margin-top:40px; border-radius:5px;">
    <img src="logo awash.png" alt="Awash Bank Logo" style="width: 20px; margin-top: 20px;">
    © <span id="year"></span> Awash Bank S.C. All rights reserved. | Addis Ababa, Ethiopia 
    <br>
    <span id="datetime"></span>
</div>

<script>
// Display current year
document.getElementById("year").textContent = new Date().getFullYear();

// Display live date and time
function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', year: 'numeric', month: 'long', 
        day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit'
    };
    document.getElementById("datetime").textContent = now.toLocaleString('en-US', options);
}
setInterval(updateDateTime, 1000);
updateDateTime();
</script>


</body>
</html>