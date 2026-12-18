/**
 * KeySprint Interactive Smart Alert System
 * Displays short, witty, sarcastic, and contextual messages in the top-right corner.
 */
(function() {
    // 1. Categorized notification messages
    const ALERT_MESSAGES = {
        idle: [
            "Congratulations. You stared at the screen professionally.",
            "Keyboard is wondering if it's on vacation.",
            "That was some world-class procrastination.",
            "You're breaking records... for doing absolutely nothing.",
            "Your fingers filed for unemployment.",
            "Blink twice if you're waiting for motivation.",
            "Even the cursor gave up.",
            "We timed your hesitation perfectly.",
            "Outstanding commitment to inactivity.",
            "Speed: 0 WPM. Confidence: impressive."
        ],
        excellent: [
            "Okay... who are you trying to impress?",
            "Keyboard approved.",
            "That was ridiculously clean.",
            "Smooth. Very smooth.",
            "Your keyboard deserves a high five.",
            "Blink and you missed that test.",
            "Certified speed demon.",
            "You're making the rest of us look bad.",
            "Clean enough to frame it.",
            "That was satisfying to watch."
        ],
        good: [
            "Nice run. One more and you'll beat your best.",
            "Looking consistent.",
            "Small improvements become big wins.",
            "Your keyboard trusts you now.",
            "Not bad. Not bad at all.",
            "Momentum detected.",
            "You're getting warmer.",
            "Keep cooking."
        ],
        low_accuracy: [
            "Accuracy called. It wants attention.",
            "Slow down. Your keyboard isn't running away.",
            "Less panic, more precision.",
            "Those typos have families.",
            "Accuracy is a feature, not a suggestion.",
            "Your Backspace key deserves overtime pay.",
            "Close enough only works in horseshoes.",
            "Try reading before racing."
        ],
        high_errors: [
            "Backspace is carrying the entire team.",
            "Your keyboard survived somehow.",
            "Those letters never asked to be rearranged.",
            "That's one creative spelling session.",
            "Mistakes were made. Many of them.",
            "The dictionary is disappointed.",
            "Chaos... but make it typing.",
            "That paragraph has trust issues now."
        ],
        personal_best: [
            "Personal Best Unlocked!",
            "You're officially faster than yesterday's version of yourself.",
            "New record. Screenshot it.",
            "Someone's been practicing.",
            "Growth looks good on you.",
            "The graph likes this.",
            "That's the improvement we like to see.",
            "Your future self says thanks."
        ],
        long_session: [
            "Touch grass... after one more test.",
            "Water break unlocked.",
            "Your keyboard needs hydration too.",
            "Stretch your fingers.",
            "Consistency > Perfection.",
            "Your dedication has been noted.",
            "Keep going, but don't forget to blink."
        ],
        streak: [
            "Streak preserved.",
            "Discipline is looking good on you.",
            "Future you appreciates today's effort.",
            "Another day, another improvement.",
            "Habit > Motivation.",
            "You're building something here.",
            "One day closer to mastery."
        ],
        comeback: [
            "Welcome back. The keyboard missed you.",
            "Look who decided to practice.",
            "Nice of you to join us.",
            "Let's pretend you never left.",
            "Time to shake the rust off.",
            "Ready for round two?"
        ],
        random: [
            "Ctrl + Confidence.",
            "Your keyboard believes in you.",
            "Coffee not included.",
            "Remember to blink.",
            "The spacebar says hello.",
            "Every typo is character development.",
            "You're one test away from \"just one more test.\"",
            "Productivity looks suspicious today.",
            "No keyboards were harmed during this session.",
            "Practice now. Flex later."
        ],
        // Predefined slots for seasonal/special events
        halloween: [
            "Spooky speeds detected! 👻",
            "No tricks, just high WPM treats!",
            "Are those keystrokes, or is a ghost typing? 🎃"
        ],
        newyear: [
            "New Year, New Speed records! 🎆",
            "Resolution #1: Typo reduction.",
            "Starting the year on a fast note!"
        ]
    };

    // 2. State to prevent consecutive repetitions per category
    const lastShownMessages = {};

    // 3. Selection function
    function getMessage(category) {
        const list = ALERT_MESSAGES[category] || ALERT_MESSAGES.random;
        if (list.length <= 1) return list[0] || "";
        
        let chosen = "";
        let attempts = 0;
        do {
            chosen = list[Math.floor(Math.random() * list.length)];
            attempts++;
        } while (chosen === lastShownMessages[category] && attempts < 10);
        
        lastShownMessages[category] = chosen;
        return chosen;
    }

    // 4. Create Toast UI elements
    function ensureContainer() {
        let container = document.getElementById('smart-alert-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'smart-alert-container';
            document.body.appendChild(container);
        }
        return container;
    }

    function dismissToast(toast) {
        if (!toast.parentNode) return;
        toast.classList.remove('show');
        toast.classList.add('hide');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }

    // 5. Expose Global API
    window.SmartAlerts = {
        /**
         * Show alert toast matching a predefined category
         * @param {string} category 
         * @param {string} type - 'info', 'success', 'warning', 'error'
         * @param {string} customTitle - Optional title override
         */
        show(category, type = 'info', customTitle = '') {
            const message = getMessage(category);
            this.showCustom(message, type, customTitle || category);
        },

        /**
         * Show alert toast with a custom string message
         */
        showCustom(message, type = 'info', title = 'Notice') {
            const container = ensureContainer();
            const toast = document.createElement('div');
            toast.className = `smart-toast toast-${type}`;
            
            // Format title
            const formattedTitle = title.replace('_', ' ');

            toast.innerHTML = `
                <div class="smart-toast-content">
                    <div class="smart-toast-title">${formattedTitle}</div>
                    <div class="smart-toast-msg">${message}</div>
                </div>
                <button class="smart-toast-close" aria-label="Close alert">&times;</button>
            `;
            
            container.appendChild(toast);
            
            // Trigger animation
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);

            // Manual Dismiss
            toast.querySelector('.smart-toast-close').addEventListener('click', () => {
                dismissToast(toast);
            });

            // Auto dismiss after 4 to 6 seconds
            const duration = 4000 + Math.random() * 2000;
            setTimeout(() => {
                dismissToast(toast);
            }, duration);
        }
    };
})();
