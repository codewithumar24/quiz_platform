<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

if (isset($_SESSION['user_id'])) {
    redirect($_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<section class="home-hero d-flex align-items-center">
    <div class="hero-slider">
        <div class="slide active" style="background-image: url('https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=1920&q=80');"></div>
        <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1501504905252-473c47e087f8?w=1920&q=80');"></div>
        <div class="slide" style="background-image: url('https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?w=1920&q=80');"></div>
    </div>
    <div class="hero-overlay"></div>
    <div class="particles" id="particles"></div>

    <div class="container text-center text-white py-5 position-relative z-2">
        <div class="hero-badge mb-3 animate-fade-in-down">
            <i class="bi bi-award-fill me-2"></i>Online Quiz Practice Platform
        </div>
        <h1 class="display-3 fw-bold mb-3 animate-fade-in-up">
            Master Your <span class="text-accent">Quiz Skills</span><br>with Confidence
        </h1>
        <p class="lead mb-5 opacity-80 mx-auto animate-fade-in-up delay-1" style="max-width:600px;">
            Take timed practice tests, track your progress, and improve your scores —
            all in one place. Free to register.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3 animate-fade-in-up delay-2">
            <a href="register.php" class="btn btn-accent btn-lg px-5 fw-semibold shadow-lg hero-btn-pulse">
                <i class="bi bi-person-plus me-2"></i>Get Started Free
            </a>
            <a href="login.php" class="btn btn-outline-light btn-lg px-5 hero-btn-outline">
                <i class="bi bi-box-arrow-in-right me-2"></i>Log In
            </a>
        </div>
        <p class="mt-4 opacity-60 small animate-fade-in delay-3">No credit card required · Free 3-month trial</p>

        <div class="slider-indicators mt-5">
            <span class="indicator active" data-slide="0"></span>
            <span class="indicator" data-slide="1"></span>
            <span class="indicator" data-slide="2"></span>
        </div>
    </div>
</section>

<section class="stats-strip py-4 bg-white border-bottom">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-6 col-md-3 stat-item">
                <div class="fw-bold fs-3 stat-number" data-target="50">0</div>
                <div class="text-muted small">+ Practice Tests</div>
            </div>
            <div class="col-6 col-md-3 stat-item">
                <div class="fw-bold fs-3 stat-number" data-target="10">0</div>
                <div class="text-muted small">+ Categories</div>
            </div>
            <div class="col-6 col-md-3 stat-item">
                <div class="fw-bold fs-3 stat-number" data-target="1000">0</div>
                <div class="text-muted small">+ Active Users</div>
            </div>
            <div class="col-6 col-md-3 stat-item">
                <div class="fw-bold fs-3 text-accent" style="font-family:var(--ff-display)">Free</div>
                <div class="text-muted small">3-Month Trial</div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-subtitle">Features</span>
            <h2 class="fw-bold section-title" style="font-family:var(--ff-display)">Everything You Need to Succeed</h2>
            <p class="text-muted">Practice like the real exam. Track every attempt.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4 feature-card-wrapper">
                <div class="card h-100 text-center p-4 border-0 shadow-sm feature-card">
                    <div class="feature-icon mx-auto mb-3">
                        <i class="bi bi-clock-fill fs-2 text-accent"></i>
                    </div>
                    <h5 class="fw-bold">Timed Tests</h5>
                    <p class="text-muted small">Real exam-style countdown timer. Auto-submits when time runs out — just like the real test.</p>
                </div>
            </div>
            <div class="col-md-4 feature-card-wrapper">
                <div class="card h-100 text-center p-4 border-0 shadow-sm feature-card">
                    <div class="feature-icon mx-auto mb-3">
                        <i class="bi bi-bar-chart-fill fs-2 text-accent"></i>
                    </div>
                    <h5 class="fw-bold">Progress Tracking</h5>
                    <p class="text-muted small">Your personal dashboard shows total tests taken, average score, and every attempt history.</p>
                </div>
            </div>
            <div class="col-md-4 feature-card-wrapper">
                <div class="card h-100 text-center p-4 border-0 shadow-sm feature-card">
                    <div class="feature-icon mx-auto mb-3">
                        <i class="bi bi-shield-check-fill fs-2 text-accent"></i>
                    </div>
                    <h5 class="fw-bold">Secure & Private</h5>
                    <p class="text-muted small">Your answers and progress are private. Secured with industry-standard encryption.</p>
                </div>
            </div>
            <div class="col-md-4 feature-card-wrapper">
                <div class="card h-100 text-center p-4 border-0 shadow-sm feature-card">
                    <div class="feature-icon mx-auto mb-3">
                        <i class="bi bi-pencil-square fs-2 text-accent"></i>
                    </div>
                    <h5 class="fw-bold">Live Word Count</h5>
                    <p class="text-muted small">See your word count update in real-time as you type. Know exactly when you hit the minimum.</p>
                </div>
            </div>
            <div class="col-md-4 feature-card-wrapper">
                <div class="card h-100 text-center p-4 border-0 shadow-sm feature-card">
                    <div class="feature-icon mx-auto mb-3">
                        <i class="bi bi-collection-fill fs-2 text-accent"></i>
                    </div>
                    <h5 class="fw-bold">Multiple Categories</h5>
                    <p class="text-muted small">General Knowledge, Technical, Aptitude, and more — all quiz types covered.</p>
                </div>
            </div>
            <div class="col-md-4 feature-card-wrapper">
                <div class="card h-100 text-center p-4 border-0 shadow-sm feature-card">
                    <div class="feature-icon mx-auto mb-3">
                        <i class="bi bi-phone-fill fs-2 text-accent"></i>
                    </div>
                    <h5 class="fw-bold">Mobile Friendly</h5>
                    <p class="text-muted small">Practice on any device — phone, tablet, or desktop. Fully responsive design.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-subtitle">Process</span>
            <h2 class="fw-bold section-title" style="font-family:var(--ff-display)">How It Works</h2>
            <p class="text-muted">Three simple steps to better quiz scores</p>
        </div>
        <div class="row g-4 align-items-center">
            <div class="col-md-4 text-center step-wrapper">
                <div class="step-number mb-3">1</div>
                <h5 class="fw-bold">Create Your Account</h5>
                <p class="text-muted small">Register free in under a minute. Get 3 months of full access instantly.</p>
            </div>
            <div class="col-md-4 text-center step-wrapper">
                <div class="step-number mb-3">2</div>
                <h5 class="fw-bold">Pick a Test</h5>
                <p class="text-muted small">Choose from multiple categories and difficulty levels. Start the timer.</p>
            </div>
            <div class="col-md-4 text-center step-wrapper">
                <div class="step-number mb-3">3</div>
                <h5 class="fw-bold">Track Progress</h5>
                <p class="text-muted small">View your submissions, scores, and improvement on your personal dashboard.</p>
            </div>
        </div>
        <div class="step-connector d-none d-md-block"></div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-subtitle">Testimonials</span>
            <h2 class="fw-bold section-title" style="font-family:var(--ff-display)">What Our Users Say</h2>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 testimonial-card">
                    <div class="mb-3 text-accent">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted mb-3">"This platform helped me improve my test scores by 30%. The timed practice feels just like the real exam!"</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="avatar-circle me-3">JD</div>
                        <div>
                            <div class="fw-bold small">John Doe</div>
                            <div class="text-muted smaller">University Student</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 testimonial-card">
                    <div class="mb-3 text-accent">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    </div>
                    <p class="text-muted mb-3">"The progress tracking feature is amazing. I can see exactly where I need to improve. Highly recommended!"</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="avatar-circle me-3">SM</div>
                        <div>
                            <div class="fw-bold small">Sarah Miller</div>
                            <div class="text-muted smaller">Job Candidate</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-4 h-100 testimonial-card">
                    <div class="mb-3 text-accent">
                        <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-half"></i>
                    </div>
                    <p class="text-muted mb-3">"Clean interface, great variety of tests, and the mobile experience is flawless. Practice anywhere, anytime."</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="avatar-circle me-3">AK</div>
                        <div>
                            <div class="fw-bold small">Alex Kim</div>
                            <div class="text-muted smaller">Professional</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta-section py-5 text-center text-white position-relative overflow-hidden">
    <div class="cta-bg-pattern"></div>
    <div class="container position-relative z-2">
        <h2 class="fw-bold mb-3 display-5" style="font-family:var(--ff-display)">Ready to Start Practising?</h2>
        <p class="opacity-75 mb-4 lead">Join thousands of users already improving their test scores.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="register.php" class="btn btn-accent btn-lg px-5 fw-semibold shadow-lg hero-btn-pulse">
                <i class="bi bi-person-plus me-2"></i>Register Now — It's Free
            </a>
            <a href="test_list.php" class="btn btn-outline-light btn-lg px-4 hero-btn-outline">
                <i class="bi bi-eye me-2"></i>Browse Tests
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
