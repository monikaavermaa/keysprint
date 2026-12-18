<?php
/**
 * Daily challenge texts.
 *
 * Each one is built to be awkward on purpose: mixed case, digits, symbols,
 * double letters, words people habitually misspell. One is picked per day
 * (same for every player) by get_typing_text.php.
 *
 * To add your own, append another ['title' => ..., 'text' => ...] entry.
 * Keep it to characters found on a normal keyboard.
 */
return [
    [
        'title' => 'Punctuation Gauntlet',
        'text'  => 'Wait, what? "No way," she said; then (quietly) added: "Fine, 3:45 p.m. it is!" He shrugged, half-smiling... Was it worth $19.99? Probably not; still, they paid, tipped 15%, and left by 4:10.',
    ],
    [
        'title' => 'Numbers Game',
        'text'  => 'Order #4072 shipped on 14/11/2026 at 09:35: 12 boxes, 48 units each, 576 units total. Invoice 88-3019 lists Rs. 7,250.50 plus 18% tax. Call 1800-555-0142, extension 936, before 6:30 if box 7 of 12 is missing.',
    ],
    [
        'title' => 'Spelling Trap',
        'text'  => 'The committee had to accommodate an embarrassing, unnecessary questionnaire. A conscientious colleague, definitely exaggerating, called the maintenance schedule a bureaucratic rhythm of occasional, miscellaneous nuisance.',
    ],
    [
        'title' => 'Shift Key Workout',
        'text'  => 'Dr. McAllister flew from New Delhi to San Francisco via Abu Dhabi. At JFK, Agent O\'Brien of the FBI asked Ms. DeVries, CEO of NovaTech Pvt. Ltd., about Project BlueJay, the iPhone, and a PhD from MIT.',
    ],
    [
        'title' => 'Terminal Velocity',
        'text'  => "git checkout -b fix/login-bug && npm run test -- --watch=false\ncurl -X POST https://api.example.com/v2/users -H \"Content-Type: application/json\" -d '{\"id\": 42}'\ngrep -rn \"TODO\" ./src | sort -u > todo_list.txt",
    ],
    [
        'title' => 'Double Trouble',
        'text'  => 'A bookkeeper in Mississippi successfully addressed the committee: all balloon sellers will need coffee, toffee, three shiny green apples, a tattered yellow umbrella, and one really, really good parallel-parking tutorial.',
    ],
    [
        'title' => 'Symbol Soup',
        'text'  => 'Email admin@keysprint.dev with subject [URGENT] #42: disk at 97% & rising! Use ~/logs/*.txt, not C:\\temp. Formula: (a + b) * c / 2 >= 100 ? "pass" : "fail"; ^ means XOR here, | is OR, and _ is not a dash.',
    ],
    [
        'title' => 'Pinky Punisher',
        'text'  => 'Quizzical pixies quietly zip past a lazy ox; Zack plays jazz quartets at a plaza, puzzled by equal parts papaya pizza and exquisite quinoa. "Opaque, quirky, top-quality," wrote Xavier, a qualified puzzle expert.',
    ],
    [
        'title' => 'Regex Rodeo',
        'text'  => "const email = /^[\\w.+-]+@[a-z0-9-]+\\.[a-z]{2,}$/i;\nif (!email.test(input) || input.length > 254) {\n    throw new Error(`Invalid: \${input}`);\n}\nreturn input.trim().toLowerCase();",
    ],
    [
        'title' => 'Tongue Twister Sprint',
        'text'  => 'Six slick thieves swiftly stitched sixty-six thick silk sheets, then thanked the three free-thinking sixth-form teachers who thoroughly threshed this thistle-filled field through thick and thin on Thursday the thirteenth.',
    ],
    [
        'title' => 'Fine Print',
        'text'  => 'Clause 7(b)(iii): the Licensee shall not, without prior written consent (see Annexure "C", para. 4.2), sub-license, re-sell or otherwise transfer > 25% of its rights; penalty: Rs. 1,00,000/- per breach, w.e.f. 01-Jan-2027.',
    ],
    [
        'title' => 'Chemistry Homework',
        'text'  => 'Mix 2.5 mol of H2SO4 with NaOH (aq) at 25 C; pH drops from 13.6 to 7.0. Yield = (actual / theoretical) x 100 = 87.4%. Note: C6H12O6 + 6O2 -> 6CO2 + 6H2O, and never add water to acid, Mr. Iyer wrote, twice.',
    ],
    [
        'title' => 'SQL Marathon',
        'text'  => "SELECT u.username, ROUND(AVG(r.wpm), 1) AS avg_wpm, MAX(r.accuracy) AS best_acc\nFROM users u\nLEFT JOIN typing_results r ON r.user_id = u.id AND r.duration >= 60\nWHERE u.created_at > '2026-01-01'\nGROUP BY u.id\nHAVING COUNT(r.id) >= 5\nORDER BY avg_wpm DESC, best_acc DESC\nLIMIT 10 OFFSET 20;",
    ],
    [
        'title' => 'Left Hand Only (Almost)',
        'text'  => 'Sweaty, exaggerated stewardesses were served a few decaf beverages after a vast, wasted desert trek. Regards, Edward: "Great deeds are best reserved; bad drafts get erased." Afterwards, we braced, rested, and started exactly at seven.',
    ],
];
