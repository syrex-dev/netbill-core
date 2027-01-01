/* ==========================================================================
   TantriCell Custom Dropdown Enhancer (Zero Dependency, Livewire-Safe)
   Upgrades native <select> elements into modern floating popovers.
   v2: strictly loop-free MutationObserver + debounced scan + diff check.
   ========================================================================== */
(function () {
    'use strict';

    const CHEVRON_SVG = '<svg class="tc-select-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';
    const CHECK_SVG = '<svg class="tc-select-check" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>';
    const SEARCH_SVG = '<svg class="tc-select-search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>';

    let openState = null;
    let isEnhancing = false;
    let pendingTimer = null;

    function shouldEnhance(select) {
        if (!select || select.tagName !== 'SELECT') return false;
        if (select.dataset.tcEnhanced === '1') return false;
        if (select.hasAttribute('data-tc-skip')) return false;
        if (select.multiple) return false;
        if (select.size && select.size > 1) return false;
        if (select.closest('.tc-select')) return false;
        if (select.closest('.fi-fo-select:not(.fi-fo-select-native)')) return false;
        if (select.closest('.choices')) return false;
        return true;
    }

    function closeOpenMenu() {
        if (!openState) return;
        const { wrapper, trigger, menu } = openState;
        wrapper.classList.remove('is-open');
        trigger.setAttribute('aria-expanded', 'false');
        menu.classList.remove('is-visible');
        setTimeout(() => {
            if (menu.parentNode) menu.parentNode.removeChild(menu);
        }, 120);
        openState = null;
    }

    function getSelectedLabel(select) {
        const opt = select.options[select.selectedIndex];
        return opt ? opt.textContent.trim() : '-- Pilih --';
    }

    function syncTrigger(select, wrapper) {
        const label = wrapper.querySelector('.tc-select-label');
        const trigger = wrapper.querySelector('.tc-select-trigger');
        const nextText = getSelectedLabel(select);
        if (label && label.textContent !== nextText) {
            label.textContent = nextText;
        }
        if (trigger && trigger.disabled !== select.disabled) {
            trigger.disabled = select.disabled;
        }
    }

    function positionMenu(trigger, menu, lockedOpenUp) {
        const rect = trigger.getBoundingClientRect();
        const viewportH = window.innerHeight || document.documentElement.clientHeight;
        const viewportW = window.innerWidth || document.documentElement.clientWidth;

        menu.style.minWidth = Math.max(rect.width, 160) + 'px';
        menu.style.maxWidth = Math.min(Math.max(rect.width, 300), viewportW - 24) + 'px';

        const menuH = Math.min(menu.offsetHeight || 260, 320);
        const spaceBelow = viewportH - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUp = typeof lockedOpenUp === 'boolean'
            ? lockedOpenUp
            : (spaceBelow < Math.min(menuH, 220) && spaceAbove > spaceBelow);

        menu.classList.toggle('is-up', openUp);

        let left = rect.left;
        if (left + menu.offsetWidth > viewportW - 12) {
            left = Math.max(12, viewportW - menu.offsetWidth - 12);
        }
        menu.style.left = left + 'px';

        if (openUp) {
            menu.style.top = Math.max(12, rect.top - menu.offsetHeight - 6) + 'px';
        } else {
            menu.style.top = Math.min(viewportH - menu.offsetHeight - 12, rect.bottom + 6) + 'px';
        }

        return openUp;
    }

    function renderOptions(state, filterText) {
        const { select, list } = state;
        const q = (filterText || '').trim().toLowerCase();
        list.innerHTML = '';
        const visibleItems = [];

        Array.from(select.options).forEach((opt, idx) => {
            const text = opt.textContent.trim();
            if (q && !text.toLowerCase().includes(q)) return;

            const li = document.createElement('li');
            li.className = 'tc-select-option';
            li.setAttribute('role', 'option');
            li.dataset.value = opt.value;
            li.dataset.index = String(idx);

            const isSelected = idx === select.selectedIndex;
            if (isSelected) {
                li.classList.add('is-selected');
                li.setAttribute('aria-selected', 'true');
            }
            if (opt.disabled) {
                li.classList.add('is-disabled');
            }

            const span = document.createElement('span');
            span.className = 'tc-select-option-text';
            span.textContent = text;
            li.appendChild(span);

            if (isSelected) {
                li.insertAdjacentHTML('beforeend', CHECK_SVG);
            }

            if (!opt.disabled) {
                li.addEventListener('click', (e) => {
                    e.stopPropagation();
                    chooseOption(state, idx);
                });
            }

            list.appendChild(li);
            visibleItems.push(li);
        });

        if (visibleItems.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'tc-select-empty';
            empty.textContent = 'Tidak ditemukan';
            list.appendChild(empty);
        }

        state.items = visibleItems;
        state.activeIndex = visibleItems.findIndex((el) => el.classList.contains('is-selected'));
    }

    function highlightItem(state, newIdx) {
        if (!state.items || state.items.length === 0) return;
        state.items.forEach((el) => el.classList.remove('is-active'));
        const bounded = (newIdx + state.items.length) % state.items.length;
        state.activeIndex = bounded;
        const target = state.items[bounded];
        if (target) {
            target.classList.add('is-active');
            target.scrollIntoView({ block: 'nearest' });
        }
    }

    function chooseOption(state, optionIndex) {
        const { select, wrapper } = state;
        const changed = select.selectedIndex !== optionIndex;
        select.selectedIndex = optionIndex;
        syncTrigger(select, wrapper);
        closeOpenMenu();

        if (changed) {
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function openMenu(select, wrapper, trigger) {
        if (openState && openState.select === select) {
            closeOpenMenu();
            return;
        }
        closeOpenMenu();

        const menu = document.createElement('div');
        menu.className = 'tc-select-menu';
        if (document.documentElement.classList.contains('dark')) {
            menu.classList.add('dark');
        }
        if (document.body.classList.contains('tc-standalone')) {
            menu.classList.add('tc-standalone');
        }

        let searchInput = null;
        if (select.options.length >= 4 || select.hasAttribute('data-tc-searchable')) {
            const searchWrap = document.createElement('div');
            searchWrap.className = 'tc-select-search-wrap';
            searchWrap.insertAdjacentHTML('beforeend', SEARCH_SVG);
            searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.className = 'tc-select-search';
            searchInput.placeholder = 'Cari pilihan...';
            searchWrap.appendChild(searchInput);
            menu.appendChild(searchWrap);
        }

        const list = document.createElement('ul');
        list.className = 'tc-select-list';
        list.setAttribute('role', 'listbox');
        menu.appendChild(list);

        const state = { select, wrapper, trigger, menu, list, searchInput, activeIndex: -1, items: [], openUp: null };
        renderOptions(state, '');

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                renderOptions(state, searchInput.value);
                positionMenu(trigger, menu, state.openUp);
            });
            searchInput.addEventListener('click', (e) => e.stopPropagation());
        }

        document.body.appendChild(menu);
        state.openUp = positionMenu(trigger, menu, null);

        wrapper.classList.add('is-open');
        trigger.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(() => menu.classList.add('is-visible'));

        openState = state;

        if (searchInput) {
            setTimeout(() => searchInput.focus(), 20);
        }
    }

    function enhanceSelect(select) {
        if (!shouldEnhance(select)) return;

        select.dataset.tcEnhanced = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'tc-select';
        if (select.closest('.fi-pagination-records-per-page-select') || select.classList.contains('fi-select-input')) {
            wrapper.classList.add('tc-select-inline');
        }

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'tc-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.disabled = select.disabled;

        const label = document.createElement('span');
        label.className = 'tc-select-label';
        label.textContent = getSelectedLabel(select);
        trigger.appendChild(label);
        trigger.insertAdjacentHTML('beforeend', CHEVRON_SVG);

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(trigger);
        wrapper.appendChild(select);
        select.classList.add('tc-select-native-hidden');

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (!select.disabled) openMenu(select, wrapper, trigger);
        });

        select.addEventListener('change', () => syncTrigger(select, wrapper));

        // Only observe direct option additions/removals or disabled changes on <select> itself
        const optObserver = new MutationObserver(() => syncTrigger(select, wrapper));
        optObserver.observe(select, { childList: true, attributes: true, attributeFilter: ['disabled'] });
    }

    function scanAll() {
        if (isEnhancing) return;
        isEnhancing = true;
        try {
            const selects = document.querySelectorAll('select:not([data-tc-enhanced="1"])');
            selects.forEach(enhanceSelect);
        } finally {
            isEnhancing = false;
        }
    }

    function scheduleScan() {
        if (pendingTimer !== null) return;
        pendingTimer = setTimeout(() => {
            pendingTimer = null;
            scanAll();
        }, 80);
    }

    function nodeMayContainSelect(node) {
        if (!node || node.nodeType !== 1) return false;
        if (node.classList && (node.classList.contains('tc-select') || node.classList.contains('tc-select-menu'))) {
            return false;
        }
        if (node.tagName === 'SELECT') return node.dataset.tcEnhanced !== '1';
        return node.querySelector ? node.querySelector('select:not([data-tc-enhanced="1"])') !== null : false;
    }

    document.addEventListener('click', (e) => {
        if (!openState) return;
        if (!openState.wrapper.contains(e.target) && !openState.menu.contains(e.target)) {
            closeOpenMenu();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (!openState) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeOpenMenu();
        } else if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightItem(openState, openState.activeIndex + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightItem(openState, openState.activeIndex - 1);
        } else if (e.key === 'Enter' && openState.activeIndex >= 0) {
            const target = openState.items[openState.activeIndex];
            if (target && !target.classList.contains('is-disabled')) {
                e.preventDefault();
                chooseOption(openState, parseInt(target.dataset.index, 10));
            }
        }
    });

    window.addEventListener('resize', closeOpenMenu);
    window.addEventListener('scroll', (e) => {
        if (!openState) return;
        if (openState.menu.contains(e.target)) return;
        positionMenu(openState.trigger, openState.menu, openState.openUp);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scanAll);
    } else {
        scanAll();
    }

    const domObserver = new MutationObserver((mutations) => {
        if (isEnhancing) return;
        for (let i = 0; i < mutations.length; i++) {
            const added = mutations[i].addedNodes;
            for (let j = 0; j < added.length; j++) {
                if (nodeMayContainSelect(added[j])) {
                    scheduleScan();
                    return;
                }
            }
        }
    });
    domObserver.observe(document.body || document.documentElement, { childList: true, subtree: true });

    document.addEventListener('livewire:navigated', () => {
        closeOpenMenu();
        scheduleScan();
    });
})();
