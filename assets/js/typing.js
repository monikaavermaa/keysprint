// KeySprint Typing Speed Engine

const wordList = [
    "the", "be", "to", "of", "and", "a", "in", "that", "have", "i", 
    "it", "for", "not", "on", "with", "he", "as", "you", "do", "at", 
    "this", "but", "his", "by", "from", "they", "we", "say", "her", "she", 
    "or", "an", "will", "my", "one", "all", "would", "there", "their", "what", 
    "so", "up", "out", "if", "about", "who", "get", "which", "go", "me", 
    "when", "make", "can", "like", "time", "no", "just", "him", "know", "take", 
    "people", "into", "year", "your", "good", "some", "could", "them", "see", "other", 
    "than", "then", "now", "look", "only", "come", "its", "over", "think", "also", 
    "back", "after", "use", "two", "how", "our", "work", "first", "well", "way", 
    "even", "new", "want", "because", "any", "these", "give", "day", "most", "us",
    "write", "our", "under", "name", "very", "through", "just", "form", "sentence", "great",
    "think", "say", "help", "low", "line", "differ", "turn", "cause", "much", "mean",
    "before", "move", "right", "boy", "old", "too", "same", "tell", "does", "set",
    "three", "want", "air", "well", "also", "play", "small", "end", "put", "home",
    "read", "hand", "port", "large", "spell", "add", "even", "land", "here", "must",
    "big", "high", "such", "follow", "act", "why", "ask", "men", "change", "went",
    "light", "kind", "off", "need", "house", "picture", "try", "us", "again", "animal",
    "point", "mother", "world", "near", "build", "self", "earth", "father", "head", "stand",
    "own", "page", "should", "country", "found", "answer", "school", "grow", "study", "still",
    "learn", "plant", "cover", "food", "sun", "four", "between", "state", "keep", "eye",
    "never", "last", "let", "thought", "city", "tree", "cross", "farm", "start", "might",
    "story", "saw", "far", "sea", "draw", "left", "late", "run", "dont", "while",
    "press", "close", "night", "real", "life", "few", "north", "open", "seem", "together",
    "next", "white", "children", "begin", "got", "walk", "example", "ease", "paper", "group",
    "always", "music", "those", "both", "mark", "often", "letter", "until", "mile", "river"
];

// State variables
let currentMode = 'time'; // 'time' or 'words'
let currentDuration = 30; // 15, 30, 60, 120
let currentWordCount = 25; // 10, 25, 50, 100
let testActive = false;
let testCompleted = false;

let timeRemaining = 30;
let timerInterval = null;
let startTime = null;

let generatedWords = [];
let wordIndex = 0;
let letterIndex = 0;

// Stats tracking
let correctChars = 0;
let incorrectChars = 0;
let totalTypedChars = 0;
let rawCharsTyped = 0;
let wpmHistory = [];
let errorHistory = [];
let secondsHistory = [];
let mistypedWords = [];
let missedCharacters = {};
let wordMetaData = [];
let keyStats = {};
let wordStartTime = null;
let wordTimings = [];
let lastKeystrokeTime = null;
let keystrokeIntervals = [];
let pausesCount = 0;
let backspaceCount = 0;

// Finish popup / background save state
let finishOpen = false;
let finishOpenedAt = 0;
let reportUrl = null;        // where "full report" goes once the save has settled
let reportRequested = false; // user pressed Enter before the save came back
let textRequestToken = 0;    // ignores stale get_typing_text.php responses

// DOM Elements
const wordsBox = document.getElementById('words-box');
const wordsWrapper = document.getElementById('words-wrapper');
const caret = document.getElementById('caret');
const textCapture = document.getElementById('text-capture');
const timerDisplay = document.getElementById('timer-display');
const wpmDisplay = document.getElementById('wpm-display');
const accDisplay = document.getElementById('acc-display');
const charsDisplay = document.getElementById('chars-display');
const errorsDisplay = document.getElementById('errors-display');
const restartBtn = document.getElementById('restart-btn');
const settingsBar = document.getElementById('settings-bar');
const focusOverlay = document.getElementById('focus-overlay');
const timeOptions = document.getElementById('time-options');
const wordsOptions = document.getElementById('words-options');
const quoteOptions = document.getElementById('quote-options');
const codeOptions = document.getElementById('code-options');
const extraSettingsToggle = document.getElementById('extra-settings-toggle');
const extraSettingsPanel = document.getElementById('extra-settings-panel');
const closeExtraSettings = document.getElementById('close-extra-settings');
const customTextPanel = document.getElementById('custom-text-panel');
const customTextInput = document.getElementById('custom-text-input');
const savedCustomSelect = document.getElementById('saved-custom-select');
const btnSaveCustom = document.getElementById('btn-save-custom');
const btnApplyCustom = document.getElementById('btn-apply-custom');
const settingSoundKeypress = document.getElementById('setting-sound-keypress');
const settingSoundError = document.getElementById('setting-sound-error');
const settingKeyboardVisual = document.getElementById('setting-keyboard-visual');
const virtualKeyboard = document.getElementById('virtual-keyboard');
const audioClick = document.getElementById('audio-click');
const audioError = document.getElementById('audio-error');
const audioDing = document.getElementById('audio-ding');
const typingStage = document.getElementById('typing-stage');
const challengeStrip = document.getElementById('challenge-strip');
const challengeTitle = document.getElementById('challenge-title');
const finishBackdrop = document.getElementById('finish-backdrop');
const finishKicker = document.getElementById('finish-kicker');
const finishWpm = document.getElementById('finish-wpm');
const finishAcc = document.getElementById('finish-acc');
const finishRoast = document.getElementById('finish-roast');
const finishReportBtn = document.getElementById('finish-report-btn');
const finishRetryBtn = document.getElementById('finish-retry-btn');
const finishSaveNote = document.getElementById('finish-save-note');

const FINITE_MODES = ['words', 'quote', 'code', 'custom', 'challenge'];

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    initSettings();
    applyUrlPreset();
    resetTest();
    setupEventListeners();
});

// Turn a block of text into the word list the engine types through.
// Line breaks and leading indentation are kept as metadata so code keeps its shape.
function setWordsFromText(rawText) {
    const lines = String(rawText).replace(/\r/g, '').split('\n');
    generatedWords = [];
    wordMetaData = [];

    lines.forEach((line) => {
        if (line.trim().length === 0) return;
        const words = line.trim().split(/\s+/);
        const indentSpaces = line.match(/^\s*/)[0].replace(/\t/g, '    ').length;
        const startsNewLine = generatedWords.length > 0;

        words.forEach((word, wordIdx) => {
            generatedWords.push(word);
            wordMetaData.push({
                isNewLine: (wordIdx === 0 && startsNewLine),
                indent: (wordIdx === 0) ? indentSpaces : 0
            });
        });
    });
}

// Switch mode: highlights the option, shows the matching sub-options.
// Does not reset the test, callers do that.
function setMode(mode) {
    const opt = document.querySelector(`#mode-selector .settings-option[data-mode="${mode}"]`);
    if (!opt) return false;

    document.querySelectorAll('#mode-selector .settings-option').forEach(o => o.classList.remove('active'));
    opt.classList.add('active');
    currentMode = mode;

    timeOptions.classList.add('d-none');
    wordsOptions.classList.add('d-none');
    quoteOptions.classList.add('d-none');
    codeOptions.classList.add('d-none');
    customTextPanel.classList.add('d-none');
    if (challengeStrip) challengeStrip.classList.add('d-none');

    if (mode === 'time') {
        timeOptions.classList.remove('d-none');
    } else if (mode === 'words') {
        wordsOptions.classList.remove('d-none');
    } else if (mode === 'quote') {
        quoteOptions.classList.remove('d-none');
    } else if (mode === 'code') {
        codeOptions.classList.remove('d-none');
    } else if (mode === 'custom') {
        customTextPanel.classList.remove('d-none');
        // Don't carry the previous mode's words into custom mode
        generatedWords = [];
        wordMetaData = [];
        loadSavedCustomTexts();
    } else if (mode === 'challenge') {
        if (challengeStrip) challengeStrip.classList.remove('d-none');
    }

    // Code-shaped texts have real line breaks, show one more row of them
    if (typingStage) {
        typingStage.classList.toggle('stage-tall', mode === 'code' || mode === 'challenge' || mode === 'custom');
    }
    return true;
}

// Mark one option inside a sub-options group as the active one
function setGroupValue(groupEl, value) {
    const target = groupEl.querySelector(`.settings-option[data-value="${value}"]`);
    if (!target) return false;
    groupEl.querySelectorAll('.settings-option').forEach(o => o.classList.remove('active'));
    target.classList.add('active');
    return true;
}

// Lets other pages deep-link into a setup, e.g. typing.php?mode=time&value=60,
// typing.php?mode=code&value=python, or typing.php?drill=1 (weak-spot drill from the report).
function applyUrlPreset() {
    const params = new URLSearchParams(window.location.search);

    if (params.get('drill') === '1') {
        let drillText = '';
        try { drillText = sessionStorage.getItem('keysprint_drill') || ''; } catch (e) {}
        if (drillText.trim().length > 0) {
            setMode('custom');
            customTextInput.value = drillText;
            setWordsFromText(drillText);
            return;
        }
    }

    const mode = params.get('mode');
    const value = params.get('value');
    if (!mode || !setMode(mode)) return;

    if (mode === 'time' && value && setGroupValue(timeOptions, value)) {
        currentDuration = parseInt(value, 10);
    } else if (mode === 'words' && value && setGroupValue(wordsOptions, value)) {
        currentWordCount = parseInt(value, 10);
    } else if (mode === 'quote' && value) {
        setGroupValue(quoteOptions, value);
    } else if (mode === 'code' && value) {
        setGroupValue(codeOptions, value);
    }
}

// Settings Selection Logic
function initSettings() {
    // 1. Initial configuration load from localStorage
    const soundKeypress = localStorage.getItem('keysprint-sound-keypress') || 'on';
    const soundError = localStorage.getItem('keysprint-sound-error') || 'on';
    const keyboardVisual = localStorage.getItem('keysprint-keyboard-visual') || 'on';

    if (settingSoundKeypress) settingSoundKeypress.value = soundKeypress;
    if (settingSoundError) settingSoundError.value = soundError;
    if (settingKeyboardVisual) {
        settingKeyboardVisual.value = keyboardVisual;
        if (keyboardVisual === 'on') {
            virtualKeyboard.classList.remove('d-none');
        } else {
            virtualKeyboard.classList.add('d-none');
        }
    }

    // 2. Mode switcher
    document.querySelectorAll('#mode-selector .settings-option').forEach(opt => {
        opt.addEventListener('click', () => {
            setMode(opt.getAttribute('data-mode'));
            resetTest();
        });
    });

    // 3. Sub-configs selectors
    timeOptions.querySelectorAll('.settings-option').forEach(opt => {
        opt.addEventListener('click', () => {
            timeOptions.querySelectorAll('.settings-option').forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            currentDuration = parseInt(opt.getAttribute('data-value'));
            resetTest();
        });
    });

    wordsOptions.querySelectorAll('.settings-option').forEach(opt => {
        opt.addEventListener('click', () => {
            wordsOptions.querySelectorAll('.settings-option').forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            currentWordCount = parseInt(opt.getAttribute('data-value'));
            resetTest();
        });
    });

    quoteOptions.querySelectorAll('.settings-option').forEach(opt => {
        opt.addEventListener('click', () => {
            quoteOptions.querySelectorAll('.settings-option').forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            resetTest();
        });
    });

    codeOptions.querySelectorAll('.settings-option').forEach(opt => {
        opt.addEventListener('click', () => {
            codeOptions.querySelectorAll('.settings-option').forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
            resetTest();
        });
    });

    // 4. Sound & Keyboard settings togglers
    if (extraSettingsToggle) {
        extraSettingsToggle.addEventListener('click', () => {
            extraSettingsPanel.classList.toggle('d-none');
        });
    }

    if (closeExtraSettings) {
        closeExtraSettings.addEventListener('click', () => {
            extraSettingsPanel.classList.add('d-none');
        });
    }

    if (settingSoundKeypress) {
        settingSoundKeypress.addEventListener('change', () => {
            localStorage.setItem('keysprint-sound-keypress', settingSoundKeypress.value);
        });
    }

    if (settingSoundError) {
        settingSoundError.addEventListener('change', () => {
            localStorage.setItem('keysprint-sound-error', settingSoundError.value);
        });
    }

    if (settingKeyboardVisual) {
        settingKeyboardVisual.addEventListener('change', () => {
            const val = settingKeyboardVisual.value;
            localStorage.setItem('keysprint-keyboard-visual', val);
            if (val === 'on') {
                virtualKeyboard.classList.remove('d-none');
            } else {
                virtualKeyboard.classList.add('d-none');
            }
        });
    }

    // 5. Custom text panel handlers
    if (btnApplyCustom) {
        btnApplyCustom.addEventListener('click', () => {
            const rawText = customTextInput.value;
            if (rawText.trim().length === 0) {
                if (window.SmartAlerts) {
                    window.SmartAlerts.showCustom("Please paste or select some text first.", "warning", "Input Empty");
                } else {
                    alert("Please paste or select some text first.");
                }
                return;
            }
            
            setWordsFromText(rawText);

            resetTest();
            focusInput();
        });
    }

    if (savedCustomSelect) {
        savedCustomSelect.addEventListener('change', () => {
            const opt = savedCustomSelect.options[savedCustomSelect.selectedIndex];
            if (opt && opt.value) {
                // Set input value
                customTextInput.value = opt.getAttribute('data-content');
            }
        });
    }

    if (btnSaveCustom) {
        btnSaveCustom.addEventListener('click', () => {
            const rawText = customTextInput.value.trim();
            if (rawText.length === 0) {
                if (window.SmartAlerts) {
                    window.SmartAlerts.showCustom("Please input some custom text to save.", "warning", "Input Empty");
                } else {
                    alert("Please input some custom text to save.");
                }
                return;
            }
            
            const title = prompt("Enter a title for this custom text:", "My Custom Snippet");
            if (!title) return;

            // Post via AJAX to save_custom_text.php
            fetch('save_custom_text.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ title: title, content: rawText })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (window.SmartAlerts) {
                        window.SmartAlerts.showCustom("Custom text saved successfully!", "success", "Snippet Saved");
                    } else {
                        alert("Custom text saved successfully!");
                    }
                    loadSavedCustomTexts();
                } else {
                    if (window.SmartAlerts) {
                        window.SmartAlerts.showCustom("Failed to save: " + data.message, "error", "Save Failed");
                    } else {
                        alert("Failed to save: " + data.message);
                    }
                }
            })
            .catch(err => {
                console.error("Save error:", err);
                if (window.SmartAlerts) {
                    window.SmartAlerts.showCustom("Connection error: failed to save custom text.", "error", "Connection Error");
                } else {
                    alert("Connection error: failed to save custom text.");
                }
            });
        });
    }
}

// Generate random words list
function generateWords() {
    generatedWords = [];
    wordMetaData = [];
    const targetLength = currentMode === 'time' ? 100 : currentWordCount; // Generate plenty if time mode
    
    // In time mode, generate enough words, we'll append more dynamically if needed
    for (let i = 0; i < targetLength; i++) {
        const randIndex = Math.floor(Math.random() * wordList.length);
        generatedWords.push(wordList[randIndex]);
        wordMetaData.push({ isNewLine: false, indent: 0 });
    }
}

// Render words inside container
function renderWords() {
    wordsWrapper.innerHTML = '';
    generatedWords.forEach((word, wIdx) => {
        const meta = wordMetaData[wIdx] || { isNewLine: false, indent: 0 };
        
        // If it starts a new line, append a line break divider
        if (meta.isNewLine) {
            const brDiv = document.createElement('div');
            brDiv.className = 'line-break';
            wordsWrapper.appendChild(brDiv);
        }
        
        const wordDiv = document.createElement('div');
        wordDiv.className = 'word' + (wIdx === 0 ? ' active' : '');
        wordDiv.id = `w-${wIdx}`;
        
        if (meta.indent > 0) {
            wordDiv.style.marginLeft = `${meta.indent * 0.6}em`;
        }
        
        // Append characters
        for (let lIdx = 0; lIdx < word.length; lIdx++) {
            const letterSpan = document.createElement('span');
            letterSpan.className = 'letter';
            letterSpan.textContent = word[lIdx];
            letterSpan.id = `w-${wIdx}-l-${lIdx}`;
            wordDiv.appendChild(letterSpan);
        }
        wordsWrapper.appendChild(wordDiv);
    });
}

let idleTimer = null;

// Reset everything to start state
function resetTest() {
    if (idleTimer) clearTimeout(idleTimer);
    clearInterval(timerInterval);
    timerInterval = null;
    testActive = false;
    testCompleted = false;
    hideFinishPopup();
    caret.classList.remove('d-none');
    
    // Idle alert check: trigger if user does not type for 20 seconds
    idleTimer = setTimeout(() => {
        if (!testActive && !testCompleted && window.SmartAlerts) {
            window.SmartAlerts.show('idle', 'warning', 'Idle Alert');
        }
    }, 20000);

    wordIndex = 0;
    letterIndex = 0;
    correctChars = 0;
    incorrectChars = 0;
    totalTypedChars = 0;
    rawCharsTyped = 0;
    wpmHistory = [];
    errorHistory = [];
    secondsHistory = [];
    mistypedWords = [];
    missedCharacters = {};
    keyStats = {};
    wordStartTime = null;
    wordTimings = [];
    lastKeystrokeTime = null;
    keystrokeIntervals = [];
    pausesCount = 0;
    backspaceCount = 0;
    
    // UI resets
    document.body.classList.remove('focus-active');
    wordsWrapper.style.top = '0px';
    textCapture.value = '';
    
    wpmDisplay.textContent = '0';
    accDisplay.textContent = '100%';
    charsDisplay.textContent = '0';
    errorsDisplay.textContent = '0';
    
    if (currentMode === 'time' || currentMode === 'words') {
        generateWords();
        renderWords();
        updateNextKeyHighlight();
    } else if (currentMode === 'custom') {
        if (!generatedWords || generatedWords.length === 0) {
            generatedWords = ["paste", "your", "own", "text", "to", "start"];
        }
        renderWords();
        updateNextKeyHighlight();
    } else {
        loadTextData();
    }
    
    if (currentMode === 'time') {
        timeRemaining = currentDuration;
        timerDisplay.textContent = timeRemaining;
    } else {
        updateProgressDisplay();
    }
    
    // Highlight first word
    const firstWord = document.getElementById('w-0');
    if (firstWord) {
        firstWord.classList.add('active');
    }
    
    // Position caret at start
    setTimeout(updateCaretPosition, 10);
    focusInput();
}

// Focus input handler
function focusInput() {
    if (!testCompleted) {
        textCapture.focus();
        caret.classList.add('blink');
        focusOverlay.classList.remove('active');
    }
}

function handleFocusLoss() {
    caret.classList.remove('blink');
    focusOverlay.classList.add('active');
}

// Set up key and mouse events
function setupEventListeners() {
    // Focus capture
    focusOverlay.addEventListener('click', focusInput);
    wordsBox.addEventListener('click', focusInput);
    
    textCapture.addEventListener('focus', () => {
        caret.classList.add('blink');
        focusOverlay.classList.remove('active');
    });
    
    textCapture.addEventListener('blur', handleFocusLoss);
    
    // Keystroke listeners
    textCapture.addEventListener('keydown', handleKeyDown);
    textCapture.addEventListener('keyup', (e) => {
        highlightVirtualKey(e.code, false);
    });
    
    // Restart
    restartBtn.addEventListener('click', () => {
        resetTest();
    });
    
    // Finish popup: Enter opens the full report, Esc starts a fresh test.
    // Registered in the capture phase so it wins over the theme palette's Esc handler.
    window.addEventListener('keydown', (e) => {
        if (!finishOpen) return;

        if (e.key === 'Enter') {
            e.preventDefault();
            e.stopImmediatePropagation();
            // Ignore an Enter that was already on its way down when the test ended
            if (performance.now() - finishOpenedAt > 350) openFullReport();
        } else if (e.key === 'Escape') {
            e.preventDefault();
            e.stopImmediatePropagation();
            resetTest();
        } else if (e.key !== 'Tab') {
            // Swallow stray typing so it can't leak into the next test
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }, true);

    if (finishReportBtn) finishReportBtn.addEventListener('click', openFullReport);
    if (finishRetryBtn) finishRetryBtn.addEventListener('click', () => resetTest());

    // Keyboard shortcuts
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            resetTest();
        }
    });
    
    // Window resize adjustment for caret
    window.addEventListener('resize', updateCaretPosition);
}

// Update Caret Position relative to the words display
function updateCaretPosition() {
    if (testCompleted) return;
    
    const currentWordEl = document.getElementById(`w-${wordIndex}`);
    if (!currentWordEl) return;
    
    const currentLetterEl = document.getElementById(`w-${wordIndex}-l-${letterIndex}`);
    caret.classList.remove('blink'); // stop blinking when active typing
    
    // Calculate scroll offset deterministically
    const wordTop = currentWordEl.offsetTop;
    let wrapperScrollTop = 0;
    if (wordTop > 40) {
        wrapperScrollTop = - (wordTop - 10);
    }
    wordsWrapper.style.top = `${wrapperScrollTop}px`;
    
    if (currentLetterEl) {
        // Position caret at the left of the current letter
        caret.style.left = `${currentLetterEl.offsetLeft + currentWordEl.offsetLeft}px`;
        caret.style.top = `${currentLetterEl.offsetTop + currentWordEl.offsetTop + wrapperScrollTop + 4}px`;
        caret.style.height = `${currentLetterEl.offsetHeight - 4}px`;
    } else {
        // Caret is at the end of the word (about to press space)
        const letters = currentWordEl.querySelectorAll('.letter');
        if (letters.length > 0) {
            const lastLetter = letters[letters.length - 1];
            caret.style.left = `${lastLetter.offsetLeft + lastLetter.offsetWidth + currentWordEl.offsetLeft}px`;
            caret.style.top = `${lastLetter.offsetTop + currentWordEl.offsetTop + wrapperScrollTop + 4}px`;
            caret.style.height = `${lastLetter.offsetHeight - 4}px`;
        }
    }
}

// KeyDown handling logic (core typing mechanic)
function handleKeyDown(e) {
    if (testCompleted) {
        e.preventDefault();
        return;
    }
    
    const key = e.key;

    // Track intervals for Focus Score
    if (key.length === 1 || key === ' ' || key === 'Backspace') {
        const nowTime = performance.now();
        if (lastKeystrokeTime !== null) {
            const gap = nowTime - lastKeystrokeTime;
            keystrokeIntervals.push(gap);
            if (gap > 1500) {
                pausesCount++;
            }
        }
        lastKeystrokeTime = nowTime;
        
        if (wordStartTime === null) {
            wordStartTime = nowTime;
        }
    }
    
    // Start test on first key stroke
    // (only once there is text on screen, e.g. not while a challenge is still loading)
    if (!testActive && key.length === 1 && document.getElementById(`w-${wordIndex}`)) {
        if (idleTimer) clearTimeout(idleTimer);
        startTest();
    }
    
    const currentWordEl = document.getElementById(`w-${wordIndex}`);
    if (!currentWordEl) return;
    
    const wordText = generatedWords[wordIndex];
    if (wordText === undefined) return;
    
    // 1. Handle Backspace
    if (key === 'Backspace') {
        e.preventDefault();
        playKeySound(false);
        highlightVirtualKey(e.code, true, false);
        if (testActive) backspaceCount++;
        
        if (letterIndex > 0) {
            // Delete typed character in current word
            letterIndex--;
            const letterEl = document.getElementById(`w-${wordIndex}-l-${letterIndex}`);
            if (letterEl) {
                if (letterEl.classList.contains('extra')) {
                    letterEl.remove();
                } else {
                    if (letterEl.classList.contains('correct')) correctChars = Math.max(0, correctChars - 1);
                    else incorrectChars = Math.max(0, incorrectChars - 1);
                    
                    letterEl.classList.remove('correct', 'incorrect', 'skipped');
                    totalTypedChars = Math.max(0, totalTypedChars - 1);
                }
            }
        } else if (wordIndex > 0) {
            // Go back to previous word if it contains errors
            const prevWordEl = document.getElementById(`w-${wordIndex - 1}`);
            const hasErrors = prevWordEl.querySelectorAll('.letter.incorrect, .letter.extra').length > 0;
            
            if (hasErrors) {
                currentWordEl.classList.remove('active');
                wordIndex--;
                
                const prevWordEl2 = document.getElementById(`w-${wordIndex}`);
                prevWordEl2.classList.add('active');
                
                // Set letter index to last character or extras
                const letters = prevWordEl2.querySelectorAll('.letter');
                letterIndex = letters.length;
            }
        }
        updateCaretPosition();
        updateStats();
        updateNextKeyHighlight();
        return;
    }
    
    // 2. Handle Space (Word boundary)
    if (key === ' ') {
        e.preventDefault();
        
        if (letterIndex === 0) return; // Disallow double spaces
        
        // Mark untyped letters in current word as incorrect
        const letters = currentWordEl.querySelectorAll('.letter:not(.extra)');
        let skippedErrors = 0;
        for (let i = letterIndex; i < letters.length; i++) {
            letters[i].classList.add('incorrect', 'skipped');
            incorrectChars++;
            totalTypedChars++;
            skippedErrors++;
            
            const expectedChar = wordText[i];
            if (expectedChar) {
                const normalizedExpected = expectedChar.toLowerCase();
                if (!keyStats[normalizedExpected]) {
                    keyStats[normalizedExpected] = { used: 0, errors: 0 };
                }
                keyStats[normalizedExpected].used++;
                keyStats[normalizedExpected].errors++;
                
                missedCharacters[expectedChar] = (missedCharacters[expectedChar] || 0) + 1;
            }
        }
        if (skippedErrors > 0) {
            if (!mistypedWords.includes(wordText)) {
                mistypedWords.push(wordText);
            }
        }
        
        playKeySound(skippedErrors > 0);
        highlightVirtualKey(e.code, true, skippedErrors > 0);
        
        const nowTime = performance.now();
        if (wordStartTime !== null) {
            const durationMs = nowTime - wordStartTime;
            const wordEl = document.getElementById(`w-${wordIndex}`);
            if (wordEl) {
                const totalLetters = wordEl.querySelectorAll('.letter').length;
                const errorLetters = wordEl.querySelectorAll('.letter.incorrect, .letter.extra').length;
                const correctLetters = Math.max(0, totalLetters - errorLetters);
                const wordAcc = totalLetters > 0 ? parseFloat(((correctLetters / totalLetters) * 100).toFixed(1)) : 100;
                
                wordTimings.push({
                    word: wordText,
                    duration_ms: Math.round(durationMs),
                    accuracy: wordAcc,
                    wpm: durationMs > 0 ? Math.round((totalLetters / 5) / (durationMs / 60000)) : 0
                });
            }
        }
        wordStartTime = nowTime;

        // Move to next word
        currentWordEl.classList.remove('active');
        wordIndex++;
        letterIndex = 0;
        
        // Check auto end conditions for words/quotes/code/custom/challenge modes
        const isFiniteMode = FINITE_MODES.includes(currentMode);
        const wordLimit = currentMode === 'words' ? currentWordCount : generatedWords.length;
        if (isFiniteMode && wordIndex >= wordLimit) {
            endTest();
            return;
        }
        
        // If running out of words in time mode, dynamically append some more
        if (currentMode === 'time' && wordIndex >= generatedWords.length - 10) {
            appendMoreWords();
        }
        
        const nextWordEl = document.getElementById(`w-${wordIndex}`);
        if (nextWordEl) {
            nextWordEl.classList.add('active');
        }
        
        updateCaretPosition();
        updateStats();
        updateNextKeyHighlight();
        return;
    }
    
    // 3. Handle Alphanumeric Inputs
    if (key.length === 1) {
        e.preventDefault();
        rawCharsTyped++;
        
        const letters = currentWordEl.querySelectorAll('.letter:not(.extra)');
        let isError = false;
        
        if (letterIndex < wordText.length) {
            // Standard typing inside the target word boundaries
            const letterEl = document.getElementById(`w-${wordIndex}-l-${letterIndex}`);
            const expectedChar = wordText[letterIndex];
            const normalizedExpected = expectedChar.toLowerCase();
            
            if (!keyStats[normalizedExpected]) {
                keyStats[normalizedExpected] = { used: 0, errors: 0 };
            }
            keyStats[normalizedExpected].used++;
            
            if (key === expectedChar) {
                letterEl.classList.add('correct');
                correctChars++;
            } else {
                letterEl.classList.add('incorrect');
                incorrectChars++;
                isError = true;
                
                keyStats[normalizedExpected].errors++;
                
                // Track mistake details
                if (!mistypedWords.includes(wordText)) {
                    mistypedWords.push(wordText);
                }
                missedCharacters[expectedChar] = (missedCharacters[expectedChar] || 0) + 1;
            }
            
            totalTypedChars++;
            letterIndex++;
        } else {
            // Typing extra letters beyond the target word length
            const extraSpan = document.createElement('span');
            extraSpan.className = 'letter incorrect extra';
            extraSpan.textContent = key;
            extraSpan.id = `w-${wordIndex}-l-${letterIndex}`;
            currentWordEl.appendChild(extraSpan);
            
            const normalizedKey = key.toLowerCase();
            if (!keyStats[normalizedKey]) {
                keyStats[normalizedKey] = { used: 0, errors: 0 };
            }
            keyStats[normalizedKey].used++;
            keyStats[normalizedKey].errors++;

            incorrectChars++;
            totalTypedChars++;
            letterIndex++;
            isError = true;

            // Track mistake details
            if (!mistypedWords.includes(wordText)) {
                mistypedWords.push(wordText);
            }
            missedCharacters[key] = (missedCharacters[key] || 0) + 1;
        }
        
        playKeySound(isError);
        highlightVirtualKey(e.code, true, isError);
        
        // Auto-advance if we typed the last letter of the last word in words/quotes/code/custom/challenge modes
        const isFiniteMode = FINITE_MODES.includes(currentMode);
        const wordLimit = currentMode === 'words' ? currentWordCount : generatedWords.length;
        if (isFiniteMode && wordIndex === wordLimit - 1 && letterIndex === wordText.length) {
            endTest();
            return;
        }
        
        updateCaretPosition();
        updateStats();
        updateNextKeyHighlight();
    }
}

// Append more words dynamically (Time mode safety)
function appendMoreWords() {
    const currentLength = generatedWords.length;
    for (let i = 0; i < 50; i++) {
        const randIndex = Math.floor(Math.random() * wordList.length);
        const word = wordList[randIndex];
        generatedWords.push(word);
        
        const wordDiv = document.createElement('div');
        wordDiv.className = 'word';
        wordDiv.id = `w-${currentLength + i}`;
        
        for (let lIdx = 0; lIdx < word.length; lIdx++) {
            const letterSpan = document.createElement('span');
            letterSpan.className = 'letter';
            letterSpan.textContent = word[lIdx];
            letterSpan.id = `w-${currentLength + i}-l-${lIdx}`;
            wordDiv.appendChild(letterSpan);
        }
        wordsWrapper.appendChild(wordDiv);
    }
}

// Start Test Timer
function startTest() {
    testActive = true;
    startTime = Date.now();
    
    // Apply focus layout
    document.body.classList.add('focus-active');
    
    if (currentMode === 'time') {
        // Remaining time comes from the clock, not from counting ticks, so a
        // throttled or backgrounded tab can't stretch a 60s/120s test.
        let lastRecordedSecond = 0;
        timerInterval = setInterval(() => {
            const elapsed = Math.floor((Date.now() - startTime) / 1000);
            if (elapsed === lastRecordedSecond) return;
            lastRecordedSecond = elapsed;

            timeRemaining = Math.max(0, currentDuration - elapsed);
            timerDisplay.textContent = timeRemaining;
            
            updateStats();
            recordProgress();
            
            if (timeRemaining <= 0) {
                endTest();
            }
        }, 250);
    } else {
        // Words Mode counters
        timerInterval = setInterval(() => {
            updateStats();
            recordProgress();
        }, 1000);
    }
}

function recordProgress() {
    if (!testActive) return;
    const timeElapsed = (Date.now() - startTime) / 1000;
    const minutes = timeElapsed / 60;
    
    let wpm = 0;
    if (minutes > 0) {
        wpm = Math.round((correctChars / 5) / minutes);
    }
    
    wpmHistory.push(wpm);
    errorHistory.push(incorrectChars);
    secondsHistory.push(Math.round(timeElapsed));
}

// Calculate & Update live stats
function updateStats() {
    if (!testActive && !testCompleted) return;
    
    const timeElapsed = (Date.now() - startTime) / 1000; // in seconds
    const minutes = timeElapsed / 60;
    
    // Net WPM: (correct characters / 5) / time elapsed in minutes
    let wpm = 0;
    if (minutes > 0) {
        wpm = Math.round((correctChars / 5) / minutes);
    }
    
    // Accuracy
    let acc = 100;
    if (totalTypedChars > 0) {
        acc = Math.round((correctChars / totalTypedChars) * 100);
    }
    
    // Update display
    wpmDisplay.textContent = wpm;
    accDisplay.textContent = `${acc}%`;
    charsDisplay.textContent = correctChars;
    errorsDisplay.textContent = incorrectChars;
    
    if (currentMode !== 'time') {
        updateProgressDisplay();
    }
}

// Word counter shown in place of the clock for every mode that ends on a word count
function updateProgressDisplay() {
    if (currentMode === 'time') return;
    const total = currentMode === 'words' ? currentWordCount : generatedWords.length;
    timerDisplay.textContent = `${Math.min(wordIndex, total)}/${total}`;
}

// End Test
function endTest() {
    clearInterval(timerInterval);
    testActive = false;
    testCompleted = true;
    
    // Play complete sound
    const soundKeypress = localStorage.getItem('keysprint-sound-keypress') || 'on';
    if (soundKeypress === 'on' && audioDing) {
        audioDing.currentTime = 0;
        audioDing.play().catch(err => {});
    }

    // Clear keyboard highlights
    document.querySelectorAll('#virtual-keyboard .key').forEach(el => {
        el.classList.remove('key-active', 'key-error', 'key-next');
    });

    const timeTaken = Math.max(1, Math.round((Date.now() - startTime) / 1000)); // seconds
    const minutes = timeTaken / 60;
    const wpm = Math.round((correctChars / 5) / minutes);
    const acc = totalTypedChars > 0 ? parseFloat(((correctChars / totalTypedChars) * 100).toFixed(2)) : 100;
    
    // Compute rich metadata
    const extraChars = document.querySelectorAll('.letter.extra').length;
    // "missed" = letters skipped by pressing space early. (Counting every untyped
    // letter on screen made this number huge in time mode.)
    const missedChars = document.querySelectorAll('.letter.skipped').length;
    const rawWpm = Math.round((rawCharsTyped / 5) / minutes);
    
    let varianceSum = 0;
    wpmHistory.forEach(w => {
        varianceSum += Math.abs(w - wpm);
    });
    const avgDeviation = wpmHistory.length > 0 ? (varianceSum / wpmHistory.length) : 0;
    const consistency = wpm > 0 ? Math.max(0, Math.round(100 - (avgDeviation / wpm * 100))) : 100;
    
    if (wpmHistory.length === 0) {
        wpmHistory.push(wpm);
        errorHistory.push(incorrectChars);
        secondsHistory.push(timeTaken);
    }
    
    // Log timing for the final word
    const finalNow = performance.now();
    if (wordStartTime !== null && wordIndex < generatedWords.length) {
        const durationMs = finalNow - wordStartTime;
        const wordText = generatedWords[wordIndex];
        const wordEl = document.getElementById(`w-${wordIndex}`);
        if (wordEl) {
            const totalLetters = wordEl.querySelectorAll('.letter').length;
            const errorLetters = wordEl.querySelectorAll('.letter.incorrect, .letter.extra').length;
            const correctLetters = Math.max(0, totalLetters - errorLetters);
            const wordAcc = totalLetters > 0 ? parseFloat(((correctLetters / totalLetters) * 100).toFixed(1)) : 100;
            
            wordTimings.push({
                word: wordText,
                duration_ms: Math.round(durationMs),
                accuracy: wordAcc,
                wpm: durationMs > 0 ? Math.round((totalLetters / 5) / (durationMs / 60000)) : 0
            });
        }
    }

    // Compute typing rhythm and Focus Score
    let rhythmScore = 100;
    if (keystrokeIntervals.length > 0) {
        const avgInterval = keystrokeIntervals.reduce((a, b) => a + b, 0) / keystrokeIntervals.length;
        const intervalVariance = keystrokeIntervals.reduce((a, b) => a + Math.pow(b - avgInterval, 2), 0) / keystrokeIntervals.length;
        const intervalStdDev = Math.sqrt(intervalVariance);
        rhythmScore = Math.max(0, Math.round(100 - (intervalStdDev / 5)));
    }

    let focusScore = Math.round(
        (acc * 0.4) + 
        (consistency * 0.3) + 
        (rhythmScore * 0.2) + 
        (Math.max(0, 100 - (pausesCount * 15)) * 0.1)
    );
    focusScore = Math.min(100, Math.max(0, focusScore));

    const sortedBySlow = [...wordTimings].sort((a, b) => b.duration_ms - a.duration_ms).slice(0, 5);
    const sortedByFast = [...wordTimings].sort((a, b) => b.wpm - a.wpm).slice(0, 5);

    const mistakeAnalytics = {
        mistyped_letters: missedCharacters,
        mistyped_words: mistypedWords,
        slowest_words: sortedBySlow,
        fastest_words: sortedByFast,
        word_details: wordTimings,
        rhythm_score: rhythmScore,
        pauses_count: pausesCount,
        backspace_count: backspaceCount
    };

    const chartData = {
        wpm_history: wpmHistory,
        error_history: errorHistory,
        labels: secondsHistory,
        raw_wpm: rawWpm,
        consistency: consistency,
        correct: correctChars,
        incorrect: Math.max(0, incorrectChars - extraChars - missedChars),
        extra: extraChars,
        missed: missedChars,
        mistyped_words: mistypedWords,
        missed_characters: missedCharacters,
        focus_score: focusScore,
        rhythm_score: rhythmScore,
        key_stats: keyStats // per-test key stats, so the report heatmap really is "this test"
    };
    
    // Determine dynamic mode string
    let modeString = `${currentMode}_`;
    if (currentMode === 'time') modeString += currentDuration;
    else if (currentMode === 'words') modeString += currentWordCount;
    else if (currentMode === 'quote') modeString += document.querySelector('#quote-options .settings-option.active').dataset.value;
    else if (currentMode === 'code') modeString += document.querySelector('#code-options .settings-option.active').dataset.value;
    else if (currentMode === 'custom') modeString = 'custom';
    else if (currentMode === 'challenge') modeString = 'challenge';

    // Construct Result Payload
    const payload = {
        wpm: wpm,
        accuracy: acc,
        correct_chars: correctChars,
        incorrect_chars: incorrectChars,
        duration: timeTaken,
        mode: modeString,
        chart_data: JSON.stringify(chartData),
        focus_score: focusScore,
        mistake_analytics: JSON.stringify(mistakeAnalytics),
        key_stats: JSON.stringify(keyStats)
    };
    
    if (currentMode === 'challenge' && window.challengeId) {
        payload.challenge_id = window.challengeId;
    }
    
    caret.classList.add('d-none');

    // Guests have no account to save to, so keep a copy for the report page either way
    try {
        sessionStorage.setItem('last_result', JSON.stringify(payload));
    } catch (e) {}

    // Show the roast straight away; the save runs behind it
    showFinishPopup({
        wpm: wpm,
        acc: acc,
        errors: incorrectChars,
        secs: timeTaken,
        backspaces: backspaceCount,
        mode: currentMode
    });

    reportUrl = null;
    reportRequested = false;

    fetch('save_result.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            settleSave(`results.php?id=${data.id}`, 'saved to your history');
        } else if (data.guest) {
            settleSave('results.php?guest=1', 'guest run, log in to keep your results');
        } else {
            console.error('Result was not saved:', data.message);
            settleSave('results.php?guest=1', 'could not save this run, showing it from this browser');
        }
    })
    .catch(err => {
        console.error('Failed to save via DB, using the local copy', err);
        settleSave('results.php?guest=1', 'could not reach the server, showing it from this browser');
    });
}

// ---- Finish popup ------------------------------------------------------

function showFinishPopup(stats) {
    if (!finishBackdrop) return;

    const roast = window.KeySprintRoast
        ? window.KeySprintRoast.pick(stats)
        : { text: 'Test complete.' };

    const accLabel = Number.isInteger(stats.acc) ? stats.acc : stats.acc.toFixed(1);
    finishWpm.textContent = stats.wpm;
    finishAcc.textContent = `${accLabel}%`;
    finishRoast.textContent = roast.text;
    finishSaveNote.textContent = 'saving...';
    if (finishKicker) {
        finishKicker.textContent = currentMode === 'challenge' ? 'daily challenge complete' : 'test complete';
    }

    finishOpen = true;
    finishOpenedAt = performance.now();
    finishBackdrop.classList.add('show');
    textCapture.blur();
    focusOverlay.classList.remove('active');
    if (finishReportBtn) finishReportBtn.focus({ preventScroll: true });
}

function hideFinishPopup() {
    finishOpen = false;
    reportRequested = false;
    if (finishBackdrop) finishBackdrop.classList.remove('show');
}

// Called once the background save has an answer (saved, guest, or failed)
function settleSave(url, note) {
    reportUrl = url;
    if (finishSaveNote) finishSaveNote.textContent = note;
    if (reportRequested) window.location.href = reportUrl;
}

function openFullReport() {
    if (!finishOpen) return;
    if (reportUrl) {
        window.location.href = reportUrl;
        return;
    }
    // Save still in flight: go as soon as it lands
    reportRequested = true;
    if (finishSaveNote) finishSaveNote.textContent = 'saving, opening your report...';
}

function loadTextData() {
    if (currentMode === 'time' || currentMode === 'words') {
        generateWords();
        renderWords();
        updateNextKeyHighlight();
        return;
    }
    
    let url = `get_typing_text.php?mode=${currentMode}`;
    if (currentMode === 'quote') {
        const len = document.querySelector('#quote-options .settings-option.active').dataset.value;
        url += `&length=${len}`;
    } else if (currentMode === 'code') {
        const lang = document.querySelector('#code-options .settings-option.active').dataset.value;
        url += `&language=${lang}`;
    }
    
    wordsWrapper.innerHTML = '<div class="text-accent text-center w-100 py-3"><div class="spinner-border text-accent spinner-border-sm me-2"></div>Loading test text...</div>';
    generatedWords = [];
    wordMetaData = [];
    if (currentMode === 'challenge' && challengeTitle) challengeTitle.textContent = 'loading...';

    // If the mode changes while this request is in flight, drop its answer
    const token = ++textRequestToken;
    const requestedMode = currentMode;

    fetch(url)
    .then(res => res.json())
    .then(data => {
        if (token !== textRequestToken || requestedMode !== currentMode) return;

        if (data.success) {
            setWordsFromText(data.text);

            if (currentMode === 'challenge') {
                window.challengeId = data.challenge_id || null;
                if (challengeTitle) challengeTitle.textContent = data.title || "today's text";
            }
            
            renderWords();
            updateProgressDisplay();
            updateCaretPosition();
            updateNextKeyHighlight();
        } else {
            wordsWrapper.innerHTML = `<div class="text-error text-center w-100 py-3">Error: ${data.message}</div>`;
        }
    })
    .catch(err => {
        if (token !== textRequestToken) return;
        console.error(err);
        wordsWrapper.innerHTML = `<div class="text-error text-center w-100 py-3">Connection error: failed to load test text</div>`;
    });
}

function highlightVirtualKey(code, isActive, isError = false) {
    if (!virtualKeyboard || virtualKeyboard.classList.contains('d-none')) return;
    
    let keyId = 'key-' + code.toLowerCase();
    if (code.startsWith('Key')) {
        keyId = 'key-' + code.substring(3).toLowerCase();
    } else if (code.startsWith('Digit')) {
        keyId = 'key-' + code.substring(5);
    } else if (code === 'Space') {
        keyId = 'key-space';
    } else {
        const customMap = {
            'minus': 'key-minus',
            'equal': 'key-equal',
            'bracketleft': 'key-bracketleft',
            'bracketright': 'key-bracketright',
            'backslash': 'key-backslash',
            'semicolon': 'key-semicolon',
            'quote': 'key-quote',
            'comma': 'key-comma',
            'period': 'key-period',
            'slash': 'key-slash',
            'backspace': 'key-backspace',
            'tab': 'key-tab',
            'enter': 'key-enter',
            'escape': 'key-escape',
            'capslock': 'key-capslock',
            'shiftleft': 'key-shiftleft',
            'shiftright': 'key-shiftright',
            'controlleft': 'key-control',
            'controlright': 'key-controlright',
            'altleft': 'key-alt',
            'altright': 'key-altright'
        };
        const clean = code.toLowerCase();
        if (customMap[clean]) {
            keyId = customMap[clean];
        }
    }

    const keyEl = document.getElementById(keyId);
    if (keyEl) {
        if (isActive) {
            if (isError) {
                keyEl.classList.add('key-error');
            } else {
                keyEl.classList.add('key-active');
            }
        } else {
            keyEl.classList.remove('key-active', 'key-error');
        }
    }
}

function updateNextKeyHighlight() {
    if (!virtualKeyboard || virtualKeyboard.classList.contains('d-none')) return;
    
    document.querySelectorAll('#virtual-keyboard .key').forEach(el => {
        el.classList.remove('key-next');
    });

    if (testCompleted || wordIndex >= generatedWords.length) return;

    const wordText = generatedWords[wordIndex];
    let nextChar = '';
    
    if (letterIndex < wordText.length) {
        nextChar = wordText[letterIndex].toLowerCase();
    } else {
        nextChar = ' ';
    }

    let keyId = '';
    if (nextChar === ' ') {
        keyId = 'key-space';
    } else if (/[a-z]/.test(nextChar)) {
        keyId = 'key-' + nextChar;
    } else if (/[0-9]/.test(nextChar)) {
        keyId = 'key-' + nextChar;
    } else {
        const punctuationMap = {
            '-': 'key-minus',
            '=': 'key-equal',
            '[': 'key-bracketleft',
            ']': 'key-bracketright',
            '\\': 'key-backslash',
            ';': 'key-semicolon',
            "'": 'key-quote',
            ',': 'key-comma',
            '.': 'key-period',
            '/': 'key-slash'
        };
        if (punctuationMap[nextChar]) {
            keyId = punctuationMap[nextChar];
        }
    }

    const keyEl = document.getElementById(keyId);
    if (keyEl) {
        keyEl.classList.add('key-next');
    }
}

function playKeySound(isError = false) {
    if (isError) {
        const soundError = localStorage.getItem('keysprint-sound-error') || 'on';
        if (soundError === 'on' && audioError) {
            audioError.currentTime = 0;
            audioError.play().catch(err => {});
        }
    } else {
        const soundKeypress = localStorage.getItem('keysprint-sound-keypress') || 'on';
        if (soundKeypress === 'on' && audioClick) {
            audioClick.currentTime = 0;
            audioClick.play().catch(err => {});
        }
    }
}

function loadSavedCustomTexts() {
    const savedCustomSelect = document.getElementById('saved-custom-select');
    if (!savedCustomSelect) return;

    fetch('get_custom_texts.php')
    .then(res => res.json())
    .then(data => {
        if (data.success && data.texts) {
            savedCustomSelect.innerHTML = '<option value="">-- select favorite text --</option>';
            data.texts.forEach(t => {
                const opt = document.createElement('option');
                opt.value = t.id;
                opt.textContent = t.title;
                opt.setAttribute('data-content', t.content);
                savedCustomSelect.appendChild(opt);
            });
        }
    })
    .catch(err => console.error("Error loading custom texts:", err));
}
