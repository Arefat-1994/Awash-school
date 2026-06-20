<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & Support - Awash Bank</title>
    <style>
        :root {
            --primary-color: #005baa;
            --secondary-color: #e6f2ff;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(-45deg, #005baa, #003f7f, #ff6b35, #28a745);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .header {
            background: var(--primary-color);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header img {
            width: 80px;
            height: 80px;
            background: white;
            padding: 10px;
            border-radius: 50%;
            margin-bottom: 15px;
        }

        .nav {
            background: #f8f9fa;
            padding: 15px 30px;
            border-bottom: 1px solid #dee2e6;
        }

        .nav a {
            color: var(--primary-color);
            text-decoration: none;
            margin-right: 20px;
            font-weight: 600;
        }

        .content {
            padding: 40px;
        }

        .faq-section, .contact-section, .quick-links {
            margin-bottom: 40px;
        }

        h2 {
            color: var(--primary-color);
            margin-bottom: 20px;
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
        }

        .faq-item {
            margin-bottom: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow: hidden;
        }

        .faq-question {
            background: #f8f9fa;
            padding: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-answer {
            padding: 15px;
            background: white;
            display: none;
        }

        .contact-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .contact-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border-left: 4px solid var(--primary-color);
        }

        .contact-card h3 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .quick-links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .quick-link {
            background: var(--secondary-color);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            color: var(--primary-color);
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .quick-link:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="logo awash.png" alt="Awash Bank Logo">
            <h1>Help & Support Center</h1>
            <p>Awash Bank Student Portal</p>
        </div>

        <div class="nav">
            <a href="login.php">← Back to Login</a>
            <a href="#faq">FAQs</a>
            <a href="#contact">Contact</a>
            <a href="#links">Quick Links</a>
        </div>

        <div class="content">
            <!-- FAQ Section -->
            <div class="faq-section" id="faq">
                <h2>Frequently Asked Questions</h2>
                
                <div class="faq-item">
                    <div class="faq-question">
                        How do I reset my password?
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        Click on "Forgot Password" on the login page. Enter your email to receive a 6-digit OTP code. Verify the OTP and set your new password.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        I didn't receive the OTP code. What should I do?
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        Check your spam folder. If you still don't see it, wait 2 minutes and try again. Ensure you're using the email address you registered with.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        How long is the OTP valid?
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        The OTP code is valid for 10 minutes. After that, you'll need to request a new one.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        Can I change my registered email address?
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        Email changes must be processed through the bank administration. Please visit your branch or contact customer support.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        What if I forget both my password and email?
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        Please visit your bank branch with your identification documents to verify your identity and recover your account access.
                    </div>
                </div>
            </div>

            <!-- Contact Section -->
            <div class="contact-section" id="contact">
                <h2>Contact Support</h2>
                <p>If you need further assistance, please contact us through any of the following methods:</p>
                
                <div class="contact-methods">
                    <div class="contact-card">
                        <h3>📞 Phone Support</h3>
                        <p>+251 11 551 3053</p>
                        <p>+251 11 551 3054</p>
                        <small>Mon-Fri: 8:00 AM - 5:00 PM</small>
                    </div>
                    
                    <div class="contact-card">
                        <h3>✉️ Email Support</h3>
                        <p>studentsupport@awashbank.com</p>
                        <p>helpdesk@awashbank.com</p>
                        <small>Response within 24 hours</small>
                    </div>
                    
                    <div class="contact-card">
                        <h3>🏢 Branch Visit</h3>
                        <p>Visit your nearest Awash Bank branch</p>
                        <p>Bring your student ID and account details</p>
                        <small>Find branches on our website</small>
                    </div>
                    
                    <div class="contact-card">
                        <h3>💬 Live Chat</h3>
                        <p>Available on our website</p>
                        <p>Mon-Fri: 8:30 AM - 4:30 PM</p>
                        <small>Quick responses</small>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="quick-links" id="links">
                <h2>Quick Links</h2>
                <div class="quick-links-grid">
                    <a href="login.php" class="quick-link">Student Login</a>
                    <a href="forgot_password.php" class="quick-link">Password Reset</a>
                    <a href="register.php" class="quick-link">New Registration</a>
                    <a href="https://awashbank.com" class="quick-link" target="_blank">Main Website</a>
                    <a href="https://awashbank.com/branches" class="quick-link" target="_blank">Branch Locator</a>
                    <a href="https://awashbank.com/contact" class="quick-link" target="_blank">Contact Us</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // FAQ toggle functionality
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const answer = question.nextElementSibling;
                const isVisible = answer.style.display === 'block';
                
                // Close all answers
                document.querySelectorAll('.faq-answer').forEach(ans => {
                    ans.style.display = 'none';
                });
                
                // Update all icons
                document.querySelectorAll('.faq-question span').forEach(span => {
                    span.textContent = '+';
                });
                
                // Toggle current answer
                if (!isVisible) {
                    answer.style.display = 'block';
                    question.querySelector('span').textContent = '−';
                }
            });
        });

        // Smooth scroll for navigation
        document.querySelectorAll('.nav a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>