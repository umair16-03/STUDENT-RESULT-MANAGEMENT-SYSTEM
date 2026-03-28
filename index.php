<?php
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Result Management System - Premium Edition</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🎓 Premium Student Result Management System</h1>
            <p>Advanced Academic Performance Tracking & Management Platform</p>
        </div>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card primary">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">👥</div>
                <div class="stat-number">500+</div>
                <div class="stat-label">Students Managed</div>
            </div>
            <div class="stat-card success">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">📚</div>
                <div class="stat-number">50+</div>
                <div class="stat-label">Subjects Available</div>
            </div>
            <div class="stat-card warning">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">📊</div>
                <div class="stat-number">1000+</div>
                <div class="stat-label">Results Generated</div>
            </div>
            <div class="stat-card danger">
                <div style="font-size: 2.5rem; margin-bottom: 15px;">🏆</div>
                <div class="stat-number">98%</div>
                <div class="stat-label">Success Rate</div>
            </div>
        </div>

        <div class="login-section">
            <div class="login-options">
                <div class="login-card fade-in-up">
                    <div class="login-title">👨‍💼 Administrator Portal</div>
                    <p style="color: #6c757d; margin-bottom: 30px; text-align: center;">
                        Complete control over student data, subjects, and academic performance analytics
                    </p>
                    <div style="text-align: center;">
                        <a href="admin_login.php" class="btn btn-primary" style="width: 100%; margin-bottom: 15px;">
                            🔐 Admin Login
                        </a>
                        <div style="font-size: 0.9rem; color: #6c757d;">
                            Secure administrative access
                        </div>
                    </div>
                </div>
                
                <div class="login-card fade-in-up" style="animation-delay: 0.2s;">
                    <div class="login-title">🎓 Student Portal</div>
                    <p style="color: #6c757d; margin-bottom: 30px; text-align: center;">
                        Access your academic results, track performance, and download official reports
                    </p>
                    <div style="text-align: center;">
                        <a href="student_login.php" class="btn btn-success" style="width: 100%; margin-bottom: 15px;">
                            📚 Student Login
                        </a>
                        <div style="font-size: 0.9rem; color: #6c757d;">
                            Quick access with name & roll number
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card slide-in-left">
            <div class="card-header">
                <h2>🚀 Premium System Features</h2>
            </div>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <div class="feature-title">Advanced Student Management</div>
                    <div class="feature-description">
                        Comprehensive student database with class-based organization, bulk operations, and detailed profile management
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📖</div>
                    <div class="feature-title">Intelligent Subject Management</div>
                    <div class="feature-description">
                        Class-specific subject assignment, flexible marking schemes, and automated grade calculations
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <div class="feature-title">Professional Results System</div>
                    <div class="feature-description">
                        Real-time result processing, PDF generation, performance analytics, and comprehensive reporting
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">�</div>
                    <div class="feature-title">Advanced Marks Management</div>
                    <div class="feature-description">
                        Class-based mark entry, bulk editing, validation, and visual performance tracking
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <div class="feature-title">Mobile-Responsive Design</div>
                    <div class="feature-description">
                        Premium UI/UX with seamless mobile experience, modern animations, and intuitive navigation
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🔐</div>
                    <div class="feature-title">Enterprise Security</div>
                    <div class="feature-description">
                        Secure authentication, data protection, role-based access, and comprehensive audit trails
                    </div>
                </div>
            </div>
        </div>

        <div class="card slide-in-left" style="animation-delay: 0.4s;">
            <div class="card-header">
                <h2>💎 Premium Advantages</h2>
            </div>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-icon">⚡</div>
                    <div class="feature-title">Lightning Fast Performance</div>
                    <div class="feature-description">
                        Optimized database queries, efficient caching, and instant response times
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🎨</div>
                    <div class="feature-title">Professional UI/UX</div>
                    <div class="feature-description">
                        Modern gradient designs, smooth animations, and premium visual effects
                    </div>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📈</div>
                    <div class="feature-title">Advanced Analytics</div>
                    <div class="feature-description">
                        Real-time statistics, performance tracking, and comprehensive reporting
                    </div>
                </div>
            </div>
        </div>

        <div class="card slide-in-left" style="animation-delay: 0.6s;">
            <div class="card-header">
                <h2>🏆 System Highlights</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;">
                <div style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 30px; border-radius: var(--border-radius); text-align: center; position: relative; overflow: hidden;">
                    <div style="font-size: 2.5rem; margin-bottom: 15px;">🎓</div>
                    <h3 style="margin-bottom: 10px;">Student-Centric Design</h3>
                    <p style="opacity: 0.9;">Intuitive interfaces designed for both administrators and students</p>
                    <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255, 255, 255, 0.1); border-radius: 50%;"></div>
                    <div style="position: absolute; bottom: -30px; left: -30px; width: 100px; height: 100px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;"></div>
                </div>
                
                <div style="background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 30px; border-radius: var(--border-radius); text-align: center; position: relative; overflow: hidden;">
                    <div style="font-size: 2.5rem; margin-bottom: 15px;">📊</div>
                    <h3 style="margin-bottom: 10px;">Comprehensive Analytics</h3>
                    <p style="opacity: 0.9;">Detailed performance tracking and insightful reports</p>
                    <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255, 255, 255, 0.1); border-radius: 50%;"></div>
                    <div style="position: absolute; bottom: -30px; left: -30px; width: 100px; height: 100px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;"></div>
                </div>
                
                <div style="background: linear-gradient(135deg, #ffc107, #fd7e14); color: white; padding: 30px; border-radius: var(--border-radius); text-align: center; position: relative; overflow: hidden;">
                    <div style="font-size: 2.5rem; margin-bottom: 15px;">🔐</div>
                    <h3 style="margin-bottom: 10px;">Enterprise Security</h3>
                    <p style="opacity: 0.9;">Robust security measures and data protection</p>
                    <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255, 255, 255, 0.1); border-radius: 50%;"></div>
                    <div style="position: absolute; bottom: -30px; left: -30px; width: 100px; height: 100px; background: rgba(255, 255, 255, 0.05); border-radius: 50%;"></div>
                </div>
            </div>
        </div>

        <div class="card slide-in-left" style="animation-delay: 0.8s;">
            <div class="card-header">
                <h2>🌟 Testimonials</h2>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;">
                <div style="background: rgba(255, 255, 255, 0.95); padding: 30px; border-radius: var(--border-radius); box-shadow: var(--card-shadow); border-left: 4px solid #667eea;">
                    <div style="display: flex; align-items: center; margin-bottom: 20px;">
                        <div style="width: 50px; height: 50px; background: var(--primary-gradient); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 15px;">JD</div>
                        <div>
                            <h4 style="margin: 0; color: #2c3e50;">John Doe</h4>
                            <p style="margin: 0; color: #6c757d; font-size: 0.9rem;">School Administrator</p>
                        </div>
                    </div>
                    <p style="color: #495057; font-style: italic;">"This system has transformed how we manage student results. The interface is intuitive and the features are comprehensive."</p>
                    <div style="margin-top: 15px; color: #ffc107;">⭐⭐⭐⭐⭐</div>
                </div>
                
                <div style="background: rgba(255, 255, 255, 0.95); padding: 30px; border-radius: var(--border-radius); box-shadow: var(--card-shadow); border-left: 4px solid #28a745;">
                    <div style="display: flex; align-items: center; margin-bottom: 20px;">
                        <div style="width: 50px; height: 50px; background: var(--success-gradient); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 15px;">JS</div>
                        <div>
                            <h4 style="margin: 0; color: #2c3e50;">Jane Smith</h4>
                            <p style="margin: 0; color: #6c757d; font-size: 0.9rem;">Teacher</p>
                        </div>
                    </div>
                    <p style="color: #495057; font-style: italic;">"The class-based management system makes it so easy to organize and track student performance. Highly recommended!"</p>
                    <div style="margin-top: 15px; color: #ffc107;">⭐⭐⭐⭐⭐</div>
                </div>
                
                <div style="background: rgba(255, 255, 255, 0.95); padding: 30px; border-radius: var(--border-radius); box-shadow: var(--card-shadow); border-left: 4px solid #ffc107;">
                    <div style="display: flex; align-items: center; margin-bottom: 20px;">
                        <div style="width: 50px; height: 50px; background: var(--warning-gradient); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 15px;">MW</div>
                        <div>
                            <h4 style="margin: 0; color: #2c3e50;">Mike Wilson</h4>
                            <p style="margin: 0; color: #6c757d; font-size: 0.9rem;">Student</p>
                        </div>
                    </div>
                    <p style="color: #495057; font-style: italic;">"I love how easy it is to check my results and download PDF reports. The system is very user-friendly!"</p>
                    <div style="margin-top: 15px; color: #ffc107;">⭐⭐⭐⭐⭐</div>
                </div>
            </div>
        </div>

        <div class="card slide-in-left" style="animation-delay: 1.0s;">
            <div class="card-header">
                <h2>📞 Get Started</h2>
            </div>
            <div style="text-align: center; padding: 40px 20px;">
                <h3 style="color: #2c3e50; margin-bottom: 20px;">Ready to Transform Your Academic Management?</h3>
                <p style="color: #6c757d; margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto;">
                    Join hundreds of educational institutions already using our premium system to streamline their academic operations.
                </p>
                <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                    <a href="admin_login.php" class="btn btn-primary" style="padding: 15px 30px; font-size: 1.1rem;">
                        🚀 Start Free Trial
                    </a>
                    <a href="student_login.php" class="btn btn-success" style="padding: 15px 30px; font-size: 1.1rem;">
                        📚 Demo Student Access
                    </a>
                </div>
                <div style="margin-top: 30px; color: #6c757d; font-size: 0.9rem;">
                    <p>✅ No credit card required • ✅ Instant setup • ✅ 24/7 support</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add subtle animations on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.feature-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });

        // Animate stats on page load
        window.addEventListener('load', () => {
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach((stat, index) => {
                setTimeout(() => {
                    stat.style.animation = 'pulse 2s ease-in-out';
                }, index * 200);
            });
        });
    </script>
</body>
</html>
