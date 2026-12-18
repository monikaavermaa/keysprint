<?php require_once dirname(__FILE__) . '/includes/header.php'; ?>

<div class="row align-items-center justify-content-center text-center py-5 min-vh-75">
    <div class="col-md-9 col-lg-7">
        <div class="mb-2">
            <span class="badge border border-accent text-accent px-3 py-2 rounded-pill fs-7">
                <i class="bi bi-lightning-charge-fill me-1"></i> speed & precision
            </span>
        </div>
        
        <h1 class="display-4 fw-bold mb-3 mt-3">
            Improve your typing with <span class="text-accent">KeySprint</span>
        </h1>
        
        <p class="lead text-sub mb-5 fs-5">
            A minimal, modern, and distraction-free typing experience. Measure your WPM, accuracy, and character speed without clutter or advertisements.
        </p>
        
        <div class="d-flex justify-content-center gap-3 mb-5">
            <a href="/keysprint/typing.php" class="btn btn-custom-accent btn-lg px-4 py-3">
                <i class="bi bi-keyboard-fill me-2"></i> Start Typing
            </a>
            <?php if (!$is_logged_in): ?>
                <a href="/keysprint/auth/register.php" class="btn btn-custom btn-lg px-4 py-3">
                    Create Account
                </a>
            <?php else: ?>
                <a href="/keysprint/history.php" class="btn btn-custom btn-lg px-4 py-3">
                    View History
                </a>
            <?php endif; ?>
        </div>

        <div class="row g-4 justify-content-center mt-4">
            <div class="col-sm-4 text-center">
                <div class="p-3 border border-1 border-secondary border-opacity-10 rounded-3 h-100">
                    <i class="bi bi-clock text-accent fs-3 mb-2 d-block"></i>
                    <h5 class="fw-bold fs-6">Time Modes</h5>
                    <p class="text-sub fs-7 mb-0">Choose between 15, 30, 60, or 120 second challenges.</p>
                </div>
            </div>
            <div class="col-sm-4 text-center">
                <div class="p-3 border border-1 border-secondary border-opacity-10 rounded-3 h-100">
                    <i class="bi bi-graph-up-arrow text-accent fs-3 mb-2 d-block"></i>
                    <h5 class="fw-bold fs-6">Live Statistics</h5>
                    <p class="text-sub fs-7 mb-0">Track WPM, Accuracy, and characters in real time.</p>
                </div>
            </div>
            <div class="col-sm-4 text-center">
                <div class="p-3 border border-1 border-secondary border-opacity-10 rounded-3 h-100">
                    <i class="bi bi-shield-check text-accent fs-3 mb-2 d-block"></i>
                    <h5 class="fw-bold fs-6">Save History</h5>
                    <p class="text-sub fs-7 mb-0">Create an account to track your progress and trends.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
