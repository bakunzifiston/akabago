// The little demo game on the public home page: five tiny questions, and Kanyana walks one step for each right answer.
// It runs entirely in the page: nothing is saved, sent or stored. Text is set with textContent only (never innerHTML),
// and there are no inline styles, so the strict Content-Security-Policy is respected.
const SHAPE = {
    circle: '<circle cx="20" cy="20" r="15" />',
    square: '<rect x="6" y="6" width="28" height="28" rx="4" />',
    triangle: '<path d="M20 5 L36 34 H4 Z" />',
};
const TONE = { blue: 'bg-brand-600', yellow: 'bg-sun-500', green: 'bg-grow-600' };
const SVG = 'http://www.w3.org/2000/svg';

function shapeIcon(kind, size = 'size-12') {
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 40 40');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', `${size} fill-magic-500`);
    if (kind === '?') {
        svg.setAttribute('class', `${size} fill-none stroke-ink-muted`);
        svg.innerHTML = '<rect x="6" y="6" width="28" height="28" rx="4" stroke-width="2.5" stroke-dasharray="5 4" /><text x="20" y="27" text-anchor="middle" font-size="20" font-weight="900" fill="#64748B" stroke="none">?</text>';
    } else {
        svg.innerHTML = SHAPE[kind]; // fixed internal markup, never user text
    }
    return svg;
}

function el(tag, className, text) {
    const e = document.createElement(tag);
    if (className) e.className = className;
    if (text !== undefined) e.textContent = text;
    return e;
}

// ---- Cheers: claps and confetti drawn with ordinary elements; sounds come from files the site owner provides (see below).
const COLORS = ['bg-brand-500', 'bg-sun-500', 'bg-coral-500', 'bg-grow-500', 'bg-magic-500', 'bg-bloom-300', 'bg-learn-500'];
// Sounds are small WAV files in public/sounds (made by scripts/make-game-sounds.py, original, no voices): correct, step, level, retry.
// One <audio> element plays everything, so two sounds can never overlap: a new sound stops the one before it, and a sound
// that was scheduled for later is cancelled if the child taps on. The first answer tap "unlocks" the element, which is what
// phone browsers require before they allow sound.
let sounds = {};
let channel = null;
let pending = null;
let muted = false;
let gameRoot = null;

function stopSound() {
    if (pending) { clearTimeout(pending); pending = null; }
    if (channel) { channel.pause(); }
}

function play(kind, delay = 0) {
    if (muted || !sounds[kind]) return;
    if (pending) { clearTimeout(pending); pending = null; }
    const go = () => {
        pending = null;
        if (gameRoot) gameRoot.dataset.lastSound = kind;    // lets tests (and curious people) see what was last played
        try {
            channel = channel || new Audio();
            channel.pause();
            channel.src = sounds[kind];
            channel.volume = 0.7;                           // balanced: loud enough to notice, never startling
            channel.currentTime = 0;
            channel.play().catch(() => {});                 // blocked or unsupported: carry on silently
        } catch { /* sound is optional */ }
    };
    if (delay > 0) pending = setTimeout(go, delay);
    else go();
}

function cheer(layer, big) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const n = big ? 14 : 5;
    for (let i = 0; i < n; i++) {
        const c = el('span', `react-clap ${big ? 'react-clap-big' : ''}`, '👏');
        c.style.setProperty('--dx', `${(Math.random() * 2 - 1) * (big ? 160 : 90)}px`);
        c.style.setProperty('--delay', `${i * (big ? 90 : 70)}ms`);
        c.style.left = `${20 + Math.random() * 60}%`;
        layer.append(c);
        setTimeout(() => c.remove(), 2600 + i * 90);
    }
    if (big) {
        for (let i = 0; i < 70; i++) {
            const p = el('span', `react-confetti ${COLORS[i % COLORS.length]}`);
            p.style.left = `${Math.random() * 100}%`;
            p.style.setProperty('--dx', `${(Math.random() * 2 - 1) * 80}px`);
            p.style.setProperty('--delay', `${Math.random() * 600}ms`);
            p.style.setProperty('--spin', `${Math.floor(Math.random() * 720)}deg`);
            layer.append(p);
            setTimeout(() => p.remove(), 3600);
        }
    }
}

function init(rootEl) {
    const root = rootEl;
    gameRoot = rootEl;
    const rounds = JSON.parse(root.dataset.rounds);
    const text = JSON.parse(root.dataset.text);
    const q = (s) => root.querySelector(s);
    const stage = q('[data-stage]');
    const done = q('[data-done]');
    const dots = [...root.querySelectorAll('[data-dot]')];
    const walker = q('[data-walker]');
    const track = q('[data-track]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    sounds = JSON.parse(rootEl.dataset.sounds || '{}');
    const layer = q('[data-react]');
    const soundBtn = q('[data-sound]');
    if (Object.keys(sounds).length === 0) soundBtn.hidden = true; // no sound files: no sound button
    let index = 0;
    let locked = false;

    soundBtn.addEventListener('click', () => {
        muted = !muted;
        if (muted) stopSound();
        soundBtn.setAttribute('aria-pressed', String(!muted));
        soundBtn.querySelector('[data-sound-label]').textContent = muted ? text.sound_off : text.sound_on;
        soundBtn.classList.toggle('is-off', muted);
    });

    const shuffle = (a) => a.map((v) => [Math.random(), v]).sort((x, y) => x[0] - y[0]).map((x) => x[1]);

    function place(n) {
        walker.className = `game-walker walk-${n}`;
        track.className = `game-track-fill track-${Math.min(n, 5)}`;
        dots.forEach((d, i) => d.classList.toggle('is-done', i < n));
    }

    function renderVisual(round) {
        const box = q('[data-visual]');
        box.replaceChildren();
        const v = round.visual;
        if (!v) return;
        if (v.type === 'blocks') {
            const tones = ['bg-brand-500', 'bg-coral-500', 'bg-grow-500'];
            for (let i = 0; i < v.n; i++) box.append(el('span', `size-14 rounded-xl ${tones[i % 3]} shadow-soft`));
            box.setAttribute('role', 'img');
            box.setAttribute('aria-label', String(v.n));
        } else if (v.type === 'shapes') {
            v.seq.forEach((s) => box.append(shapeIcon(s, 'size-14')));
            box.removeAttribute('role');
        }
    }

    function optionButton(round, o) {
        const b = el('button', 'game-option');
        b.type = 'button';
        if (round.kind === 'color') {
            b.append(el('span', `size-14 rounded-full ring-4 ring-white shadow-soft ${TONE[o.tone]}`), el('span', 'text-lg font-extrabold', o.label));
        } else if (round.kind === 'shape') {
            b.append(shapeIcon(o.shape, 'size-14'), el('span', 'text-lg font-extrabold', o.label));
        } else if (round.kind === 'stars') {
            const row = el('span', 'flex flex-wrap justify-center gap-1');
            for (let i = 0; i < o.n; i++) row.append(el('span', 'text-3xl text-sun-500', '★'));
            row.setAttribute('aria-hidden', 'true');
            b.append(row, el('span', 'sr-only', o.label));
        } else {
            b.append(el('span', 'text-5xl font-black', o.label));
        }
        b.addEventListener('click', () => answer(b, o));
        return b;
    }

    function show() {
        const round = rounds[index];
        locked = false;
        place(index);
        q('[data-step]').textContent = text.step.replace(':n', String(index + 1)).replace(':total', String(rounds.length));
        const h = q('[data-question]');
        h.textContent = round.q;
        renderVisual(round);
        const box = q('[data-options]');
        box.replaceChildren(...shuffle(round.options).map((o) => optionButton(round, o)));
        q('[data-feedback]').textContent = '';
        q('[data-feedback]').className = 'mt-4 min-h-7 text-lg font-extrabold';
        if (index > 0) h.focus({ preventScroll: true });
    }

    function answer(button, option) {
        if (locked) return;
        const fb = q('[data-feedback]');
        if (option.ok) {
            locked = true;
            button.classList.add('is-right');
            fb.textContent = text.correct;
            fb.className = 'mt-4 min-h-7 text-lg font-extrabold text-grow-700';
            place(index + 1);
            walker.classList.add('is-hop');
            setTimeout(() => walker.classList.remove('is-hop'), 900);
            const last = index + 1 >= rounds.length;
            play('correct');
            play(last ? 'level' : 'step', 450);
            if (!last) cheer(layer, false);
            setTimeout(() => {
                index += 1;
                if (index >= rounds.length) finish();
                else show();
            }, reduced ? 600 : 1100);
        } else {
            play('retry');
            button.classList.add('is-wrong');
            button.disabled = true;
            fb.textContent = text.wrong;
            fb.className = 'mt-4 min-h-7 text-lg font-extrabold text-coral-700';
        }
    }

    function finish() {
        stage.classList.add('hidden');
        done.classList.remove('hidden');
        place(rounds.length + 1 > dots.length ? dots.length : rounds.length);
        dots.forEach((d) => d.classList.add('is-done'));
        done.querySelector('h3').focus({ preventScroll: true });
        cheer(layer, true);
    }

    q('[data-restart]').addEventListener('click', () => {
        index = 0;
        done.classList.add('hidden');
        stage.classList.remove('hidden');
        dots.forEach((d) => d.classList.remove('is-done'));
        show();
    });

    (root.closest('[data-game-wrap]') || root).hidden = false; // hidden until this script runs, so there is no broken half-game without JavaScript
    show();
}

document.querySelectorAll('[data-demo-game]').forEach(init);
