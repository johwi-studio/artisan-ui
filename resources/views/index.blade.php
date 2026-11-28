<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title }}</title>
<style>
:root {
    --bg: #f6f7f9; --panel: #ffffff; --border: #e3e6ea; --text: #1d232b; --muted: #6b7480;
    --accent: #e0442f; --accent-text: #ffffff; --hover: #f0f2f5; --active: #fdecea;
    --danger: #b42318; --danger-bg: #fef3f2; --ok: #127a43; --code-bg: #14171c; --code-text: #d8dde4;
    --radius: 8px; --mono: ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;
}
@media (prefers-color-scheme: dark) {
    :root {
        --bg: #111418; --panel: #181c21; --border: #2a3038; --text: #e6e9ed; --muted: #8b95a1;
        --hover: #20252c; --active: #3a1f1b; --danger: #f97066; --danger-bg: #2d1715; --ok: #4ade80; --code-bg: #0b0d10;
    }
}
* { box-sizing: border-box; }
html, body { margin: 0; height: 100%; }
body { background: var(--bg); color: var(--text); font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
button, input, textarea { font: inherit; color: inherit; }
code, .mono { font-family: var(--mono); font-size: 13px; }

.app { display: grid; grid-template-columns: 300px 1fr; height: 100vh; }
aside { background: var(--panel); border-right: 1px solid var(--border); display: flex; flex-direction: column; min-height: 0; }
.brand { padding: 16px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.brand h1 { font-size: 16px; margin: 0; }
.env { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; padding: 2px 8px; border-radius: 99px; background: var(--hover); color: var(--muted); }
.env.production { background: var(--danger-bg); color: var(--danger); }
.search { padding: 12px 16px; border-bottom: 1px solid var(--border); }
.search input { width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: var(--radius); background: var(--bg); outline: none; }
.search input:focus { border-color: var(--accent); }
nav { overflow-y: auto; flex: 1; padding: 8px 0 24px; }
.group > button { all: unset; box-sizing: border-box; cursor: pointer; width: 100%; padding: 8px 16px; display: flex; justify-content: space-between; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
.group > button:hover { color: var(--text); }
.group > button::after { content: "▾"; }
.group.collapsed > button::after { content: "▸"; }
.group.collapsed ul { display: none; }
.group ul { list-style: none; margin: 0 0 6px; padding: 0; }
.group li a { display: block; padding: 5px 16px 5px 24px; color: var(--text); text-decoration: none; font-family: var(--mono); font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.group li a:hover { background: var(--hover); }
.group li a.active { background: var(--active); color: var(--accent); box-shadow: inset 3px 0 var(--accent); }
.group li a.dangerous::after { content: " ⚠"; color: var(--danger); }
.count { font-weight: 400; }

main { overflow-y: auto; padding: 32px; min-width: 0; }
.empty { color: var(--muted); text-align: center; margin-top: 20vh; }
.card { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; margin-bottom: 20px; max-width: 960px; }
.cmd-title { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin: 0 0 4px; font-size: 20px; font-family: var(--mono); }
.badge { font: 600 11px/1 system-ui, sans-serif; padding: 4px 8px; border-radius: 99px; background: var(--danger-bg); color: var(--danger); text-transform: uppercase; letter-spacing: .04em; }
.desc { color: var(--muted); margin: 0; }
.help { white-space: pre-wrap; color: var(--muted); font-size: 13px; margin: 12px 0 0; }
h3 { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); margin: 20px 0 10px; }
.field { display: grid; grid-template-columns: 220px 1fr; gap: 4px 16px; padding: 10px 0; border-top: 1px solid var(--border); align-items: start; }
.field:first-of-type { border-top: 0; }
.field label { font-family: var(--mono); font-size: 13px; padding-top: 7px; word-break: break-all; }
.field label .req { color: var(--accent); }
.field input[type=text], .field textarea { width: 100%; padding: 7px 10px; border: 1px solid var(--border); border-radius: 6px; background: var(--bg); outline: none; }
.field input[type=text]:focus, .field textarea:focus { border-color: var(--accent); }
.field textarea { min-height: 38px; resize: vertical; font-family: var(--mono); font-size: 13px; }
.field .hint { grid-column: 2; color: var(--muted); font-size: 12px; }
.field.flag label { padding-top: 0; display: flex; gap: 8px; align-items: center; cursor: pointer; }
.field.flag .hint { grid-column: 2; grid-row: 1; }
.preview { display: flex; gap: 12px; align-items: center; margin-top: 20px; flex-wrap: wrap; }
.preview code { flex: 1; min-width: 200px; background: var(--bg); border: 1px solid var(--border); border-radius: 6px; padding: 9px 12px; overflow-x: auto; white-space: nowrap; }
.btn { border: 0; border-radius: 6px; padding: 9px 18px; background: var(--accent); color: var(--accent-text); font-weight: 600; cursor: pointer; }
.btn:hover { filter: brightness(1.08); }
.btn:disabled { opacity: .6; cursor: progress; }
.btn.secondary { background: var(--hover); color: var(--text); font-weight: 500; }

.output-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 10px; flex-wrap: wrap; }
.output-head h3 { margin: 0; }
.status { font-size: 13px; color: var(--muted); }
.status.ok { color: var(--ok); }
.status.fail { color: var(--danger); }
pre.output { margin: 0; background: var(--code-bg); color: var(--code-text); border-radius: 6px; padding: 16px; min-height: 80px; max-height: 60vh; overflow: auto; font: 13px/1.55 var(--mono); white-space: pre-wrap; word-break: break-word; }
.history li { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-top: 1px solid var(--border); font-size: 13px; }
.history li:first-child { border-top: 0; }
.history ul { list-style: none; margin: 0; padding: 0; }
.history a { color: var(--text); font-family: var(--mono); text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.history a:hover { color: var(--accent); }
.history span { color: var(--muted); white-space: nowrap; }

.menu-toggle { display: none; }
@media (max-width: 800px) {
    .app { grid-template-columns: 1fr; }
    aside { position: fixed; inset: 0 25% 0 0; z-index: 10; transform: translateX(-100%); transition: transform .2s; }
    body.menu-open aside { transform: none; box-shadow: 0 0 40px rgba(0,0,0,.3); }
    .menu-toggle { display: inline-block; margin-bottom: 16px; }
    main { padding: 16px; }
    .field { grid-template-columns: 1fr; }
    .field .hint, .field.flag .hint { grid-column: 1; grid-row: auto; }
}
</style>
</head>
<body>
<div class="app">
    <aside>
        <div class="brand">
            <h1>{{ $title }}</h1>
            <span class="env {{ $environment === 'production' ? 'production' : '' }}">{{ $environment }}</span>
        </div>
        <div class="search"><input id="search" type="search" placeholder="Search commands…  ( / )" autocomplete="off"></div>
        <nav id="nav"></nav>
    </aside>
    <main>
        <button class="btn secondary menu-toggle" id="menu-toggle" type="button">☰ Commands</button>
        <div id="detail"><p class="empty">Select a command from the list to get started.</p></div>
        <div class="card history" id="history" hidden>
            <h3 style="margin-top:0">Recent runs</h3>
            <ul id="history-list"></ul>
        </div>
    </main>
</div>

<script>
(function () {
    'use strict';

    const GROUPS = @json($groups);
    const RUN_URL = @json($runUrl);
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const HISTORY_KEY = 'artisan-ui:history';

    const commands = {};
    GROUPS.forEach(g => g.commands.forEach(c => commands[c.name] = c));

    const $ = (sel, root = document) => root.querySelector(sel);
    const el = (tag, attrs = {}, ...children) => {
        const node = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (k === 'class') node.className = v;
            else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
            else if (v !== false && v !== null && v !== undefined) node.setAttribute(k, v === true ? '' : v);
        }
        children.flat().forEach(c => c !== null && c !== undefined && node.append(c));
        return node;
    };

    /* ---------- Sidebar ---------- */

    function renderNav(filter = '') {
        const nav = $('#nav');
        const q = filter.trim().toLowerCase();
        nav.innerHTML = '';

        GROUPS.forEach(group => {
            const items = group.commands.filter(c => !q || c.name.toLowerCase().includes(q) || (c.description || '').toLowerCase().includes(q));
            if (!items.length) return;

            const section = el('div', { class: 'group' },
                el('button', { type: 'button', onclick: () => section.classList.toggle('collapsed') },
                    el('span', {}, group.name, ' ', el('span', { class: 'count' }, '(' + items.length + ')'))),
                el('ul', {}, items.map(c => el('li', {},
                    el('a', {
                        href: '#' + encodeURIComponent(c.name),
                        title: c.description || c.name,
                        class: (c.dangerous ? 'dangerous ' : '') + (c.name === current ? 'active' : ''),
                        'data-name': c.name,
                    }, c.name))))
            );
            nav.append(section);
        });

        if (!nav.children.length) nav.append(el('p', { class: 'empty', style: 'margin-top:24px' }, 'No commands match.'));
    }

    /* ---------- Command detail ---------- */

    let current = null;

    function fieldFor(kind, def) {
        const id = kind + '-' + def.name;
        const label = kind === 'argument' ? def.name : '--' + def.name;
        const hintParts = [];
        if (def.description) hintParts.push(def.description);
        if (def.array) hintParts.push('(multiple: one value per line)');
        if (def.default !== null && def.default !== undefined && def.default !== '') hintParts.push('Default: ' + def.default);
        const hint = el('div', { class: 'hint' }, hintParts.join(' '));

        if (kind === 'option' && !def.accepts_value) {
            return el('div', { class: 'field flag' },
                el('label', { for: id },
                    el('input', { type: 'checkbox', id, 'data-kind': kind, 'data-name': def.name }),
                    label + (def.shortcut ? '  (-' + def.shortcut + ')' : '')),
                hint);
        }

        const input = def.array
            ? el('textarea', { id, rows: 1, 'data-kind': kind, 'data-name': def.name })
            : el('input', { type: 'text', id, 'data-kind': kind, 'data-name': def.name, placeholder: def.default ?? '', autocomplete: 'off' });

        return el('div', { class: 'field' },
            el('label', { for: id }, label, def.required ? el('span', { class: 'req' }, ' *') : null),
            input,
            hint);
    }

    function showCommand(name) {
        const cmd = commands[name];
        current = cmd ? name : null;
        document.body.classList.remove('menu-open');
        document.querySelectorAll('#nav a').forEach(a => a.classList.toggle('active', a.dataset.name === current));

        const detail = $('#detail');
        detail.innerHTML = '';
        if (!cmd) {
            detail.append(el('p', { class: 'empty' }, name ? 'Command "' + name + '" is not available.' : 'Select a command from the list to get started.'));
            return;
        }

        const form = el('form', { id: 'form', onsubmit: e => { e.preventDefault(); run(cmd); } });

        if (cmd.arguments.length) {
            form.append(el('h3', {}, 'Arguments'), ...cmd.arguments.map(a => fieldFor('argument', a)));
        }
        if (cmd.options.length) {
            form.append(el('h3', {}, 'Options'), ...cmd.options.map(o => fieldFor('option', o)));
        }
        if (!cmd.arguments.length && !cmd.options.length) {
            form.append(el('p', { class: 'desc', style: 'margin-top:16px' }, 'This command takes no input.'));
        }

        const preview = el('code', { id: 'preview' });
        form.append(el('div', { class: 'preview' }, preview,
            el('button', { class: 'btn', type: 'submit', id: 'run-btn' }, 'Run command')));
        form.addEventListener('input', () => preview.textContent = toCli(cmd, collect(form)));

        detail.append(
            el('div', { class: 'card' },
                el('h2', { class: 'cmd-title' }, cmd.name, cmd.dangerous ? el('span', { class: 'badge' }, 'Dangerous') : null),
                el('p', { class: 'desc' }, cmd.description || 'No description.'),
                cmd.aliases.length ? el('p', { class: 'desc' }, 'Aliases: ' + cmd.aliases.join(', ')) : null,
                cmd.help ? el('details', {}, el('summary', { class: 'desc', style: 'cursor:pointer;margin-top:8px' }, 'Help'), el('p', { class: 'help' }, cmd.help)) : null,
                form),
            el('div', { class: 'card', id: 'output-card', hidden: true },
                el('div', { class: 'output-head' },
                    el('h3', {}, 'Output'),
                    el('span', { class: 'status', id: 'status' }),
                    el('button', { class: 'btn secondary', type: 'button', onclick: copyOutput }, 'Copy')),
                el('pre', { class: 'output', id: 'output' }))
        );

        preview.textContent = toCli(cmd, collect(form));
        const first = form.querySelector('input[type=text], textarea');
        if (first) first.focus();
    }

    function collect(form) {
        const data = { arguments: {}, options: {} };
        form.querySelectorAll('[data-kind]').forEach(input => {
            const bucket = input.dataset.kind === 'argument' ? data.arguments : data.options;
            if (input.type === 'checkbox') { if (input.checked) bucket[input.dataset.name] = true; }
            else if (input.value.trim() !== '') bucket[input.dataset.name] = input.value;
        });
        return data;
    }

    function quote(v) {
        v = String(v);
        return /^[\w\-.:\/=@,]+$/.test(v) ? v : "'" + v.replace(/'/g, "'\\''") + "'";
    }

    function toCli(cmd, data) {
        const parts = ['php artisan', cmd.name];
        cmd.arguments.forEach(a => {
            const v = data.arguments[a.name];
            if (v === undefined) return;
            (a.array ? v.split(/\r?\n/) : [v]).map(x => x.trim()).filter(Boolean).forEach(x => parts.push(quote(x)));
        });
        cmd.options.forEach(o => {
            const v = data.options[o.name];
            if (v === undefined) return;
            if (!o.accepts_value) parts.push('--' + o.name);
            else (o.array ? v.split(/\r?\n/) : [v]).map(x => x.trim()).filter(Boolean).forEach(x => parts.push('--' + o.name + '=' + quote(x)));
        });
        return parts.join(' ');
    }

    /* ---------- Running ---------- */

    async function run(cmd) {
        const form = $('#form');
        const data = collect(form);
        const cli = toCli(cmd, data);

        if (cmd.dangerous && !confirm('"' + cmd.name + '" is marked as dangerous.\n\nRun:  ' + cli + '\n\nAre you sure?')) return;

        const btn = $('#run-btn'), out = $('#output'), status = $('#status');
        $('#output-card').hidden = false;
        btn.disabled = true; btn.textContent = 'Running…';
        status.className = 'status'; status.textContent = 'Running…';
        out.textContent = '';

        try {
            const res = await fetch(RUN_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ command: cmd.name, confirmed: cmd.dangerous, ...data }),
            });
            const json = await res.json().catch(() => ({ message: 'Unexpected response (HTTP ' + res.status + ').' }));

            if (!res.ok) {
                status.className = 'status fail';
                status.textContent = 'HTTP ' + res.status;
                out.textContent = json.message || 'Request failed.';
                if (res.status === 419) out.textContent += '\n\nYour session expired. Reload the page and try again.';
                return;
            }

            const ok = json.exit_code === 0;
            status.className = 'status ' + (ok ? 'ok' : 'fail');
            status.textContent = (ok ? '✓ Success' : '✗ Exit code ' + json.exit_code) + ' · ' + formatMs(json.duration_ms);
            out.innerHTML = ansiToHtml(json.output) || '<span style="opacity:.6">(no output)</span>';
            addHistory(cmd.name, cli, json.exit_code);
        } catch (err) {
            status.className = 'status fail';
            status.textContent = 'Network error';
            out.textContent = String(err);
        } finally {
            btn.disabled = false; btn.textContent = 'Run command';
        }
    }

    function formatMs(ms) { return ms < 1000 ? ms + ' ms' : (ms / 1000).toFixed(2) + ' s'; }

    function copyOutput() {
        navigator.clipboard && navigator.clipboard.writeText($('#output').textContent);
    }

    /* ---------- ANSI colours -> HTML ---------- */

    const ANSI = ['#4b5563', '#f87171', '#4ade80', '#facc15', '#60a5fa', '#e879f9', '#22d3ee', '#e5e7eb'];
    const ANSI_BRIGHT = ['#9ca3af', '#fca5a5', '#86efac', '#fde047', '#93c5fd', '#f0abfc', '#67e8f9', '#ffffff'];

    function xterm256(n) {
        if (n < 8) return ANSI[n];
        if (n < 16) return ANSI_BRIGHT[n - 8];
        if (n >= 232) { const v = 8 + (n - 232) * 10; return 'rgb(' + v + ',' + v + ',' + v + ')'; }
        n -= 16;
        const level = x => x ? 55 + x * 40 : 0;
        return 'rgb(' + level(Math.floor(n / 36)) + ',' + level(Math.floor(n / 6) % 6) + ',' + level(n % 6) + ')';
    }

    function escapeHtml(s) { return s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

    function ansiToHtml(text) {
        let state = { fg: null, bg: null, bold: false, underline: false };
        let html = '', open = false;
        const clean = String(text || '')
            .replace(/\x1b\]8;[^\x07\x1b]*(\x07|\x1b\\)/g, '')   // hyperlinks
            .replace(/\x1b\[[\d;?]*[A-HJKSTfhlnsu]/g, '');        // cursor movement, line clearing
        const parts = clean.split(/\x1b\[([\d;]*)m/);

        for (let i = 0; i < parts.length; i++) {
            if (i % 2 === 0) {
                if (!parts[i]) continue;
                const style = [];
                if (state.fg) style.push('color:' + state.fg);
                if (state.bg) style.push('background:' + state.bg);
                if (state.bold) style.push('font-weight:bold');
                if (state.underline) style.push('text-decoration:underline');
                html += style.length ? '<span style="' + style.join(';') + '">' + escapeHtml(parts[i]) + '</span>' : escapeHtml(parts[i]);
                continue;
            }
            const codes = parts[i] === '' ? [0] : parts[i].split(';').map(Number);
            for (let j = 0; j < codes.length; j++) {
                const c = codes[j];
                if (c === 0) state = { fg: null, bg: null, bold: false, underline: false };
                else if (c === 1) state.bold = true;
                else if (c === 22) state.bold = false;
                else if (c === 4) state.underline = true;
                else if (c === 24) state.underline = false;
                else if (c >= 30 && c <= 37) state.fg = ANSI[c - 30];
                else if (c === 39) state.fg = null;
                else if (c >= 40 && c <= 47) state.bg = ANSI[c - 40];
                else if (c === 49) state.bg = null;
                else if (c >= 90 && c <= 97) state.fg = ANSI_BRIGHT[c - 90];
                else if (c >= 100 && c <= 107) state.bg = ANSI_BRIGHT[c - 100];
                else if ((c === 38 || c === 48) && codes[j + 1] === 5) { state[c === 38 ? 'fg' : 'bg'] = xterm256(codes[j + 2]); j += 2; }
                else if ((c === 38 || c === 48) && codes[j + 1] === 2) { state[c === 38 ? 'fg' : 'bg'] = 'rgb(' + codes.slice(j + 2, j + 5).join(',') + ')'; j += 4; }
            }
        }
        return html;
    }

    /* ---------- History (per browser) ---------- */

    function readHistory() {
        try { return JSON.parse(localStorage.getItem(HISTORY_KEY)) || []; } catch (e) { return []; }
    }

    function addHistory(name, cli, exitCode) {
        const items = [{ name, cli, exitCode, at: Date.now() }, ...readHistory()].slice(0, 15);
        try { localStorage.setItem(HISTORY_KEY, JSON.stringify(items)); } catch (e) {}
        renderHistory();
    }

    function renderHistory() {
        const items = readHistory().filter(h => commands[h.name]);
        $('#history').hidden = !items.length;
        $('#history-list').replaceChildren(...items.map(h => el('li', {},
            el('a', { href: '#' + encodeURIComponent(h.name), title: h.cli }, (h.exitCode === 0 ? '✓ ' : '✗ ') + h.cli),
            el('span', {}, new Date(h.at).toLocaleString()))));
    }

    /* ---------- Wiring ---------- */

    const search = $('#search');
    search.addEventListener('input', () => renderNav(search.value));
    document.addEventListener('keydown', e => {
        if (e.key === '/' && !/input|textarea/i.test(document.activeElement.tagName)) { e.preventDefault(); search.focus(); }
        if (e.key === 'Escape' && document.activeElement === search) { search.value = ''; renderNav(); search.blur(); }
    });
    $('#menu-toggle').addEventListener('click', () => document.body.classList.toggle('menu-open'));

    const fromHash = () => {
        let name = location.hash.slice(1);
        try { name = decodeURIComponent(name); } catch (e) { /* malformed encoding: use as-is */ }
        showCommand(name || null);
    };
    window.addEventListener('hashchange', fromHash);

    renderNav();
    renderHistory();
    fromHash();
})();
</script>
</body>
</html>
