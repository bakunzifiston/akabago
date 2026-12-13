// The activity player: plain JavaScript, no framework, no external requests.
//
// What it does: shows one question at a time, lets a child tap an answer, and reports the finished play-through
// once. It never uses failure language: a wrong tap is a gentle "try again" and the question stays open.
//
// What it does NOT do: it is not offline-capable. If the report cannot be sent it retries a few times in memory
// and then gives up quietly. Offline support is a later phase and is not claimed anywhere.

const root = document.getElementById('player');

if (root) {
    const cfg = JSON.parse(root.dataset.config);
    const s = cfg.strings;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16)));
    const state = { index: 0, tries: 0, responses: [], startedAt: Date.now(), clientUuid: uuid(), finished: false, sent: false, locked: false };

    const el = (tag, attrs = {}, ...children) => {
        const node = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (k === 'class') node.className = v;
            else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
            else node.setAttribute(k, v);
        }
        node.append(...children.filter((c) => c !== null && c !== undefined));
        return node;
    };

    const live = el('p', { class: 'sr-only', role: 'status', 'aria-live': 'polite' });
    const stage = el('div', { class: 'mx-auto w-full max-w-3xl' });
    root.replaceChildren(live, stage);

    let audio = null;
    const stopAudio = () => { if (audio) { audio.pause(); audio = null; } };

    const playAudio = (url, button) => {
        stopAudio();
        audio = new Audio(url);
        audio.addEventListener('error', () => { button.disabled = true; live.textContent = s.audioMissing; });
        audio.play().catch(() => { /* a browser may block it until the child taps: they can tap again */ });
    };

    const send = async (outcome, attempt = 0) => {
        if (state.sent) return;
        const body = {
            client_uuid: state.clientUuid, activity: cfg.activity, version: cfg.version, outcome,
            duration_seconds: Math.min(7200, Math.round((Date.now() - state.startedAt) / 1000)), responses: state.responses,
        };
        try {
            const res = await fetch(cfg.attemptUrl, {
                method: 'POST', credentials: 'same-origin', keepalive: true,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(body),
            });
            if (res.ok) { state.sent = true; return; }
            if (res.status >= 400 && res.status < 500) return;   // refused: retrying cannot help
            throw new Error('server');
        } catch {
            // The same client_uuid makes a retry harmless: the server stores the attempt once.
            if (attempt < 3) setTimeout(() => send(outcome, attempt + 1), 1500 * (attempt + 1));
        }
    };

    const finish = () => {
        state.finished = true;
        stopAudio();
        send('completed');
        stage.replaceChildren(
            el('div', { class: 'text-center py-10' },
                el('p', { class: 'text-6xl', 'aria-hidden': 'true' }, '★'),
                el('h1', { class: 'mt-4 text-4xl font-black text-ink', tabindex: '-1', id: 'done' }, s.done),
                el('p', { class: 'mt-3 text-xl text-ink-muted' }, s.doneText),
                el('a', { href: cfg.homeUrl, class: 'mt-8 inline-flex min-h-16 items-center rounded-full bg-brand-700 px-10 text-xl font-extrabold text-white' }, s.home),
            ),
        );
        live.textContent = s.done;
        document.getElementById('done')?.focus();
    };

    const choose = (question, option, button) => {
        if (state.locked) return;
        state.tries += 1;

        if (option.id === question.answer) {
            state.locked = true;
            stopAudio();
            button.classList.add('ring-8', 'ring-brand-500');
            live.textContent = s.great;
            state.responses.push({ sequence: question.n, target: question.answer, chosen: option.id, tries: state.tries });
            setTimeout(() => { state.index += 1; state.tries = 0; state.locked = false; render(); }, reduceMotion ? 300 : 900);
        } else {
            // Gentle, neutral: the option fades and the question stays open.
            button.disabled = true;
            button.classList.add('opacity-40');
            live.textContent = s.again;
            statusLine.textContent = s.again;
        }
    };

    let statusLine = el('p');

    const render = () => {
        if (state.index >= cfg.questions.length) return finish();

        const q = cfg.questions[state.index];
        statusLine = el('p', { class: 'mt-4 min-h-8 text-center text-2xl font-extrabold text-coral-700', 'aria-hidden': 'true' });

        let prompt;
        if (q.prompt.kind === 'image') {
            prompt = el('img', { src: q.prompt.url, alt: q.prompt.alt, class: 'mx-auto max-h-72 rounded-3xl bg-white object-contain p-4 shadow-soft' });
        } else {
            const b = el('button', { type: 'button', class: 'mx-auto flex min-h-24 min-w-24 items-center justify-center gap-3 rounded-full bg-sun-500 px-10 text-2xl font-black text-ink shadow-soft', 'aria-label': s.listen }, '🔊 ', s.listen);
            b.addEventListener('click', () => playAudio(q.prompt.url, b));
            prompt = b;
        }

        const grid = el('div', { class: 'mt-8 grid gap-4 ' + (q.options.length > 2 ? 'sm:grid-cols-2' : 'sm:grid-cols-2') });
        for (const option of q.options) {
            const b = option.kind === 'word'
                ? el('button', { type: 'button', class: 'min-h-24 rounded-3xl bg-white px-6 py-4 text-4xl font-black text-ink shadow-soft ring-4 ring-ink/10 hover:ring-learn-500 focus-visible:ring-learn-700' }, option.text)
                : el('button', { type: 'button', 'aria-label': option.alt, class: 'rounded-3xl bg-white p-3 shadow-soft ring-4 ring-ink/10 hover:ring-learn-500 focus-visible:ring-learn-700' },
                    el('img', { src: option.url, alt: '', class: 'mx-auto h-40 w-full rounded-2xl object-contain' }));
            b.addEventListener('click', () => choose(q, option, b));
            grid.append(b);
        }

        stage.replaceChildren(
            el('p', { class: 'text-center text-lg font-bold text-ink-muted' }, `${s.question} ${q.n} ${s.of} ${cfg.questions.length}`),
            el('div', { class: 'mt-4 text-center' }, prompt),
            grid,
            statusLine,
        );
        live.textContent = `${s.question} ${q.n} ${s.of} ${cfg.questions.length}`;
    };

    // If the child leaves part-way, report what was done (only if something was). Never blocks leaving.
    window.addEventListener('pagehide', () => {
        if (!state.finished && state.responses.length > 0) send('abandoned');
    });

    render();
}
