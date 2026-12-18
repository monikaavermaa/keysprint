<?php require_once dirname(__FILE__) . '/includes/header.php'; ?>

<!-- Sound assets -->
<audio id="audio-click" src="https://www.soundjay.com/communication/sounds/typewriter-key-1.mp3" preload="auto"></audio>
<audio id="audio-error" src="https://www.soundjay.com/buttons/sounds/button-10.mp3" preload="auto"></audio>
<audio id="audio-ding" src="https://www.soundjay.com/misc/sounds/bell-ringing-05.mp3" preload="auto"></audio>

<div id="test-wrapper" class="typing-container-wrapper py-4">
    
    <!-- Mode & Config Bar -->
    <div class="settings-bar mb-4" id="settings-bar">
        <div class="settings-group" id="mode-selector">
            <span class="settings-label">mode:</span>
            <span class="settings-option active" data-mode="time">time</span>
            <span class="settings-option" data-mode="words">words</span>
            <span class="settings-option" data-mode="quote">quote</span>
            <span class="settings-option" data-mode="code">code</span>
            <span class="settings-option" data-mode="custom">custom</span>
            <span class="settings-option" data-mode="challenge">challenge</span>
        </div>
        
        <div class="settings-divider"></div>
        
        <!-- Time Config Options -->
        <div class="settings-group active-config" id="time-options">
            <span class="settings-label">time:</span>
            <span class="settings-option" data-value="15">15</span>
            <span class="settings-option active" data-value="30">30</span>
            <span class="settings-option" data-value="60">60</span>
            <span class="settings-option" data-value="120">120</span>
        </div>
        
        <!-- Words Config Options -->
        <div class="settings-group d-none" id="words-options">
            <span class="settings-label">words:</span>
            <span class="settings-option" data-value="10">10</span>
            <span class="settings-option active" data-value="25">25</span>
            <span class="settings-option" data-value="50">50</span>
            <span class="settings-option" data-value="100">100</span>
        </div>

        <!-- Quotes Length Options -->
        <div class="settings-group d-none" id="quote-options">
            <span class="settings-label">length:</span>
            <span class="settings-option" data-value="short">short</span>
            <span class="settings-option active" data-value="medium">medium</span>
            <span class="settings-option" data-value="long">long</span>
        </div>

        <!-- Coding Language Options -->
        <div class="settings-group d-none" id="code-options">
            <span class="settings-label">language:</span>
            <span class="settings-option active" data-value="javascript">javascript</span>
            <span class="settings-option" data-value="python">python</span>
            <span class="settings-option" data-value="php">php</span>
            <span class="settings-option" data-value="cpp">c++</span>
            <span class="settings-option" data-value="sql">sql</span>
        </div>

        <!-- Extra Settings Trigger (Toggles Visuals/Sound panel) -->
        <div class="settings-group">
            <span class="settings-option" id="extra-settings-toggle" title="Sound & Keyboard Settings">
                <i class="bi bi-sliders"></i> settings
            </span>
        </div>
    </div>

    <!-- Collapsible Settings Subpanel -->
    <div class="card-custom mb-4 p-4 d-none" id="extra-settings-panel">
        <div class="row g-3 mb-4 pb-3 border-bottom border-secondary border-opacity-10">
            <div class="col-sm-6 col-md-3">
                <label class="form-label text-sub fs-8 d-block mb-1">keypress sound</label>
                <select class="form-select form-control-custom py-1 fs-7" id="setting-sound-keypress">
                    <option value="on">mechanical click (on)</option>
                    <option value="off">mute (off)</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label text-sub fs-8 d-block mb-1">error sound</label>
                <select class="form-select form-control-custom py-1 fs-7" id="setting-sound-error">
                    <option value="on">error buzz (on)</option>
                    <option value="off">mute (off)</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label text-sub fs-8 d-block mb-1">virtual keyboard</label>
                <select class="form-select form-control-custom py-1 fs-7" id="setting-keyboard-visual">
                    <option value="on">show keyboard (on)</option>
                    <option value="off">hide keyboard (off)</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3 d-flex align-items-end">
                <button class="btn btn-custom py-1 px-3 w-100 fs-7" id="close-extra-settings">close</button>
            </div>
        </div>

        <div>
            <label class="form-label text-sub fs-8 d-block mb-2"><i class="bi bi-palette-fill me-1"></i> select theme</label>
            <div class="theme-selection-grid" id="theme-selection-grid">
                <!-- Dynamically populated via palette.js -->
            </div>
        </div>
    </div>

    <!-- Custom Text Loader (Only visible when Custom Mode is active) -->
    <div class="card-custom mb-4 p-3 d-none" id="custom-text-panel">
        <h5 class="fs-6 fw-bold mb-2">Practice Custom Text</h5>
        <div class="mb-3">
            <textarea class="form-control form-control-custom w-100 fs-7" id="custom-text-input" rows="3" placeholder="Paste your custom paragraph, code snippet, or interview questions here..."></textarea>
        </div>
        
        <?php if ($is_logged_in): ?>
            <!-- User saved custom texts selection -->
            <div class="mb-3" id="saved-custom-dropdown-container">
                <label class="text-sub fs-8 d-block mb-1">or select a saved favorite</label>
                <select class="form-select form-control-custom py-1 fs-7" id="saved-custom-select">
                    <option value="">-- select favorite text --</option>
                    <!-- Injected dynamically via AJAX -->
                </select>
            </div>
        <?php endif; ?>
        
        <div class="d-flex justify-content-end gap-2">
            <?php if ($is_logged_in): ?>
                <button class="btn btn-custom fs-7" id="btn-save-custom">
                    <i class="bi bi-star"></i> save to favorites
                </button>
            <?php endif; ?>
            <button class="btn btn-custom-accent fs-7" id="btn-apply-custom">Apply & Start Practice</button>
        </div>
    </div>
    
    <!-- Live Stats Bar -->
    <div class="live-stats mb-3" id="live-stats">
        <div class="d-flex align-items-end gap-4">
            <div class="live-timer" id="timer-display">30</div>
            <div class="live-stat-item d-none d-md-block">wpm: <span id="wpm-display">0</span></div>
            <div class="live-stat-item d-none d-md-block">acc: <span id="acc-display">100%</span></div>
        </div>
        <div class="d-flex gap-3">
            <div class="live-stat-item">chars: <span id="chars-display">0</span></div>
            <div class="live-stat-item">errors: <span id="errors-display" class="text-error">0</span></div>
        </div>
    </div>
    
    <!-- Daily challenge info strip (only visible in challenge mode) -->
    <div class="challenge-strip d-none" id="challenge-strip">
        <span class="challenge-strip-tag"><i class="bi bi-fire me-1"></i> daily challenge</span>
        <span class="challenge-strip-title" id="challenge-title">loading...</span>
        <span class="challenge-strip-note">same text for everyone today &middot; your best run goes on the leaderboard</span>
    </div>

    <!-- Typing stage: the "click to focus" overlay only covers this box,
         never the settings bar above it (that was blocking every settings click). -->
    <div class="typing-stage" id="typing-stage">
        <!-- Focus Loss Overlay -->
        <div class="focus-error-message" id="focus-overlay">
            <span><i class="bi bi-cursor-fill me-2 animate-cursor"></i> Click here or press any key to focus</span>
        </div>

        <!-- Main Words Area -->
        <div class="words-container" id="words-box" tabindex="0">
            <div class="caret blink" id="caret"></div>
            <div class="words-wrapper" id="words-wrapper">
                <!-- Words will be dynamically injected by JS -->
            </div>
        </div>
    </div>

    <!-- Hidden input field to capture input on mobile/desktop -->
    <input type="text" class="hidden-input-field" id="text-capture" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" autofocus>
    
    <!-- Action Controls -->
    <div class="d-flex flex-column align-items-center justify-content-center mt-4">
        <button class="btn btn-custom px-4 py-2" id="restart-btn" title="Restart Test">
            <i class="bi bi-arrow-counterclockwise me-1"></i> restart
        </button>
        <div class="restart-hint mt-3" id="restart-hint">
            tip: press <kbd>esc</kbd> mid-test to restart | <kbd>ctrl</kbd> + <kbd>shift</kbd> + <kbd>p</kbd> to open theme palette
        </div>
    </div>

    <!-- Virtual Keyboard Visualizer -->
    <div class="keyboard-wrapper mt-5 d-none" id="virtual-keyboard">
        <!-- Row 1 -->
        <div class="keyboard-row">
            <div class="key key-escape" id="key-escape">esc</div>
            <div class="key" id="key-1">1</div>
            <div class="key" id="key-2">2</div>
            <div class="key" id="key-3">3</div>
            <div class="key" id="key-4">4</div>
            <div class="key" id="key-5">5</div>
            <div class="key" id="key-6">6</div>
            <div class="key" id="key-7">7</div>
            <div class="key" id="key-8">8</div>
            <div class="key" id="key-9">9</div>
            <div class="key" id="key-0">0</div>
            <div class="key" id="key-minus">-</div>
            <div class="key" id="key-equal">=</div>
            <div class="key key-backspace" id="key-backspace">backspace</div>
        </div>
        <!-- Row 2 -->
        <div class="keyboard-row">
            <div class="key key-tab" id="key-tab">tab</div>
            <div class="key" id="key-q">q</div>
            <div class="key" id="key-w">w</div>
            <div class="key" id="key-e">e</div>
            <div class="key" id="key-r">r</div>
            <div class="key" id="key-t">t</div>
            <div class="key" id="key-y">y</div>
            <div class="key" id="key-u">u</div>
            <div class="key" id="key-i">i</div>
            <div class="key" id="key-o">o</div>
            <div class="key" id="key-p">p</div>
            <div class="key" id="key-bracketleft">[</div>
            <div class="key" id="key-bracketright">]</div>
            <div class="key key-backslash" id="key-backslash">\</div>
        </div>
        <!-- Row 3 -->
        <div class="keyboard-row">
            <div class="key key-capslock" id="key-capslock">caps</div>
            <div class="key" id="key-a">a</div>
            <div class="key" id="key-s">s</div>
            <div class="key" id="key-d">d</div>
            <div class="key" id="key-f">f</div>
            <div class="key" id="key-g">g</div>
            <div class="key" id="key-h">h</div>
            <div class="key" id="key-j">j</div>
            <div class="key" id="key-k">k</div>
            <div class="key" id="key-l">l</div>
            <div class="key" id="key-semicolon">;</div>
            <div class="key" id="key-quote">'</div>
            <div class="key key-enter" id="key-enter">enter</div>
        </div>
        <!-- Row 4 -->
        <div class="keyboard-row">
            <div class="key key-shiftleft" id="key-shiftleft">shift</div>
            <div class="key" id="key-z">z</div>
            <div class="key" id="key-x">x</div>
            <div class="key" id="key-c">c</div>
            <div class="key" id="key-v">v</div>
            <div class="key" id="key-b">b</div>
            <div class="key" id="key-n">n</div>
            <div class="key" id="key-m">m</div>
            <div class="key" id="key-comma">,</div>
            <div class="key" id="key-period">.</div>
            <div class="key" id="key-slash">/</div>
            <div class="key key-shiftright" id="key-shiftright">shift</div>
        </div>
        <!-- Row 5 -->
        <div class="keyboard-row">
            <div class="key key-control" id="key-control">ctrl</div>
            <div class="key key-meta" id="key-meta">win</div>
            <div class="key key-alt" id="key-alt">alt</div>
            <div class="key key-space" id="key-space">space</div>
            <div class="key key-alt" id="key-altright">alt</div>
            <div class="key key-control" id="key-controlright">ctrl</div>
        </div>
    </div>
</div>

<!-- Test-complete popup: roast + WPM + accuracy. Enter opens the full report. -->
<div class="finish-backdrop" id="finish-backdrop" role="dialog" aria-modal="true" aria-labelledby="finish-roast">
    <div class="finish-card">
        <div class="finish-kicker" id="finish-kicker">test complete</div>
        <div class="finish-stats">
            <div class="finish-stat">
                <div class="finish-stat-val" id="finish-wpm">0</div>
                <div class="finish-stat-lbl">wpm</div>
            </div>
            <div class="finish-stat-sep"></div>
            <div class="finish-stat">
                <div class="finish-stat-val" id="finish-acc">0%</div>
                <div class="finish-stat-lbl">accuracy</div>
            </div>
        </div>
        <p class="finish-roast" id="finish-roast"></p>
        <div class="finish-actions">
            <button type="button" class="btn btn-custom-accent px-4 py-2" id="finish-report-btn">
                full report <kbd>enter</kbd>
            </button>
            <button type="button" class="btn btn-custom px-4 py-2" id="finish-retry-btn">
                go again <kbd>esc</kbd>
            </button>
        </div>
        <div class="finish-save-note" id="finish-save-note"></div>
    </div>
</div>

<!-- Load Typing Logic Scripts -->
<script src="<?= $base_path ?>/assets/js/roasts.js?v=<?= time() ?>"></script>
<script src="<?= $base_path ?>/assets/js/typing.js?v=<?= time() ?>"></script>

<?php require_once dirname(__FILE__) . '/includes/footer.php'; ?>
