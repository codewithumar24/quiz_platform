<?php

$uri    = $_SERVER['REQUEST_URI'] ?? '/';
$isDeep = (bool)preg_match('#/(admin|student)/#', $uri);
$base   = $isDeep ? '../' : '';
?>

<button id="backToTop" class="btn btn-accent back-to-top" title="Back to top">
    <i class="bi bi-arrow-up"></i>
</button>

<footer class="footer-main">
    <div class="footer-top py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="footer-brand mb-3">
                        <i class="bi bi-pencil-square text-accent fs-3 me-2"></i>
                        <span class="fw-bold fs-5 text-white">Quiz Skills</span>
                    </div>
                    <p class="text-muted-footer mb-3">
                        The ultimate online quiz practice platform. Take timed tests, track your progress, and achieve your goals.
                    </p>
                    <div class="footer-social d-flex gap-2">
                        <a href="#" class="social-icon" title="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-icon" title="Twitter"><i class="bi bi-twitter-x"></i></a>
                        <a href="#" class="social-icon" title="LinkedIn"><i class="bi bi-linkedin"></i></a>
                        <a href="#" class="social-icon" title="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-icon" title="YouTube"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <h6 class="footer-heading text-white mb-3">Quick Links</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?= $base ?>index.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Home</a></li>
                        <li><a href="<?= $base ?>test_list.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Tests</a></li>
                        <li><a href="<?= $base ?>register.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Register</a></li>
                        <li><a href="<?= $base ?>login.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Login</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h6 class="footer-heading text-white mb-3">Categories</h6>
                    <ul class="list-unstyled footer-links">
                        <li><a href="<?= $base ?>test_list.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>General Knowledge</a></li>
                        <li><a href="<?= $base ?>test_list.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Technical</a></li>
                        <li><a href="<?= $base ?>test_list.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Aptitude</a></li>
                        <li><a href="<?= $base ?>test_list.php" class="footer-link"><i class="bi bi-chevron-right small me-1"></i>Logical Reasoning</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-6">
                    <h6 class="footer-heading text-white mb-3">Stay Updated</h6>
                    <p class="text-muted-footer small mb-3">Subscribe to get notified about new tests and features.</p>
                    <form class="footer-newsletter" id="newsletterForm">
                        <div class="input-group">
                            <input type="email" class="form-control newsletter-input" placeholder="Enter your email" required>
                            <button class="btn btn-accent newsletter-btn" type="submit">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </div>
                    </form>
                    <div class="mt-3">
                        <div class="d-flex align-items-center text-muted-footer small mb-2">
                            <i class="bi bi-envelope-fill text-accent me-2"></i>
                            <span>support@quizskills.com</span>
                        </div>
                        <div class="d-flex align-items-center text-muted-footer small">
                            <i class="bi bi-geo-alt-fill text-accent me-2"></i>
                            <span>Global — Online Platform</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="footer-bottom py-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                    <span class="text-muted-footer small">
                        &copy; <span id="currentYear"><?= date('Y') ?></span> 
                        <strong class="text-white">Quiz Skills</strong>. All rights reserved.
                    </span>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <div class="footer-legal-links">
                        <a href="#" class="footer-legal-link">Privacy Policy</a>
                        <span class="text-muted-footer mx-2">|</span>
                        <a href="#" class="footer-legal-link">Terms of Service</a>
                        <span class="text-muted-footer mx-2">|</span>
                        <a href="#" class="footer-legal-link">Help Center</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>assets/js/app.js"></script>

<script>
$(document).ready(function() {
    var $backToTop = $('#backToTop');
    $(window).on('scroll', function() {
        if ($(window).scrollTop() > 300) {
            $backToTop.addClass('show');
        } else {
            $backToTop.removeClass('show');
        }
    });
    $backToTop.on('click', function() {
        $('html, body').animate({ scrollTop: 0 }, 600, 'swing');
        return false;
    });

    $('#newsletterForm').on('submit', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $btn = $form.find('.newsletter-btn');
        var $input = $form.find('.newsletter-input');
        var email = $input.val();

        if (email && email.includes('@')) {
            $btn.html('<i class="bi bi-check-lg"></i>').prop('disabled', true);
            $input.val('').attr('placeholder', 'Subscribed! Thank you.');
            setTimeout(function() {
                $btn.html('<i class="bi bi-send-fill"></i>').prop('disabled', false);
                $input.attr('placeholder', 'Enter your email');
            }, 3000);
        }
    });

    $('.footer-link').on('mouseenter', function() {
        $(this).find('i').addClass('text-accent');
    }).on('mouseleave', function() {
        $(this).find('i').removeClass('text-accent');
    });

    $('.social-icon').on('mouseenter', function() {
        $(this).addClass('bounce-in');
    }).on('mouseleave', function() {
        $(this).removeClass('bounce-in');
    });

    $('#currentYear').text(new Date().getFullYear());

    var $footer = $('.footer-main');
    var footerRevealed = false;
    function revealFooter() {
        var windowHeight = $(window).height();
        var scrollTop = $(window).scrollTop();
        var footerTop = $footer.offset().top;
        if (!footerRevealed && footerTop < scrollTop + windowHeight + 100) {
            footerRevealed = true;
            $footer.addClass('footer-visible');
        }
    }
    $(window).on('scroll', revealFooter);
    revealFooter();

});
</script>

<?php if (isset($GLOBALS['query_count'])): ?>
<!-- Queries: <?= (int)$GLOBALS['query_count'] ?> -->
<?php endif; ?>

</body>
</html>
