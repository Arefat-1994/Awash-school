<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Awash Bank School - School Fees Management System</title>
    <style>
        :root {
            --primary-color: #005baa;
            --secondary-color: #003f7f;
            --accent-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px); /* Added for Safari compatibility */
            padding: 1rem 2rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }
        
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logo img {
            width: 50px;
            height: 50px;
        }
        
        .logo-text h1 {
            color: var(--primary-color);
            font-size: 1.5rem;
            margin: 0;
        }
        
        .logo-text p {
            color: var(--dark-color);
            font-size: 0.9rem;
            margin: 0;
        }
        
        .main-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 120px 2rem 2rem 2rem;
            min-height: 100vh;
        }
        
        .hero-section {
            max-width: 1200px;
            width: 100%;
            text-align: center;
            color: white;
        }
        
        .hero-title {
            font-size: 1.75rem; /* Reduced by half from 3.5rem */
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-subtitle {
            font-size: 0.75rem; /* Reduced by half from 1.5rem */
            margin-bottom: 3rem;
            opacity: 0.9;
        }
        
        /* MODIFIED: Reduced card size and two-column layout */
        .role-selection {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 2rem;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* MODIFIED: Reduced card size */
        .role-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            height: 220px; /* Fixed height for consistency */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.25);
            border-color: var(--primary-color);
        }
        
        /* MODIFIED: Smaller icon */
        .role-icon {
            font-size: 2rem;
            margin-bottom: 0.8rem;
        }
        
        /* MODIFIED: Smaller title */
        .role-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        /* MODIFIED: Smaller description with limited lines */
.role-description {
    color: var(--dark-color);
    font-size: 0.85rem;
    line-height: 1.4;
    margin-bottom: 1rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-clamp: 3;
    box-orient: vertical;
}
        .btn {
            display: inline-block;
            padding: 8px 20px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid var(--primary-color);
            font-size: 0.9rem;
        }
        
        .btn:hover {
            background: transparent;
            color: var(--primary-color);
            transform: scale(1.05);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .btn-outline:hover {
            background: white;
            color: var(--primary-color);
        }
        
        .features {
            background: white;
            padding: 5rem 2rem;
            margin-top: 2rem;
        }
        
        .features-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .feature-card {
            text-align: center;
            padding: 2rem;
        }
        
        .feature-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .footer {
            background: var(--dark-color);
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: auto;
        }
        
        /* Role-specific colors */
        .student-card { border-top: 4px solid #28a745; }
        .admin-card { border-top: 4px solid #dc3545; }
        .manager-card { border-top: 4px solid #ffc107; }
        .staff-card { border-top: 4px solid #17a2b8; }
        
        .student-card .role-icon { color: #28a745; }
        .admin-card .role-icon { color: #dc3545; }
        .manager-card .role-icon { color: #ffc107; }
        .staff-card .role-icon { color: #17a2b8; }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 1.25rem; /* Reduced by half from 2.5rem */
            }
            
            .hero-subtitle {
                font-size: 0.6rem; /* Reduced by half from 1.2rem */
            }
            
            /* MODIFIED: Single column on mobile */
            .role-selection {
                grid-template-columns: 1fr;
                max-width: 400px;
            }
            
            .nav-content {
                flex-direction: column;
                gap: 1rem;
            }
        }
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .fade-in {
            animation: fadeInUp 0.8s ease-out;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            max-width: 400px;
            width: 90%;
            text-align: center;
        }
        
        .login-options {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            justify-content: center;
        }
        
        .login-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .student-login { background: #28a745; color: white; }
        .admin-login { background: #dc3545; color: white; }
        .manager-login { background: #ffc107; color: black; }
        .staff-login { background: #17a2b8; color: white; }
        
        .login-btn:hover {
            transform: scale(1.05);
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="nav-content">
            <div class="logo">
                <img src="logo awash.png" alt="Awash Bank Logo">
                <div class="logo-text">
                    <h1>Awash Bank School Fees Management System</h1>
                    <p>Quality Education for Future Leaders</p>
                </div>
            </div>
            <div>
                <a href="#features" class="btn btn-outline">Features</a>
            </div>
        </div>
    </nav>

    <!-- Main Hero Section -->
    <div class="main-container">
        <div class="hero-section">
            <h1 class="hero-title fade-in">Welcome to Awash Bank School Fees Management System</h1>
            <p class="hero-subtitle fade-in">Comprehensive platform for students, administrators, managers, and staff</p>
            
            <!-- Role Selection Cards -->
            <div class="role-selection">
                <!-- Student Card -->
                <div class="role-card student-card fade-in" onclick="showLoginModal('student')">
                    <div class="role-icon">🎓</div>
                    <h3 class="role-title">Student Portal</h3>
                    <p class="role-description">
                        Access your courses, make payments, view grades, and manage your academic journey.
                    </p>
                    <div class="btn">Enter as Student</div>
                </div>
                
                <!-- Admin Card -->
                <div class="role-card admin-card fade-in" onclick="showLoginModal('admin')">
                    <div class="role-icon">👨‍💼</div>
                    <h3 class="role-title">Administrator</h3>
                    <p class="role-description">
                        Manage system-wide operations, approve registrations, and generate comprehensive reports.
                    </p>
                    <div class="btn">Admin Access</div>
                </div>
                
                <!-- Manager Card -->
                <div class="role-card manager-card fade-in" onclick="showLoginModal('manager')">
                    <div class="role-icon">💼</div>
                    <h3 class="role-title">Manager</h3>
                    <p class="role-description">
                        Oversee financial operations, verify payments, and manage institutional resources.
                    </p>
                    <div class="btn">Manager Portal</div>
                </div>
                
                <!-- Staff Card -->
                <div class="role-card staff-card fade-in" onclick="showLoginModal('staff')">
                    <div class="role-icon">👥</div>
                    <h3 class="role-title">Staff</h3>
                    <p class="role-description">
                        Record payments, verify student information, and handle branch registrations.
                    </p>
                    <div class="btn">Staff Access</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>Payment Management</h3>
                <p>Secure and efficient payment processing for all educational fees</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Real-time Reporting</h3>
                <p>Comprehensive analytics and reporting tools for better decision making</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔐</div>
                <h3>Secure Access</h3>
                <p>Role-based authentication ensuring data security and privacy</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Awash Bank School Fees Management System. All rights reserved.</p>
        <p>Addis Ababa, Ethiopia | Phone: +251 XXX XXX XXX</p>
    </footer>

    <!-- Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <h3 id="modalTitle">Select Login Method</h3>
            <p id="modalDescription">Choose your preferred login method</p>
            <div class="login-options" id="loginOptions">
                <!-- Options will be populated by JavaScript -->
            </div>
            <button onclick="closeModal()" style="margin-top: 1rem; padding: 8px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer;">Cancel</button>
        </div>
    </div>

   <script>
    let currentRole = '';
    
    function showLoginModal(role) {
        currentRole = role;
        const modal = document.getElementById('loginModal');
        const title = document.getElementById('modalTitle');
        const description = document.getElementById('modalDescription');
        const options = document.getElementById('loginOptions');
        
        // Set modal content based on role - ALL PAGES IN SAME FOLDER
        const roleConfig = {
            student: {
                title: 'Student Login',
                description: 'Access your student portal',
                options: [
                    { text: 'Student Login', url: 'login.php', class: 'student-login' }
                ]
            },
            admin: {
                title: 'Administrator Login',
                description: 'Access administrative functions',
                options: [
                    { text: 'Admin Login', url: 'shared_login.php', class: 'admin-login' }
                ]
            },
            manager: {
                title: 'Manager Login',
                description: 'Access management portal',
                options: [
                    { text: 'Manager Login', url: 'shared_login.php', class: 'manager-login' }
                ]
            },
            staff: {
                title: 'Staff Login',
                description: 'Access staff portal',
                options: [
                    { text: 'Staff Login', url: 'shared_login.php', class: 'staff-login' }
                ]
            }
        };
        
        const config = roleConfig[role];
        title.textContent = config.title;
        description.textContent = config.description;
        
        // Clear and populate options
        options.innerHTML = '';
        config.options.forEach(option => {
            const button = document.createElement('button');
            button.className = `login-btn ${option.class}`;
            button.textContent = option.text;
            button.onclick = () => window.location.href = option.url;
            options.appendChild(button);
        });
        
        modal.style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('loginModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('loginModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    
    // Add animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeInUp 0.8s ease-out';
                entry.target.style.opacity = '1';
            }
        });
    }, observerOptions);
    
    // Observe all role cards for animation
    document.querySelectorAll('.role-card').forEach(card => {
        card.style.opacity = '0';
        observer.observe(card);
    });
</script>
</body>
</html>