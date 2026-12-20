// Light / dark mode. No saved choice = follow the device. The head script sets it before paint.
(function () {
    const root = document.documentElement;
    const KEY = 'spaa-mode';
    const mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const saved = () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } };
    const apply = () => {
        const m = saved();
        root.setAttribute('data-mode', (m === 'dark' || m === 'light') ? m : (mq && mq.matches ? 'dark' : 'light'));
        document.querySelectorAll('[data-mode-set]').forEach((b) => b.setAttribute('aria-pressed', String((m || 'auto') === b.dataset.modeSet)));
    };
    const save = (m) => { try { if (m === 'auto') localStorage.removeItem(KEY); else localStorage.setItem(KEY, m); } catch (e) { /* private mode */ } apply(); };
    if (mq && mq.addEventListener) mq.addEventListener('change', apply);
    document.addEventListener('DOMContentLoaded', () => {
        apply();
        document.querySelectorAll('[data-mode-toggle]').forEach((b) => b.addEventListener('click', () => save(root.getAttribute('data-mode') === 'dark' ? 'light' : 'dark')));
        document.querySelectorAll('[data-mode-set]').forEach((b) => b.addEventListener('click', () => save(b.dataset.modeSet)));
    });
})();

// Mobile menu, dismissible alerts and confirm-before-submit buttons.
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }

    // User menu: close on outside click, Escape, or when the mobile menu opens.
    const menus = [...document.querySelectorAll('[data-user-menu]')];
    if (menus.length) {
        document.addEventListener('click', (ev) => menus.forEach((m) => { if (m.open && !m.contains(ev.target)) m.open = false; }));
        document.addEventListener('keydown', (ev) => {
            if (ev.key !== 'Escape') return;
            menus.forEach((m) => { if (m.open) { m.open = false; m.querySelector('summary')?.focus(); } });
        });
        menus.forEach((m) => m.addEventListener('toggle', () => {
            if (m.open && nav && nav.classList.contains('open')) { nav.classList.remove('open'); toggle?.setAttribute('aria-expanded', 'false'); }
        }));
        toggle?.addEventListener('click', () => menus.forEach((m) => { m.open = false; }));
    }

    document.querySelectorAll('[data-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.alert')?.remove());
    });

    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (ev) => {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                ev.preventDefault();
            }
        });
    });
});

// Event registration: live total and guest limit.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-rsvp]').forEach((form) => {
        const a = form.querySelector('[data-adults]'), c = form.querySelector('[data-children]');
        const out = form.querySelector('[data-total]'), err = form.querySelector('[data-guest-error]');
        const btn = form.querySelector('button[type=submit]');
        const base = Number(form.dataset.base), fa = Number(form.dataset.adult), fc = Number(form.dataset.child), max = Number(form.dataset.max);
        const update = () => {
            const na = a ? Number(a.value) : 0, nc = c ? Number(c.value) : 0;
            const over = na + nc > max;
            if (err) err.hidden = !over;
            if (btn) btn.disabled = over;
            const total = base + na * fa + nc * fc;
            if (out) out.textContent = total > 0 ? total.toLocaleString('en-US') + ' BDT' : 'Free';
        };
        [a, c].forEach((el) => el && el.addEventListener('change', update));
    });
});

// Banner slideshow: auto-rotates, pauses on hover/focus, arrows, dots and swipe.
document.addEventListener('DOMContentLoaded', () => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-slideshow]').forEach((show) => {
        const slides = [...show.querySelectorAll('.banner-slide')];
        const dots = [...show.querySelectorAll('[data-dot]')];
        if (slides.length < 2) return;
        let cur = 0, timer = null;
        const go = (n) => {
            cur = (n + slides.length) % slides.length;
            slides.forEach((s, k) => { s.classList.toggle('active', k === cur); s.setAttribute('aria-hidden', k === cur ? 'false' : 'true'); });
            dots.forEach((d, k) => d.classList.toggle('active', k === cur));
        };
        const delay = Number(show.dataset.autoplay || 0);
        const start = () => { if (delay && !reduce) { stop(); timer = setInterval(() => go(cur + 1), delay); } };
        const stop = () => { if (timer) clearInterval(timer); timer = null; };
        show.querySelector('[data-prev]')?.addEventListener('click', () => { go(cur - 1); start(); });
        show.querySelector('[data-next]')?.addEventListener('click', () => { go(cur + 1); start(); });
        dots.forEach((d) => d.addEventListener('click', () => { go(Number(d.dataset.dot)); start(); }));
        show.addEventListener('mouseenter', stop); show.addEventListener('mouseleave', start);
        show.addEventListener('focusin', stop); show.addEventListener('focusout', start);
        let x0 = null;
        show.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
        show.addEventListener('touchend', (e) => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0; x0 = null;
            if (Math.abs(dx) > 40) { go(cur + (dx < 0 ? 1 : -1)); start(); }
        });
        start();
    });
});

// Banner editor: drag inside the frame to choose the visible area, slider to zoom.
// Uses the same CSS as the public banner: object-fit cover + object-position + scale around that point.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-banner-editor]').forEach((ed) => {
        const frame = ed.querySelector('[data-frame]'), img = ed.querySelector('[data-img]');
        const ix = ed.querySelector('[data-x]'), iy = ed.querySelector('[data-y]'), iz = ed.querySelector('[data-zoom]');
        let x = Number(ix.value), y = Number(iy.value);
        const apply = () => {
            const z = Number(iz.value);
            img.style.objectPosition = `${x}% ${y}%`;
            img.style.transformOrigin = `${x}% ${y}%`;
            img.style.transform = `scale(${z})`;
            ix.value = x.toFixed(2); iy.value = y.toFixed(2);
        };
        // How far (px) the image can move in each direction inside the frame.
        const slack = () => {
            const fw = frame.clientWidth, fh = frame.clientHeight, z = Number(iz.value);
            const nw = img.naturalWidth || fw, nh = img.naturalHeight || fh;
            const cover = Math.max(fw / nw, fh / nh);
            return [nw * cover * z - fw, nh * cover * z - fh];
        };
        let drag = null;
        frame.addEventListener('pointerdown', (e) => {
            drag = { px: e.clientX, py: e.clientY, x, y, s: slack() };
            frame.setPointerCapture(e.pointerId); frame.classList.add('dragging');
        });
        frame.addEventListener('pointermove', (e) => {
            if (!drag) return;
            // Only move along an axis where the image is bigger than the frame.
            if (drag.s[0] > 0.5) x = Math.min(100, Math.max(0, drag.x - (e.clientX - drag.px) / drag.s[0] * 100));
            if (drag.s[1] > 0.5) y = Math.min(100, Math.max(0, drag.y - (e.clientY - drag.py) / drag.s[1] * 100));
            apply();
        });
        const end = () => { drag = null; frame.classList.remove('dragging'); };
        frame.addEventListener('pointerup', end); frame.addEventListener('pointercancel', end);
        iz.addEventListener('input', apply);
        ed.querySelector('[data-reset]')?.addEventListener('click', () => { x = 50; y = 50; iz.value = 1; apply(); });
        apply();
    });
});

// "Open to non-members" switch shows/hides the non-member fee.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-target]').forEach((cb) => {
        const target = document.querySelector(cb.dataset.toggleTarget);
        const sync = () => { if (target) target.style.opacity = cb.checked ? '1' : '.45'; };
        cb.addEventListener('change', sync); sync();
    });
});

// Markdown editor: toolbar, Write/Preview tabs, load a .md file.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-md-editor]').forEach((ed) => {
        const ta = ed.querySelector('[data-md-input]'), pv = ed.querySelector('[data-md-preview]');
        const tabs = ed.querySelectorAll('[data-md-tab]'), toolbar = ed.querySelector('[data-md-toolbar]');
        const token = ed.closest('form')?.querySelector('input[name=_token]')?.value || '';

        const wrap = (before, after, placeholder) => {
            const s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e) || placeholder;
            ta.setRangeText(before + sel + after, s, e, 'select');
            ta.selectionStart = s + before.length; ta.selectionEnd = s + before.length + sel.length; ta.focus();
        };
        const prefixLines = (fn) => {
            const s = ta.value.lastIndexOf('\n', ta.selectionStart - 1) + 1, e = ta.selectionEnd;
            const lines = (ta.value.slice(s, e) || 'Item').split('\n').map(fn);
            ta.setRangeText(lines.join('\n'), s, e, 'end'); ta.focus();
        };
        const insertBlock = (text) => {
            const s = ta.selectionStart, pre = s > 0 && ta.value[s - 1] !== '\n' ? '\n\n' : '';
            ta.setRangeText(pre + text + '\n', s, ta.selectionEnd, 'end'); ta.focus();
        };
        const actions = {
            bold: () => wrap('**', '**', 'bold text'),
            italic: () => wrap('*', '*', 'italic text'),
            h2: () => prefixLines((l) => '## ' + l.replace(/^#+\s*/, '')),
            ul: () => prefixLines((l) => '- ' + l),
            ol: () => prefixLines((l, i) => (i + 1) + '. ' + l),
            link: () => wrap('[', '](https://)', 'link text'),
            table: () => insertBlock('| Column 1 | Column 2 | Column 3 |\n|----------|:--------:|---------:|\n| Text     | Centered | 100      |\n| Text     | Centered | 200      |'),
        };
        toolbar.querySelectorAll('[data-md]').forEach((b) => b.addEventListener('click', () => actions[b.dataset.md]()));

        const show = async (which) => {
            tabs.forEach((t) => t.classList.toggle('active', t.dataset.mdTab === which));
            const preview = which === 'preview';
            ta.hidden = preview; pv.hidden = !preview; toolbar.classList.toggle('disabled', preview);
            if (!preview) return;
            pv.innerHTML = '<p class="muted">Loading preview…</p>';
            try {
                const body = new URLSearchParams({ text: ta.value, _token: token });
                const res = await fetch(ed.dataset.previewUrl, { method: 'POST', body, headers: { 'X-CSRF-TOKEN': token }, credentials: 'same-origin' });
                pv.innerHTML = res.ok ? (await res.text()) || '<p class="muted">Nothing to preview.</p>' : '<p class="field-error">Preview failed. Your text is not lost.</p>';
            } catch (e) { pv.innerHTML = '<p class="field-error">Preview failed. Your text is not lost.</p>'; }
        };
        tabs.forEach((t) => t.addEventListener('click', () => show(t.dataset.mdTab)));

        ed.querySelector('[data-md-file]')?.addEventListener('change', (e) => {
            const f = e.target.files[0];
            if (!f) return;
            if (f.size > 200 * 1024) { alert('That file is larger than 200 KB.'); e.target.value = ''; return; }
            if (ta.value.trim() && !confirm('Replace the current text with "' + f.name + '"?')) { e.target.value = ''; return; }
            const r = new FileReader();
            r.onload = () => { ta.value = String(r.result).replace(/^﻿/, ''); show('write'); };
            r.readAsText(f, 'UTF-8');
            e.target.value = '';
        });
    });
});

// Copy buttons next to account numbers; auto-submit the plan picker.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.parentElement.querySelector('[data-copy-text]')?.textContent.trim() || '';
            try { await navigator.clipboard.writeText(text); btn.textContent = 'Copied'; setTimeout(() => { btn.textContent = 'Copy'; }, 1500); } catch (e) { /* ignore */ }
        });
    });
    document.querySelectorAll('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));
    // ---- Community feed ----
    // Like without reloading the page (the form still works without JavaScript).
    document.querySelectorAll('form[data-like]').forEach((form) => {
        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const btn = form.querySelector('button');
            btn.disabled = true;
            try {
                const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error('like failed');
                const data = await res.json();
                btn.classList.toggle('liked', data.liked);
                btn.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
                btn.querySelector('[data-like-count]').textContent = data.count || '';
            } catch (e) { form.submit(); }
            btn.disabled = false;
        });
    });

    // Text boxes that grow with their content.
    document.querySelectorAll('textarea[data-autogrow]').forEach((ta) => {
        const grow = () => { ta.style.height = 'auto'; ta.style.height = ta.scrollHeight + 2 + 'px'; };
        ta.addEventListener('input', grow);
        if (ta.value) grow();
    });

    const composer = document.querySelector('[data-composer]');
    if (composer) {
        const input = composer.querySelector('[data-image-input]');
        const previews = composer.querySelector('[data-image-previews]');
        input.addEventListener('change', () => {
            const max = parseInt(input.dataset.max, 10) || 4;
            previews.innerHTML = '';
            if (input.files.length > max) {
                alertBox(`You can add up to ${max} photos to a post.`);
                input.value = '';
                return;
            }
            Array.from(input.files).forEach((f) => {
                const img = document.createElement('img');
                img.alt = '';
                img.src = URL.createObjectURL(f);
                previews.appendChild(img);
            });
        });
        // PDF attachments: list the chosen files by name.
        const pdfInput = composer.querySelector('[data-pdf-input]');
        const pdfList = composer.querySelector('[data-pdf-list]');
        if (pdfInput && pdfList) {
            pdfInput.addEventListener('change', () => {
                const max = parseInt(pdfInput.dataset.max, 10) || 3;
                const maxMb = parseFloat(pdfInput.dataset.maxMb) || 10;
                pdfList.innerHTML = '';
                pdfList.hidden = true;
                const files = Array.from(pdfInput.files);
                if (files.length > max) {
                    alertBox(`You can attach up to ${max} PDF files to a post.`);
                    pdfInput.value = '';
                    return;
                }
                const big = files.find((f) => f.size > maxMb * 1048576);
                if (big) {
                    alertBox(`${big.name} is larger than ${maxMb} MB.`);
                    pdfInput.value = '';
                    return;
                }
                files.forEach((f) => {
                    const li = document.createElement('li');
                    li.textContent = `📄 ${f.name} (${f.size >= 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(f.size / 1024)) + ' KB'})`;
                    pdfList.appendChild(li);
                });
                pdfList.hidden = files.length === 0;
            });
        }
        const pollFields = composer.querySelector('[data-poll-fields]');
        const pollFlag = composer.querySelector('[data-poll-flag]');
        composer.querySelector('[data-poll-toggle]').addEventListener('click', () => {
            const show = pollFields.hidden;
            pollFields.hidden = !show;
            pollFlag.value = show ? '1' : '';
            if (show) pollFields.querySelector('input[name=poll_question]').focus();
        });
        composer.querySelector('[data-poll-add]').addEventListener('click', () => {
            const box = composer.querySelector('[data-poll-options]');
            const n = box.querySelectorAll('input').length;
            if (n >= 10) return;
            const inp = document.createElement('input');
            inp.type = 'text'; inp.name = 'poll_options[]'; inp.maxLength = 150; inp.placeholder = 'Option ' + (n + 1);
            box.appendChild(inp);
            inp.focus();
        });
    }
    // Inline message instead of a browser dialog.
    function alertBox(msg) {
        const div = document.createElement('div');
        div.className = 'alert alert-error';
        div.textContent = msg;
        composer.prepend(div);
        setTimeout(() => div.remove(), 5000);
    }
    // ---- Bold + emoji tools for feed posts and comments ----
    const EMOJI = '😀 😃 😄 😁 😆 😅 😂 🤣 😊 😇 🙂 😉 😍 🥰 😘 😋 😎 🤩 🥳 🤗 🤔 😐 😮 😢 😭 😡 🙏 👍 👎 👏 🙌 💪 👋 🤝 ✌️ 👌 ❤️ 🧡 💛 💚 💙 💜 🔥 ✨ 🎉 🎊 🎂 🎓 📚 🔬 ⚛️ 🧲 💡 📷 🌿 🍵 ☕ 🏏 ⚽ 🇧🇩 ✅ ❗'.split(' ');
    const textareaFor = (tools) => tools.closest('form').querySelector('textarea');
    const insertAt = (ta, before, after = '') => {
        const s = ta.selectionStart ?? ta.value.length, e = ta.selectionEnd ?? s;
        const sel = ta.value.slice(s, e);
        ta.value = ta.value.slice(0, s) + before + sel + after + ta.value.slice(e);
        const pos = sel ? s + before.length + sel.length + after.length : s + before.length;
        ta.focus();
        ta.setSelectionRange(sel ? s + before.length : pos, sel ? s + before.length + sel.length : pos);
        ta.dispatchEvent(new Event('input'));
    };
    const toggleBold = (ta) => {
        const s = ta.selectionStart, e = ta.selectionEnd, v = ta.value;
        if (v.slice(s - 2, s) === '**' && v.slice(e, e + 2) === '**') { // already bold: unwrap
            ta.value = v.slice(0, s - 2) + v.slice(s, e) + v.slice(e + 2);
            ta.focus(); ta.setSelectionRange(s - 2, e - 2); ta.dispatchEvent(new Event('input'));
            return;
        }
        insertAt(ta, '**', '**');
    };
    document.querySelectorAll('[data-text-tools]').forEach((tools) => {
        const ta = textareaFor(tools);
        if (!ta) return;
        tools.querySelector('[data-tt-bold]').addEventListener('click', () => toggleBold(ta));
        ta.addEventListener('keydown', (ev) => {
            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'b') { ev.preventDefault(); toggleBold(ta); }
        });
        const toggle = tools.querySelector('[data-tt-emoji-toggle]');
        const panel = tools.querySelector('[data-tt-emoji-panel]');
        toggle.addEventListener('click', () => {
            if (!panel.childElementCount) { // build on first open
                EMOJI.forEach((em) => {
                    const b = document.createElement('button');
                    b.type = 'button'; b.textContent = em; b.setAttribute('role', 'option');
                    b.addEventListener('click', () => { insertAt(ta, em); panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); });
                    panel.appendChild(b);
                });
            }
            panel.hidden = !panel.hidden;
            toggle.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
        });
    });
    document.addEventListener('click', (ev) => {
        document.querySelectorAll('[data-tt-emoji-panel]:not([hidden])').forEach((p) => {
            if (!p.parentElement.contains(ev.target)) { p.hidden = true; p.previousElementSibling.setAttribute('aria-expanded', 'false'); }
        });
    });
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape') document.querySelectorAll('[data-tt-emoji-panel]:not([hidden])').forEach((p) => { p.hidden = true; });
    });
    // Theme picker (admin settings): preview a theme on this page before saving.
    document.querySelectorAll('[data-theme-picker] input[name=theme]').forEach((r) => {
        r.addEventListener('change', () => document.documentElement.setAttribute('data-theme', r.value));
    });
});

// Admin: collapsible menu on phones.
document.addEventListener('DOMContentLoaded', () => {
    const btn = document.querySelector('[data-admin-nav-toggle]');
    if (!btn) return;
    const side = btn.closest('.admin-sidebar');
    btn.addEventListener('click', () => {
        const open = side.classList.toggle('nav-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});

// Tables: when a table is wider than its box, show each row as a card
// (column name beside each value) instead of scrolling sideways.
window.fitTables = (root = document) => {
    const tables = [...root.querySelectorAll('.table-wrap > table.table')];
    if (!tables.length) return;
    tables.forEach((t) => {
        const heads = [...t.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        t.querySelectorAll('tbody tr').forEach((tr) => {
            [...tr.children].forEach((td, i) => {
                if (!td.textContent.trim() && !td.querySelector('img, input, button, select, a')) { td.classList.add('td-blank'); return; }
                if (heads[i] && !td.hasAttribute('data-label')) td.setAttribute('data-label', heads[i]);
            });
        });
    });
    const fit = () => tables.forEach((t) => {
        t.classList.remove('table-stack');
        const wrap = t.parentElement;
        if (wrap.scrollWidth > wrap.clientWidth + 1) t.classList.add('table-stack');
    });
    fit();
    if (root === document) {
        let timer;
        window.addEventListener('resize', () => { clearTimeout(timer); timer = setTimeout(() => window.fitTables(), 150); });
    }
};
document.addEventListener('DOMContentLoaded', () => window.fitTables());

// Live search: forms marked data-live update their results as you type,
// without reloading the page. Without JavaScript they submit normally.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-live]').forEach((form) => {
        let timer, ctrl, last = '';
        form.querySelectorAll('button[type=submit]').forEach((b) => { b.hidden = true; });
        const run = () => {
            const params = new URLSearchParams(new FormData(form));
            [...params.keys()].forEach((k) => { if (params.get(k) === '') params.delete(k); });
            const qs = params.toString();
            if (qs === last) return;
            last = qs;
            const url = form.action + (qs ? '?' + qs : '');
            if (ctrl) ctrl.abort();
            ctrl = new AbortController();
            document.querySelectorAll('[data-live-results]').forEach((r) => r.classList.add('is-loading'));
            fetch(url, { signal: ctrl.signal, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
                .then((res) => res.text())
                .then((html) => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const fresh = doc.querySelectorAll('[data-live-results]');
                    document.querySelectorAll('[data-live-results]').forEach((r, i) => {
                        if (fresh[i]) { r.replaceWith(fresh[i]); if (window.fitTables) window.fitTables(fresh[i]); }
                    });
                    history.replaceState(null, '', url);
                })
                .catch((e) => { if (e.name !== 'AbortError') form.submit(); })
                .finally(() => document.querySelectorAll('[data-live-results]').forEach((r) => r.classList.remove('is-loading')));
        };
        last = new URLSearchParams(location.search).toString();
        form.addEventListener('input', (e) => {
            clearTimeout(timer);
            timer = setTimeout(run, e.target.matches('input[type=search], input[type=text]') ? 300 : 0);
        });
        form.addEventListener('change', () => { clearTimeout(timer); run(); });
        form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(timer); run(); });
    });
});

// Committee person form: filter the member list.
document.addEventListener('DOMContentLoaded', () => {
    const filter = document.querySelector('[data-member-filter]');
    const select = document.querySelector('[data-member-select]');
    if (filter && select) {
        filter.addEventListener('input', () => {
            const q = filter.value.trim().toLowerCase();
            [...select.options].forEach((o) => { o.hidden = q !== '' && o.value !== '' && !o.textContent.toLowerCase().includes(q); });
        });
        filter.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    }
});

// Committee person form (past committees): show the no-account fields only when no member is chosen.
document.addEventListener('DOMContentLoaded', () => {
    const select = document.querySelector('[data-member-select]');
    const box = document.querySelector('.no-account-fields');
    if (!select || !box) return;
    const sync = () => { box.hidden = select.value !== ''; };
    select.addEventListener('change', sync);
    sync();
});

// Profile popup: clicking a member's name (any link with data-member) opens their card in a floating window.
// Ctrl/Cmd/middle-click still open the full page in a new tab. Without JavaScript the link just goes to the page.
(function () {
    let dlg = null;
    let body = null;
    const cache = new Map();
    const build = () => {
        dlg = document.createElement('dialog');
        dlg.className = 'profile-pop';
        dlg.setAttribute('aria-labelledby', 'profile-pop-title');
        dlg.innerHTML = '<button type="button" class="profile-pop-close" aria-label="Close">&times;</button><div class="profile-pop-body"></div>';
        body = dlg.querySelector('.profile-pop-body');
        dlg.querySelector('.profile-pop-close').addEventListener('click', () => dlg.close());
        // Click on the dimmed backdrop closes it.
        dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
        dlg.addEventListener('close', () => document.documentElement.classList.remove('profile-pop-open'));
        document.body.appendChild(dlg);
    };
    const cardUrl = (a, id) => {
        const href = a.getAttribute('href') || '';
        const base = href.replace(/\/(directory|admin\/members)\/\d+[^]*$/, '');
        return (base !== href ? base : '') + '/people/' + id + '/card';
    };
    const open = async (a, id) => {
        if (!dlg) build();
        body.innerHTML = '<p class="profile-pop-loading muted">Loading…</p>';
        if (!dlg.open) {
            if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
            document.documentElement.classList.add('profile-pop-open');
        }
        try {
            let html = cache.get(id);
            if (html === undefined) {
                const res = await fetch(cardUrl(a, id), { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
                html = await res.text();
                if (res.ok) cache.set(id, html);
                if (!/class="profile-card/.test(html)) throw new Error('bad response');
            }
            body.innerHTML = html;
        } catch (e) {
            body.innerHTML = '';
            const p = document.createElement('p');
            p.className = 'profile-pop-loading';
            p.innerHTML = 'Couldn’t load this profile. <a></a>';
            const link = p.querySelector('a');
            link.href = a.href;
            link.textContent = 'Open the page instead';
            body.appendChild(p);
        }
        dlg.querySelector('.profile-pop-close').focus();
    };
    document.addEventListener('click', (e) => {
        const a = e.target.closest && e.target.closest('a[data-member]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        const id = parseInt(a.dataset.member, 10);
        if (!id) return;
        e.preventDefault();
        open(a, id);
    });
})();
