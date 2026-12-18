/**
 * KeySprint coach
 *
 * Reads everything the typing engine recorded for one test (per-second speed,
 * per-key errors, per-word timings, pauses, backspaces) and turns it into a
 * short list of "this is what went wrong, this is how to fix it" items,
 * ordered by how much each one is costing.
 *
 * It runs entirely in the browser on that test's data. No API key, no network.
 *
 * Usage:
 *   const report = KeySprintCoach.analyse({ wpm, acc, duration, mode, chartData, mistakeAnalytics, keyStats });
 *   report.verdict, report.goal, report.next, report.insights[], report.weakKeys[], report.drillText
 */
(function () {
    // Which finger owns which key on a QWERTY layout (touch typing)
    const FINGERS = {
        'left pinky': 'qaz1`',
        'left ring finger': 'wsx2',
        'left middle finger': 'edc3',
        'left index finger': 'rfvtgb45',
        'right index finger': 'yhnujm67',
        'right middle finger': 'ik,8',
        'right ring finger': 'ol.9',
        'right pinky': "p;/0-=[]'\\"
    };

    // Shifted symbols, mapped to the key they live on
    const SHIFTED = {
        '!': '1', '@': '2', '#': '3', '$': '4', '%': '5', '^': '6', '&': '7', '*': '8', '(': '9', ')': '0',
        '_': '-', '+': '=', '{': '[', '}': ']', '|': '\\', ':': ';', '"': "'", '<': ',', '>': '.', '?': '/', '~': '`'
    };

    // Common words used to build a drill around weak letters
    const DRILL_WORDS = (
        'about above across after again against always among answer around because before began begin being below ' +
        'between both bring build carry cause change children city close come could country cover cross different ' +
        'does down draw during each early earth enough even every example eyes face family father feet find first ' +
        'follow food form found four from give good great group grow hand hard have head hear help here high home ' +
        'house idea important into just keep kind know land large last later learn leave left letter life light like ' +
        'line little live long look made make many mean might mile more most mother move much must name near need ' +
        'never next night number often once only open other over page paper part people picture place plant play ' +
        'point put question quick quiet quite read real right river said same school second seem sentence should show ' +
        'side small some something sometimes song soon sound spell start state still stop story study such take talk ' +
        'tell than that their them then there these they thing think this those thought three through time together ' +
        'took tree turn under until upon very walk want watch water went were what when where which while white ' +
        'will with without word work world would write year young zero zone jazz quiz equal expect explain box exact ' +
        'major enjoy object project subject jump jacket junior vivid value view every over river voice visit'
    ).split(' ');

    function fingerFor(key) {
        const base = SHIFTED[key] || String(key).toLowerCase();
        for (const [finger, keys] of Object.entries(FINGERS)) {
            if (keys.includes(base)) return finger;
        }
        return null;
    }

    function median(nums) {
        if (!nums.length) return 0;
        const sorted = [...nums].sort((a, b) => a - b);
        const mid = Math.floor(sorted.length / 2);
        return sorted.length % 2 ? sorted[mid] : (sorted[mid - 1] + sorted[mid]) / 2;
    }

    function plural(n, word) {
        return `${n} ${word}${n === 1 ? '' : 's'}`;
    }

    function listJoin(items) {
        if (items.length <= 1) return items.join('');
        return items.slice(0, -1).join(', ') + ' and ' + items[items.length - 1];
    }

    // Speed in the first and second half of the test, from the cumulative per-second history
    function splitHalves(wpmHistory, labels) {
        const n = Math.min(wpmHistory.length, labels.length);
        if (n < 10) return null;

        const total = labels[n - 1];
        const midIdx = Math.floor(n / 2) - 1;
        const tMid = labels[midIdx];
        if (!total || !tMid || total <= tMid) return null;

        // cumulative wpm = (chars / 5) / (t / 60)  =>  chars = wpm * t / 12
        const charsMid = wpmHistory[midIdx] * tMid / 12;
        const charsEnd = wpmHistory[n - 1] * total / 12;

        const first = Math.round(wpmHistory[midIdx]);
        const second = Math.round(((charsEnd - charsMid) / 5) / ((total - tMid) / 60));
        if (first <= 0 || second < 0) return null;
        return { first, second };
    }

    // Share of the errors that landed in the first / last third of the test
    function errorThirds(errorHistory) {
        const n = errorHistory.length;
        if (n < 9) return null;
        const total = errorHistory[n - 1];
        if (total < 5) return null;
        const a = errorHistory[Math.floor(n / 3) - 1];
        const b = errorHistory[Math.floor((2 * n) / 3) - 1];
        return {
            total,
            first: Math.max(0, a) / total,
            last: Math.max(0, total - b) / total
        };
    }

    function weakKeysFrom(keyStats, missedCharacters) {
        const out = [];
        const stats = keyStats && typeof keyStats === 'object' ? keyStats : {};

        for (const [key, s] of Object.entries(stats)) {
            if (!s || key === ' ') continue;
            const uses = Number(s.used) || 0;
            const errors = Number(s.errors) || 0;
            if (errors >= 2 && uses > 0 && errors / uses >= 0.15) {
                out.push({ key, errors, uses, rate: errors / uses, finger: fingerFor(key) });
            }
        }

        // Older results have no per-key usage counts, only "which letters were missed"
        if (!out.length && missedCharacters && typeof missedCharacters === 'object') {
            for (const [key, count] of Object.entries(missedCharacters)) {
                if (count >= 2 && key !== ' ') {
                    out.push({ key: key.toLowerCase(), errors: count, uses: 0, rate: 0, finger: fingerFor(key) });
                }
            }
        }

        return out.sort((a, b) => b.errors - a.errors || b.rate - a.rate).slice(0, 4);
    }

    function buildDrill(weakKeys, mistypedWords, slowWords) {
        const picked = [];
        const add = (w) => { if (w && !picked.includes(w)) picked.push(w); };

        // The exact words that went wrong, letters only
        const clean = (w) => String(w).toLowerCase().replace(/[^a-z]/g, '');
        mistypedWords.map(clean).filter(w => w.length >= 3).slice(0, 8).forEach(add);
        slowWords.map(clean).filter(w => w.length >= 3).slice(0, 4).forEach(add);

        // Plus common words that lean on each weak letter
        weakKeys.forEach(k => {
            if (!/^[a-z]$/.test(k.key)) return;
            DRILL_WORDS
                .filter(w => w.includes(k.key))
                .sort((a, b) => (b.split(k.key).length - a.split(k.key).length) || a.length - b.length)
                .slice(0, 5)
                .forEach(add);
        });

        if (picked.length < 4) return '';

        // Each word twice, in a different order the second time
        const second = [...picked].reverse();
        return picked.concat(second).slice(0, 36).join(' ');
    }

    function profileFor(wpm, acc) {
        if (wpm <= 0) return ['No words on the board', 'Nothing got typed correctly this round, so there is not much to analyse yet.'];
        if (wpm >= 60 && acc >= 96) return ['Clean and quick', 'Speed and accuracy are both in good shape. What is left is polish.'];
        if (wpm >= 50 && acc < 93) return ['Fast but loose', 'Your hands are quick, but the mistakes are eating a real share of that speed.'];
        if (wpm < 35 && acc >= 96) return ['Careful but slow', 'You rarely miss. The next step is trusting your fingers enough to speed up.'];
        if (wpm < 30 && acc < 90) return ['Still finding the keys', 'Speed and accuracy are both low, which usually means you are looking for keys. That is fixable.'];
        if (acc < 92) return ['Rushing it', 'You are typing a little faster than you can type correctly.'];
        return ['Steady', 'A solid, balanced run. The gains now come from a few specific habits.'];
    }

    function analyse(input) {
        const wpm = Number(input.wpm) || 0;
        const acc = Number(input.acc) || 0;
        const duration = Number(input.duration) || 0;
        const mode = String(input.mode || '');
        const chart = input.chartData || {};
        const mist = input.mistakeAnalytics || {};

        const rawWpm = Number(chart.raw_wpm) || wpm;
        const consistency = chart.consistency === undefined ? 100 : Number(chart.consistency);
        const extra = Number(chart.extra) || 0;
        const missed = Number(chart.missed) || 0;
        const pauses = Number(mist.pauses_count) || 0;
        const backspaces = Number(mist.backspace_count) || 0;
        const wordDetails = Array.isArray(mist.word_details) ? mist.word_details : [];
        const mistypedWords = Array.isArray(chart.mistyped_words) ? chart.mistyped_words : [];
        const missedCharacters = mist.mistyped_letters || chart.missed_characters || {};

        const insights = [];
        const push = (item) => insights.push(Object.assign({ good: false }, item));

        // 1. What the mistakes cost in speed
        const gap = rawWpm - wpm;
        if (gap >= 4 && wpm > 0) {
            push({
                id: 'error_cost',
                impact: 30 + gap * 2,
                title: `Mistakes cost you about ${gap} WPM`,
                why: `Your fingers moved at ${rawWpm} WPM, but only ${wpm} WPM of it was correct. The difference is letters you got wrong, including the ones you went back and fixed.`,
                fix: acc >= 96
                    ? `Your final accuracy is fine, so this is time lost to corrections. Ease off slightly on the words where you usually slip, so there is nothing to go back for.`
                    : `For your next three tests, type about 10% slower than feels natural and aim for 96% or better. Speed that survives at 96% is real speed; it comes back on its own.`
            });
        }

        // 2. Accuracy band
        if (wpm > 0 && acc < 90) {
            push({
                id: 'accuracy_low',
                impact: 45 + (90 - acc) * 3,
                title: `Accuracy is the bottleneck (${acc}%)`,
                why: `Below 90%, roughly one letter in ten is wrong. At that rate you are practising the mistakes as much as the words.`,
                fix: `Do a 25-word test with one rule: no errors, however slow. Do not move to a harder mode until that test reads 95%+ twice in a row.`
            });
        } else if (wpm > 0 && acc < 95) {
            push({
                id: 'accuracy_mid',
                impact: 22 + (95 - acc) * 3,
                title: `Accuracy is close, not there yet (${acc}%)`,
                why: `95% is the line where errors stop interrupting your rhythm. You are ${(95 - acc).toFixed(1).replace(/\.0$/, '')} points under it.`,
                fix: `Look at the word, not your hands, and finish each word before your eyes jump ahead. Fix a wrong letter immediately instead of after the word.`
            });
        }

        // 3. Weak keys
        const perTestKeys = (chart.key_stats && Object.keys(chart.key_stats).length) ? chart.key_stats : input.keyStats;
        const weakKeys = weakKeysFrom(perTestKeys, missedCharacters);
        if (weakKeys.length) {
            const totalErr = weakKeys.reduce((n, k) => n + k.errors, 0);
            const described = weakKeys.map(k => k.uses
                ? `"${k.key}" (${k.errors} of ${k.uses} wrong)`
                : `"${k.key}" (${k.errors} misses)`);
            const fingers = [...new Set(weakKeys.map(k => k.finger).filter(Boolean))];
            const fingerLine = fingers.length === 1
                ? `They all belong to your ${fingers[0]}, so it is one finger to retrain, not several.`
                : (fingers.length ? `They sit under your ${listJoin(fingers)}.` : '');
            push({
                id: 'weak_keys',
                impact: 18 + totalErr * 4,
                title: weakKeys.length === 1 ? `One key keeps tripping you: "${weakKeys[0].key}"` : `${weakKeys.length} keys keep tripping you`,
                why: `Most of your misses were on ${listJoin(described)}. ${fingerLine}`.trim(),
                fix: `Rest on the home row (A S D F, J K L ;) and reach for these keys with the finger that owns them, then come back. The "practise my weak spots" drill on this page is built from exactly these letters.`
            });
        }

        // 4. Pacing: first half vs second half
        const halves = splitHalves(chart.wpm_history || [], chart.labels || []);
        if (halves) {
            if (halves.second < halves.first * 0.88) {
                const drop = halves.first - halves.second;
                push({
                    id: 'fade',
                    impact: 15 + drop * 1.5,
                    title: `You faded in the second half`,
                    why: `You started at ${halves.first} WPM and finished at ${halves.second} WPM, a drop of ${drop}. That is a sprint start you could not hold.`,
                    fix: `Open at about 90% of your top speed and keep your shoulders and wrists loose. Longer tests (60s and 120s) train exactly this, so mix them in.`
                });
            } else if (halves.second > halves.first * 1.15) {
                push({
                    id: 'slow_start',
                    impact: 12 + (halves.second - halves.first),
                    title: `Slow start, strong finish`,
                    why: `First half ${halves.first} WPM, second half ${halves.second} WPM. You needed a while to warm up, and that warm-up is counted in your score.`,
                    fix: `Do one throwaway 15-second test before the one that matters, and read the first three words before you press the first key.`
                });
            } else if (duration >= 30) {
                push({
                    id: 'even_pace',
                    good: true,
                    impact: 6,
                    title: `Even pace from start to finish`,
                    why: `${halves.first} WPM in the first half, ${halves.second} WPM in the second. No fade.`,
                    fix: `This is stamina. It means a higher target speed is realistic for you.`
                });
            }
        }

        // 5. Where the errors bunched up
        const thirds = errorThirds(chart.error_history || []);
        if (thirds && thirds.last >= 0.55) {
            push({
                id: 'late_errors',
                impact: 14 + thirds.total,
                title: `Most errors came at the end`,
                why: `${Math.round(thirds.last * 100)}% of your uncorrected errors landed in the final third. That is usually rushing against the clock, or tired hands.`,
                fix: `When you notice the timer, do the opposite of what it tells you: slow down slightly. A clean last ten seconds beats a fast, broken one.`
            });
        } else if (thirds && thirds.first >= 0.55) {
            push({
                id: 'early_errors',
                impact: 12 + thirds.total,
                title: `Most errors came right at the start`,
                why: `${Math.round(thirds.first * 100)}% of your uncorrected errors happened in the first third, before your hands settled.`,
                fix: `Place your fingers on the home row and read the first few words before you begin. The clock only starts on your first key.`
            });
        }

        // 6. Stalls
        if (pauses >= 2) {
            push({
                id: 'pauses',
                impact: 10 + pauses * 4,
                title: `${plural(pauses, 'stall')} of 1.5 seconds or more`,
                why: `You stopped completely ${plural(pauses, 'time')}. Each full stop costs more than a typo, because you also have to get back up to speed.`,
                fix: `Keep your eyes one word ahead of your fingers. When a hard word comes up, slow down through it instead of stopping before it.`
            });
        }

        // 7. Backspace habit
        const totalKeys = rawWpm * duration / 12;
        if (backspaces >= 6 && totalKeys > 0 && backspaces / totalKeys >= 0.08) {
            push({
                id: 'backspace',
                impact: 12 + Math.round((backspaces / totalKeys) * 120),
                title: `Heavy backspace use (${backspaces} times)`,
                why: `Roughly ${Math.round((backspaces / totalKeys) * 100)}% of your keystrokes were corrections. Every fix costs at least two extra presses.`,
                fix: `Corrections are fine, causing them is the problem. Slow down on the words you already know are trouble, so there is nothing to fix.`
            });
        }

        // 8. Words that broke the flow
        const timed = wordDetails.filter(w => w && w.word && w.word.length >= 3 && w.duration_ms > 0);
        let slowWords = [];
        if (timed.length >= 8) {
            const perChar = timed.map(w => w.duration_ms / w.word.length);
            const typical = median(perChar);
            slowWords = timed
                .map((w, i) => ({ word: w.word, ms: w.duration_ms, ratio: perChar[i] / typical }))
                .filter(w => w.ratio >= 2)
                .sort((a, b) => b.ratio - a.ratio)
                .slice(0, 3);
            if (slowWords.length) {
                const names = slowWords.map(w => `"${w.word}" (${(w.ms / 1000).toFixed(1)}s)`);
                push({
                    id: 'slow_words',
                    impact: 8 + slowWords.length * 4,
                    title: slowWords.length === 1 ? `One word broke your flow` : `${slowWords.length} words broke your flow`,
                    why: `${listJoin(names)} took at least twice as long per letter as your normal pace.`,
                    fix: `Type each of them five times slowly, in chunks rather than letter by letter. Familiar finger patterns are what make long words fast.`
                });
            }
        }

        // 9. Symbols, digits, capitals
        let symbols = 0, digits = 0, capitals = 0;
        for (const [ch, count] of Object.entries(missedCharacters)) {
            const n = Number(count) || 0;
            if (/[0-9]/.test(ch)) digits += n;
            else if (/[A-Z]/.test(ch)) capitals += n;
            else if (!/[a-z\s]/.test(ch)) symbols += n;
        }
        if (symbols >= 3) {
            push({
                id: 'symbols',
                impact: 10 + symbols * 2,
                title: `Punctuation and symbols are slowing you down`,
                why: `${symbols} of your misses were on symbols rather than letters. Plain word tests never train those keys.`,
                fix: `Spend a few runs in code mode. Brackets, quotes and semicolons there are constant, and they follow the same finger rules as letters.`
            });
        }
        if (digits >= 2) {
            push({
                id: 'digits',
                impact: 8 + digits * 2,
                title: `The number row is a weak spot`,
                why: `${digits} misses on digits. Most people look down for numbers, which breaks rhythm twice: once going down, once coming back.`,
                fix: `Each digit sits straight above a home-row finger (1 above Q above A, and so on). Reach up with that same finger and return.`
            });
        }
        if (capitals >= 2) {
            push({
                id: 'capitals',
                impact: 7 + capitals * 2,
                title: `Capital letters are costing you`,
                why: `${capitals} misses on capitals. That is usually the shift key being pressed late or released early.`,
                fix: `Use the shift key on the opposite hand to the letter, and hold it until the letter is down.`
            });
        }

        // 10. Overshooting and skipping
        if (extra >= 3) {
            push({
                id: 'extra',
                impact: 8 + extra * 2,
                title: `${extra} extra letters past the end of words`,
                why: `You kept typing after the word was finished, which normally means the spacebar came late or a letter was doubled.`,
                fix: `Treat the space as the last letter of every word. Thumb down the moment the final letter lands.`
            });
        }
        if (missed >= 3) {
            push({
                id: 'skipped',
                impact: 8 + missed * 2,
                title: `${missed} letters skipped by spacing early`,
                why: `You pressed space before the word was complete, and every missing letter is counted as an error.`,
                fix: `Finish the word, then space. If a word is going badly, completing it wrong still costs less than abandoning it halfway.`
            });
        }

        // 11. Uneven speed
        if (consistency < 65 && duration >= 15 && wpm > 0) {
            push({
                id: 'consistency',
                impact: 10 + (65 - consistency) * 0.6,
                title: `Your speed swings a lot (consistency ${consistency}%)`,
                why: `You alternate between bursts and slow patches. Bursts feel fast but cause most errors, and the slow patches cancel the gain.`,
                fix: `Aim for an even, almost boring rhythm, as if typing to a metronome. Medium quotes are good for this because the punctuation forces a steady pace.`
            });
        }

        // Strengths worth keeping
        if (wpm > 0 && acc >= 98) {
            push({
                id: 'accurate',
                good: true,
                impact: 8,
                title: `Accuracy is a real strength (${acc}%)`,
                why: `Almost nothing went wrong, so your score is very close to your raw speed.`,
                fix: `You have room to push. Try going about 5 WPM faster and accept dropping to 96% while you adjust.`
            });
        }
        if (consistency >= 85 && duration >= 15 && wpm > 0) {
            push({
                id: 'consistent',
                good: true,
                impact: 5,
                title: `Very steady rhythm (consistency ${consistency}%)`,
                why: `Your speed barely moved during the test. That is the hardest habit to build and you already have it.`,
                fix: `Keep the rhythm and raise the tempo a little at a time.`
            });
        }

        const problems = insights.filter(i => !i.good).sort((a, b) => b.impact - a.impact).slice(0, 5);
        const strengths = insights.filter(i => i.good).sort((a, b) => b.impact - a.impact).slice(0, 2);

        if (!problems.length && wpm > 0) {
            problems.push({
                id: 'push_speed',
                good: false,
                impact: 1,
                title: `Nothing to fix, so raise the bar`,
                why: `This run had no pattern worth correcting: accuracy, pace and rhythm all held up.`,
                fix: `Your limit now is speed itself. Do short 15-second bursts slightly faster than is comfortable, then go back to longer tests and see what stuck.`
            });
        }
        if (problems.length) problems[0].top = true;

        // Verdict, target and what to do next
        const [profile, profileLine] = profileFor(wpm, acc);

        let goal;
        if (wpm <= 0) {
            goal = 'Finish a 15-second test with at least 10 correct words';
        } else if (acc < 95) {
            goal = `${wpm} WPM again, but at 95% accuracy or better`;
        } else {
            const target = Math.max(wpm + 2, Math.round(wpm * 1.06));
            goal = `${target} WPM at ${Math.max(95, Math.floor(acc))}% accuracy or better`;
        }

        const faded = problems.some(p => p.id === 'fade');
        let next;
        if (wpm > 0 && acc < 92) {
            next = { label: '25 words, slow and clean', url: 'typing.php?mode=words&value=25', why: 'Short and untimed, so you can put accuracy first.' };
        } else if (symbols >= 3 && !mode.startsWith('code')) {
            next = { label: 'code mode (javascript)', url: 'typing.php?mode=code&value=javascript', why: 'It is the fastest way to train brackets, quotes and semicolons.' };
        } else if (faded || duration < 60) {
            const secs = (faded && duration >= 60) ? 120 : 60;
            next = { label: `${secs}-second test`, url: `typing.php?mode=time&value=${secs}`, why: 'Longer runs build the stamina to hold your speed to the end.' };
        } else if (consistency < 70) {
            next = { label: 'medium quote', url: 'typing.php?mode=quote&value=medium', why: 'Real sentences with punctuation steady your rhythm.' };
        } else {
            next = { label: "today's challenge", url: 'typing.php?mode=challenge', why: 'You are ready for the hard text. Same one for everyone, and it is ranked.' };
        }

        const drillText = buildDrill(weakKeys, mistypedWords, slowWords.map(w => w.word));

        return {
            profile,
            verdict: profileLine,
            goal,
            next,
            insights: problems.concat(strengths),
            weakKeys,
            drillText
        };
    }

    window.KeySprintCoach = { analyse };
})();
