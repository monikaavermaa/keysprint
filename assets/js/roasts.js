/**
 * KeySprint roasts
 * The line shown on the test-complete popup, next to WPM and accuracy.
 * Picked from what actually happened in the test, so it never praises a
 * 20 WPM run or mocks a clean 90.
 *
 * Placeholders: {wpm} {acc} {errors} {secs} {backspaces}
 */
(function () {
    const ROASTS = {
        // Timer ran out with nothing typed
        zero: [
            "0 WPM. The keyboard is plugged in, right?",
            "You and the keyboard just sat there. Beautiful moment. Zero words though.",
            "A statue would have tied with you. Go again.",
            "That was {secs} seconds of pure meditation. Typing is the other thing."
        ],
        // Accuracy under 70%
        chaos: [
            "{acc}% accuracy. Were you typing, or just cleaning the keyboard?",
            "{errors} mistakes. At this point the typos are the main text.",
            "That wasn't typing, that was a cat walking home across the keys.",
            "{acc}% accuracy. Bold of you to guess every single letter.",
            "Somewhere, an autocorrect just handed in its resignation."
        ],
        // Fast but sloppy: 60+ WPM under 90%
        sloppy_fast: [
            "{wpm} WPM of pure confidence, {acc}% of actual words.",
            "Fast, yes. Correct? {errors} typos would like a word.",
            "You type like you drive in a video game. Quick, and into every wall.",
            "{wpm} WPM. Imagine how fast you'd be if the letters were the right ones.",
            "Speed is there. Accuracy missed the bus by {errors} errors."
        ],
        // Accuracy under 88%
        sloppy: [
            "{acc}% accuracy. The backspace key is right there, it won't bite.",
            "{errors} typos. Your keyboard would like to speak to a manager.",
            "You were not typing the text, you were writing a remix of it.",
            "{acc}%. Close enough is a fine motto for horseshoes, not spelling.",
            "Those {errors} errors didn't type themselves. Slow down a notch."
        ],
        // Slow but spotless
        slow_perfect: [
            "{acc}% accurate at {wpm} WPM. Flawless. Also, the sun has set.",
            "Not one mistake worth mentioning. Carved each letter by hand, did you?",
            "Perfect accuracy. Now try it before the text expires.",
            "{wpm} WPM, zero drama. You are the tortoise. The hare is still laughing."
        ],
        // Under 25 WPM
        slow: [
            "{wpm} WPM. Were you looking for each key personally?",
            "{wpm} WPM. Handwriting it and posting the letter was also an option.",
            "Two fingers, {wpm} WPM, endless courage.",
            "At {wpm} WPM, your coffee went cold before the sentence ended.",
            "{wpm} WPM. Slow and steady wins... well, nothing yet. Keep going."
        ],
        // 80+ WPM and 98%+
        flawless_fast: [
            "{wpm} WPM at {acc}%. Okay, who hurt you into practising this much?",
            "{wpm} WPM, basically no mistakes. Do your fingers pay rent separately?",
            "Fine. That was annoyingly good. Nothing to roast here.",
            "{wpm} WPM and clean. The keyboard is filing for a restraining order.",
            "Show-off. A well-deserved one, but still a show-off."
        ],
        // 80+ WPM
        fast: [
            "{wpm} WPM. Your keyboard just asked for a five minute break.",
            "{wpm} WPM. Somebody clearly has deadlines.",
            "Quick hands. {acc}% says a couple of letters were collateral damage.",
            "{wpm} WPM. Impressive, in a slightly concerning way."
        ],
        // 100% accuracy at normal speed
        perfect: [
            "100% accuracy. Suspiciously well behaved. Now go faster.",
            "Not a single typo. You probably colour inside the lines too.",
            "Perfect score at {wpm} WPM. Safe driver. Find the accelerator next.",
            "100%. The text has no complaints. I have one: {wpm} WPM."
        ],
        // 45 to 79 WPM
        decent: [
            "{wpm} WPM. Respectable. Not legendary, but your emails will arrive on time.",
            "{wpm} WPM at {acc}%. Solid. Like a sensible family car.",
            "Not bad at all. Not screenshot-worthy either. One more run.",
            "{wpm} WPM. You are officially faster than most group project teammates.",
            "Good run. The leaderboard noticed you. Briefly."
        ],
        // 25 to 44 WPM
        average: [
            "{wpm} WPM. Perfectly average, like room temperature tea.",
            "{wpm} WPM. You type the way most people parallel park. It gets done.",
            "Solidly in the middle. The middle is crowded, by the way.",
            "{wpm} WPM at {acc}%. Enough to reply, not enough to win arguments online.",
            "Decent start. Your fingers know the way, they are just walking."
        ]
    };

    // Optional extra line for the harder modes, added only some of the time
    const MODE_TAGS = {
        code: [
            " And yes, the semicolons count.",
            " Brackets are people too.",
            " Stack Overflow can't type it for you."
        ],
        challenge: [
            " That text was built to hurt. It worked.",
            " Today's challenge sends its regards.",
            " The leaderboard has seen this."
        ]
    };

    const lastShown = {};

    function pickFrom(key, list) {
        if (list.length === 1) return list[0];
        let line;
        let tries = 0;
        do {
            line = list[Math.floor(Math.random() * list.length)];
            tries++;
        } while (line === lastShown[key] && tries < 8);
        lastShown[key] = line;
        return line;
    }

    function categoryFor(s) {
        if (s.wpm <= 0 && s.errors === 0) return 'zero';   // nothing typed at all
        if (s.acc < 70) return 'chaos';
        if (s.wpm >= 60 && s.acc < 90) return 'sloppy_fast';
        if (s.acc < 88) return 'sloppy';
        if (s.wpm < 30 && s.acc >= 98) return 'slow_perfect';
        if (s.wpm < 25) return 'slow';
        if (s.wpm >= 80 && s.acc >= 98) return 'flawless_fast';
        if (s.wpm >= 80) return 'fast';
        if (s.acc >= 100) return 'perfect';
        if (s.wpm >= 45) return 'decent';
        return 'average';
    }

    /**
     * @param {{wpm:number, acc:number, errors:number, secs:number, backspaces:number, mode:string}} stats
     * @returns {{category:string, text:string}}
     */
    function pick(stats) {
        const s = Object.assign({ wpm: 0, acc: 100, errors: 0, secs: 0, backspaces: 0, mode: 'time' }, stats);
        const category = categoryFor(s);
        // "1 typos" reads badly, so lines that quote the error count need at least two
        const lines = ROASTS[category].filter(l => s.errors >= 2 || !l.includes('{errors}'));
        let text = pickFrom(category, lines.length ? lines : ROASTS[category]);

        const tags = MODE_TAGS[s.mode];
        if (tags && category !== 'zero' && Math.random() < 0.5) {
            text += pickFrom('tag_' + s.mode, tags);
        }

        const accLabel = Number.isInteger(s.acc) ? String(s.acc) : s.acc.toFixed(1);
        text = text
            .replace(/\{wpm\}/g, s.wpm)
            .replace(/\{acc\}/g, accLabel)
            .replace(/\{errors\}/g, s.errors)
            .replace(/\{secs\}/g, s.secs)
            .replace(/\{backspaces\}/g, s.backspaces);

        return { category, text };
    }

    window.KeySprintRoast = { pick, categoryFor };
})();
