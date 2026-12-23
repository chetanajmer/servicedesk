/**
 * Live ticket alerts: polls for new notifications, shows a toast, rings,
 * shakes the bell and (optionally) raises a desktop notification.
 * Configuration comes from Admin → Settings via <body data-alerts="{...}">.
 */

let audioContext = null;

const getAudio = () => {
    if (!audioContext) {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        audioContext = Ctx ? new Ctx() : null;
    }
    return audioContext;
};

// Browsers only allow sound after the user has interacted with the page once.
const unlockAudio = () => {
    const ctx = getAudio();
    if (ctx && ctx.state === 'suspended') {
        ctx.resume();
    }
};
['pointerdown', 'keydown'].forEach((type) => document.addEventListener(type, unlockAudio, { passive: true }));

/** Play one tone with a soft attack and exponential decay. */
const tone = (ctx, { freq, start, duration, type = 'sine', gain = 0.3 }) => {
    const osc = ctx.createOscillator();
    const amp = ctx.createGain();
    osc.type = type;
    osc.frequency.value = freq;
    amp.gain.setValueAtTime(0.0001, start);
    amp.gain.exponentialRampToValueAtTime(gain, start + 0.015);
    amp.gain.exponentialRampToValueAtTime(0.0001, start + duration);
    osc.connect(amp).connect(ctx.destination);
    osc.start(start);
    osc.stop(start + duration + 0.05);
};

const patterns = {
    chime: (ctx, t, g) => {
        tone(ctx, { freq: 880, start: t, duration: 0.5, gain: g });
        tone(ctx, { freq: 1318.5, start: t + 0.18, duration: 0.7, gain: g });
        return 0.9;
    },
    bell: (ctx, t, g) => {
        [1, 2.0, 3.01, 4.2].forEach((ratio, i) => {
            tone(ctx, { freq: 620 * ratio, start: t, duration: 1.4 - i * 0.25, gain: g / (i + 1) });
        });
        return 1.4;
    },
    'ding-dong': (ctx, t, g) => {
        tone(ctx, { freq: 659.25, start: t, duration: 0.6, type: 'triangle', gain: g });
        tone(ctx, { freq: 523.25, start: t + 0.45, duration: 0.9, type: 'triangle', gain: g });
        return 1.4;
    },
    beep: (ctx, t, g) => {
        [0, 0.18, 0.36].forEach((offset) => tone(ctx, { freq: 1000, start: t + offset, duration: 0.12, type: 'square', gain: g * 0.4 }));
        return 0.6;
    },
};

/**
 * Ring `repeat` times. Returns false when the browser blocked audio
 * (no user interaction with the page yet).
 */
export const playSound = (type = 'chime', volume = 70, repeat = 1) => {
    const ctx = getAudio();
    if (!ctx) {
        return false;
    }
    if (ctx.state === 'suspended') {
        ctx.resume();
    }
    if (ctx.state !== 'running') {
        return false;
    }

    const gain = Math.max(0.0002, (volume / 100) * 0.35);
    const play = patterns[type] || patterns.chime;
    let t = ctx.currentTime + 0.05;
    for (let i = 0; i < repeat; i++) {
        t += play(ctx, t, gain) + 0.35;
    }
    return true;
};

const eventStyles = {
    new_ticket: { label: 'New ticket', color: '#257de0' },
    assigned: { label: 'Assigned to you', color: '#f47230' },
    status: { label: 'Status update', color: '#008a17' },
    reply: { label: 'New reply', color: '#6a4ce2' },
};

const toastContainer = () => {
    let el = document.querySelector('[data-toasts]');
    if (!el) {
        el = document.createElement('div');
        el.dataset.toasts = '';
        el.className = 'pointer-events-none fixed right-4 top-20 z-[70] flex w-[22rem] max-w-[calc(100vw-2rem)] flex-col gap-3';
        el.setAttribute('aria-live', 'polite');
        document.body.appendChild(el);
    }
    return el;
};

const element = (tag, className, text) => {
    const el = document.createElement(tag);
    if (className) {
        el.className = className;
    }
    if (text !== undefined) {
        el.textContent = text;
    }
    return el;
};

const showToast = (item, { soundBlocked = false } = {}) => {
    const style = eventStyles[item.event] || eventStyles.status;
    const toast = element('div', 'pointer-events-auto toast-in overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-slate-900/10');
    const body = element('div', 'flex gap-3 p-4');
    body.style.borderLeft = `4px solid ${style.color}`;

    const icon = element('span', 'flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700 bell-ring');
    icon.innerHTML = '<svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>';

    const content = element('div', 'min-w-0 flex-1');
    const meta = element('p', 'text-[11px] font-semibold uppercase tracking-wide text-slate-500', `${style.label}${item.ticket_number ? ' · ' + item.ticket_number : ''}`);
    const title = element('p', 'mt-0.5 text-sm font-semibold text-slate-900', item.title);
    const message = element('p', 'mt-0.5 line-clamp-3 text-sm text-slate-600', item.message);
    content.append(meta, title, message);

    if (item.priority === 'critical') {
        content.appendChild(element('p', 'mt-1.5 inline-flex rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-semibold text-red-700 ring-1 ring-red-600/20', 'Critical priority'));
    }

    const actions = element('div', 'mt-3 flex items-center gap-3');
    const view = element('a', 'rounded-md bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-500', 'View ticket');
    view.href = item.url;
    const dismiss = element('button', 'text-xs font-medium text-slate-500 hover:text-slate-700', 'Dismiss');
    dismiss.type = 'button';
    actions.append(view, dismiss);
    content.appendChild(actions);

    if (soundBlocked) {
        content.appendChild(element('p', 'mt-2 text-[11px] text-amber-700', 'Sound is blocked until you click anywhere on the page once.'));
    }

    body.append(icon, content);
    toast.appendChild(body);
    toastContainer().prepend(toast);

    const close = () => {
        toast.classList.add('toast-out');
        setTimeout(() => toast.remove(), 250);
    };
    dismiss.addEventListener('click', close);
    setTimeout(close, item.priority === 'critical' ? 30000 : 12000);
};

const updateBell = (count) => {
    document.querySelectorAll('[data-bell-count]').forEach((badge) => {
        badge.textContent = count > 9 ? '9+' : String(count);
        badge.classList.toggle('hidden', count === 0);
    });
};

const ringBell = () => {
    document.querySelectorAll('[data-bell]').forEach((bell) => {
        bell.classList.remove('bell-ring');
        void bell.offsetWidth; // restart the animation
        bell.classList.add('bell-ring');
    });
};

const desktopNotify = (item) => {
    if (!('Notification' in window) || Notification.permission !== 'granted' || !document.hidden) {
        return;
    }
    const n = new Notification(item.title, {
        body: `${item.ticket_number ? item.ticket_number + ' — ' : ''}${item.message}`,
        tag: item.id,
    });
    n.onclick = () => {
        window.focus();
        window.location.href = item.url;
    };
};

const startPolling = (config, pollUrl, since) => {
    const seen = new Set();
    let after = since;
    let originalTitle = document.title;
    let unseenWhileHidden = 0;

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            unseenWhileHidden = 0;
            document.title = originalTitle;
        }
    });

    const poll = async () => {
        try {
            const response = await fetch(`${pollUrl}?after=${encodeURIComponent(after)}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (response.status === 401 || response.status === 419) {
                return; // signed out — stop polling
            }
            if (response.ok) {
                const data = await response.json();
                after = data.server_time || after;
                updateBell(data.unread);

                const fresh = data.items.filter((item) => !seen.has(item.id));
                fresh.forEach((item) => seen.add(item.id));

                if (fresh.length) {
                    const ringing = fresh.filter((item) => config.ringEvents.includes(item.event));
                    let soundBlocked = false;

                    if (ringing.length) {
                        ringBell();
                        if (config.sound) {
                            const critical = ringing.some((item) => item.priority === 'critical');
                            soundBlocked = !playSound(config.soundType, config.volume, critical ? Math.max(config.repeat, 3) : config.repeat);
                        }
                    }

                    fresh.forEach((item) => {
                        if (config.popup) {
                            showToast(item, { soundBlocked: soundBlocked && config.ringEvents.includes(item.event) });
                        }
                        if (config.desktop) {
                            desktopNotify(item);
                        }
                    });

                    if (document.hidden) {
                        unseenWhileHidden += fresh.length;
                        document.title = `(${unseenWhileHidden}) ${originalTitle}`;
                    }
                }
            }
        } catch {
            // Network hiccup — try again on the next tick.
        }
        setTimeout(poll, Math.max(5, config.pollSeconds) * 1000);
    };

    setTimeout(poll, 3000);
};

export const initAlerts = () => {
    const body = document.body;
    if (!body.dataset.alerts || !body.dataset.pollUrl) {
        return;
    }

    const config = JSON.parse(body.dataset.alerts);

    // "Enable desktop alerts" button in the bell menu (permission needs a click).
    document.querySelectorAll('[data-enable-desktop]').forEach((button) => {
        const refresh = () => button.classList.toggle('hidden', !config.desktop || !('Notification' in window) || Notification.permission !== 'default');
        refresh();
        button.addEventListener('click', async () => {
            await Notification.requestPermission();
            refresh();
        });
    });

    // "Test sound" buttons (settings page and bell menu).
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-test-sound]');
        if (!button) {
            return;
        }
        const form = button.closest('form');
        const type = form?.querySelector('[name="alerts_sound_type"]')?.value || config.soundType;
        const volume = Number(form?.querySelector('[name="alerts_volume"]')?.value ?? config.volume);
        const repeat = Number(form?.querySelector('[name="alerts_repeat"]')?.value ?? 1);
        unlockAudio();
        setTimeout(() => playSound(type, volume, repeat), 50);
        ringBell();
    });

    startPolling(config, body.dataset.pollUrl, body.dataset.since);
};
