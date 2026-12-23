import { initAlerts } from './alerts';

initAlerts();

/**
 * Small, dependency-free UI behaviours used across the app:
 * dropdown menus, the mobile sidebar, dismissible alerts, confirmation prompts,
 * tab panels, dependent department → category selects and file-input previews.
 */

const closeAllDropdowns = (except = null) => {
    document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
        if (menu !== except) {
            menu.classList.add('hidden');
        }
    });
};

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-dropdown-toggle]');

    if (toggle) {
        const menu = toggle.closest('[data-dropdown]').querySelector('[data-dropdown-menu]');
        closeAllDropdowns(menu);
        menu.classList.toggle('hidden');
        return;
    }

    if (!event.target.closest('[data-dropdown-menu]')) {
        closeAllDropdowns();
    }

    const dismiss = event.target.closest('[data-dismiss]');
    if (dismiss) {
        dismiss.closest('[data-dismissible]')?.remove();
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    if (event.target.closest('[data-sidebar-open]')) {
        sidebar?.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
    } else if (event.target.closest('[data-sidebar-backdrop]')) {
        sidebar?.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    }

    const tab = event.target.closest('[data-tab]');
    if (tab) {
        const group = tab.closest('[data-tabs]');
        group.querySelectorAll('[data-tab]').forEach((t) => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
        group.querySelectorAll('[data-tab-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.tabPanel !== tab.dataset.tab);
        });
        const input = group.querySelector('[data-tab-input]');
        if (input) {
            input.value = tab.dataset.tab;
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAllDropdowns();
    }
});

document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// Category select that follows the chosen department (radio cards or a select).
document.querySelectorAll('[data-category-select]').forEach((categorySelect) => {
    const categories = JSON.parse(categorySelect.dataset.categories || '{}');
    const inputs = document.querySelectorAll(`[name="${categorySelect.dataset.departmentField}"]`);
    let selected = categorySelect.dataset.selected || '';

    const currentDepartment = () => {
        const input = Array.from(inputs).find((i) => (i.type === 'radio' ? i.checked : true));
        return input ? input.value : '';
    };

    const render = () => {
        const list = categories[currentDepartment()] || [];
        categorySelect.innerHTML = '';
        categorySelect.add(new Option(list.length ? 'Select a category (optional)' : 'No categories for this department', ''));
        list.forEach((category) => {
            categorySelect.add(new Option(category.name, category.id, false, String(category.id) === selected));
        });
        categorySelect.disabled = list.length === 0;
        selected = '';
    };

    inputs.forEach((input) => input.addEventListener('change', render));
    render();
});

// Chart tooltip: any element with data-tip="Title|line|line" shows it on hover or keyboard focus.
const tooltip = document.createElement('div');
tooltip.className = 'pointer-events-none fixed z-[60] hidden max-w-64 rounded-lg bg-slate-900 px-3 py-2 text-xs text-slate-200 shadow-lg';
tooltip.setAttribute('role', 'tooltip');
document.body.appendChild(tooltip);

const showTip = (el, x, y) => {
    const [title, ...lines] = el.dataset.tip.split('|');
    tooltip.replaceChildren();
    const head = document.createElement('p');
    head.className = 'font-semibold text-white';
    head.textContent = title;
    tooltip.appendChild(head);
    lines.forEach((line) => {
        const p = document.createElement('p');
        p.className = 'mt-0.5 tabular-nums';
        p.textContent = line;
        tooltip.appendChild(p);
    });
    tooltip.classList.remove('hidden');
    moveTip(x, y);
};

const moveTip = (x, y) => {
    const { offsetWidth: w, offsetHeight: h } = tooltip;
    const left = x + 14 + w > window.innerWidth ? x - w - 14 : x + 14;
    const top = Math.max(8, y - h - 12);
    tooltip.style.left = `${Math.max(8, left)}px`;
    tooltip.style.top = `${top}px`;
};

document.addEventListener('mouseover', (event) => {
    const el = event.target.closest('[data-tip]');
    if (el) {
        showTip(el, event.clientX, event.clientY);
    }
});
document.addEventListener('mousemove', (event) => {
    if (!tooltip.classList.contains('hidden') && event.target.closest('[data-tip]')) {
        moveTip(event.clientX, event.clientY);
    }
});
document.addEventListener('mouseout', (event) => {
    const el = event.target.closest('[data-tip]');
    if (el && !el.contains(event.relatedTarget)) {
        tooltip.classList.add('hidden');
    }
});
document.addEventListener('focusin', (event) => {
    const el = event.target.closest('[data-tip]');
    if (el) {
        const rect = el.getBoundingClientRect();
        showTip(el, rect.left + rect.width / 2, rect.top);
    }
});
document.addEventListener('focusout', () => tooltip.classList.add('hidden'));

// Show the names of chosen files under a file input.
document.querySelectorAll('[data-file-input]').forEach((input) => {
    const list = document.querySelector(input.dataset.fileInput);

    input.addEventListener('change', () => {
        list.innerHTML = '';
        Array.from(input.files).forEach((file) => {
            const item = document.createElement('li');
            item.className = 'truncate';
            item.textContent = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
            list.appendChild(item);
        });
    });
});
