<?php
/**
 * Employee Manager - Homepage
 * 
 * This is the landing page for the Employee Manager system.
 * It provides information about the system and navigation to login/signup.
 * 
 * Features:
 * - Hero section with call-to-action
 * - Feature highlights
 * - How it works section
 * - Responsive design
 */

require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Get flash message
$flash = getFlash();

// Feature data for display
$features = [
    [
        'icon' => 'fa-clipboard-check',
        'title' => 'Attendance Tracking',
        'description' => 'Easily monitor employee attendance with daily check-ins, absences, and leave management. Get real-time insights into team presence.'
    ],
    [
        'icon' => 'fa-tasks',
        'title' => 'Task Management',
        'description' => 'Assign tasks with priorities and due dates. Track progress and completion status across your entire team.'
    ],
    [
        'icon' => 'fa-user-tie',
        'title' => 'Employee Directory',
        'description' => 'Comprehensive employee profiles with department, position, and contact information. Keep all team data organized.'
    ],
    [
        'icon' => 'fa-chart-line',
        'title' => 'Reports & Analytics',
        'description' => 'Generate detailed reports on attendance, task completion, and team performance. Make data-driven decisions.'
    ],
    [
        'icon' => 'fa-shield-alt',
        'title' => 'Secure Access',
        'description' => 'Role-based access control with separate dashboards for employees and administrators. Your data is protected.'
    ],
    [
        'icon' => 'fa-mobile-alt',
        'title' => 'Mobile Friendly',
        'description' => 'Access the system from any device with our fully responsive design. Manage your team on the go.'
    ]
];

// How it works steps
$steps = [
    [
        'number' => '1',
        'title' => 'Create Account',
        'description' => 'Sign up as an employee or administrator. Fill in your details and submit your application.'
    ],
    [
        'number' => '2',
        'title' => 'Access Dashboard',
        'description' => 'Once approved, login to view your personalized dashboard with all relevant information.'
    ],
    [
        'number' => '3',
        'title' => 'Manage & Track',
        'description' => 'Track attendance, manage tasks, and collaborate with your team efficiently.'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Employee Manager - Efficient employee management system with attendance tracking, task management, and team collaboration tools.">
    <meta name="keywords" content="employee management, attendance tracking, task management, HR system, team management">
    <meta name="author" content="Employee Manager">
    <meta property="og:title" content="Employee Manager - Manage Your Team Efficiently">
    <meta property="og:description" content="Streamline employee management with our comprehensive attendance tracking, task assignment, and team collaboration tools.">
    <meta property="og:type" content="website">
    <title><?php echo APP_NAME; ?> - Welcome</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Homepage specific styles */
        .homepage {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .hero {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 5rem 2rem;
            background: linear-gradient(135deg, #f8fafc 0%, #ffffff 50%, #f1f5f9 100%);
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(79, 70, 229, 0.08) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .hero::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(16, 185, 129, 0.06) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
        }
        
        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #4f46e5 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            background-size: 200% auto;
            animation: gradientShift 5s ease infinite;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .hero-content p {
            font-size: 1.35rem;
            color: #64748b;
            margin-bottom: 2.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
        }
        
        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .hero-buttons .btn {
            padding: 1rem 2rem;
            font-size: 1.1rem;
        }
        
        .features {
            padding: 6rem 0;
            background: #ffffff;
        }
        
        .features h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #1e293b;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2.5rem;
        }
        
        .feature-card {
            text-align: center;
            padding: 2.5rem 2rem;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border-color: #4f46e5;
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            border-radius: 1rem;
            background: linear-gradient(135deg, rgba(79, 70, 229, 0.1) 0%, rgba(124, 58, 237, 0.1) 100%);
            color: #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.25rem;
            margin: 0 auto 1.5rem;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover .feature-icon {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            transform: scale(1.05);
        }
        
        .feature-card h3 {
            font-size: 1.35rem;
            margin-bottom: 1rem;
            color: #1e293b;
        }
        
        .feature-card p {
            color: #64748b;
            line-height: 1.7;
            margin: 0;
        }
        
        .how-it-works {
            padding: 6rem 0;
            background: #f8fafc;
        }
        
        .how-it-works h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #1e293b;
        }
        
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }
        
        .step-card {
            background: white;
            border-radius: 1rem;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .step-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .step-number {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0 auto 1.5rem;
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.3);
        }
        
        .step-card h4 {
            font-size: 1.35rem;
            margin-bottom: 1rem;
            color: #1e293b;
        }
        
        .step-card p {
            color: #64748b;
            line-height: 1.7;
            margin: 0;
        }
        
        .cta-section {
            padding: 6rem 2rem;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        
        .cta-section h2 {
            color: white;
            font-size: 2.75rem;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }
        
        .cta-section p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.25rem;
            margin-bottom: 2.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
            position: relative;
            z-index: 1;
        }
        
        .cta-section .btn {
            background: white;
            color: #4f46e5;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            position: relative;
            z-index: 1;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }
        
        .cta-section .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.25);
        }
        
        .site-footer {
            background: #1e293b;
            color: #94a3b8;
            padding: 2rem 0;
            text-align: center;
        }
        
        .site-footer p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        /* Responsive styles */
        @media (max-width: 768px) {
            .hero {
                padding: 3rem 1.5rem;
            }
            
            .hero-content h1 {
                font-size: 2.25rem;
            }
            
            .hero-content p {
                font-size: 1.1rem;
            }
            
            .features {
                padding: 4rem 0;
            }
            
            .features h2,
            .how-it-works h2,
            .cta-section h2 {
                font-size: 2rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .hero-buttons .btn {
                width: 100%;
                max-width: 280px;
            }
        }
        
        /* Animation classes */
        .animate-slideUp {
            animation: slideUp 0.6s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fadeIn {
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="navbar-brand">
                <i class="fas fa-users-cog"></i>
                <?php echo APP_NAME; ?>
            </a>
            <ul class="navbar-nav">
                <li><a href="index.php" class="nav-link active">Home</a></li>
                <li><a href="auth.php" class="nav-link">Login</a></li>
                <li><a href="auth.php?tab=signup" class="nav-link btn btn-primary btn-sm">Get Started</a></li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="homepage">
        <!-- Hero Section -->
        <section class="hero">
            <div class="hero-content animate-slideUp">
                <h1>Manage Your Team Efficiently</h1>
                <p>Streamline employee management with our comprehensive attendance tracking, task assignment, and team collaboration tools.</p>
                <div class="hero-buttons">
                    <a href="auth.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-sign-in-alt"></i>
                        Login to System
                    </a>
                    <a href="auth.php?tab=signup" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </a>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="features">
            <div class="container">
                <h2>Key Features</h2>
                <div class="features-grid">
                    <?php foreach ($features as $feature): ?>
                    <div class="card feature-card">
                        <div class="feature-icon">
                            <i class="fas <?php echo $feature['icon']; ?>"></i>
                        </div>
                        <h3><?php echo $feature['title']; ?></h3>
                        <p><?php echo $feature['description']; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section class="how-it-works">
            <div class="container">
                <h2>How It Works</h2>
                <div class="steps-grid">
                    <?php foreach ($steps as $step): ?>
                    <div class="step-card">
                        <div class="step-number"><?php echo $step['number']; ?></div>
                        <h4><?php echo $step['title']; ?></h4>
                        <p><?php echo $step['description']; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section class="cta-section">
            <div class="container">
                <h2>Ready to Get Started?</h2>
                <p>Join thousands of companies using Employee Manager to streamline their workforce management.</p>
                <a href="auth.php?tab=signup" class="btn btn-lg">
                    <i class="fas fa-rocket"></i>
                    Start Free Today
                </a>
            </div>
        </section>

        <!-- Footer -->
        <footer class="site-footer">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
            </div>
        </footer>
    </main>

    <!-- Flash Messages -->
    <?php if ($flash): ?>
    <div class="alert alert-<?php echo $flash['type']; ?>" data-auto-hide="5000" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">
        <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo $flash['message']; ?>
    </div>
    <?php endif; ?>

    <script src="script.js"></script>
</body>
</html>
