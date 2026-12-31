/* ==========================================================================
   TantriCell Custom Dropdown Enhancer (Zero Dependency, Livewire-Safe)
   Upgrades native <select> elements into modern floating popovers.
   ========================================================================== */
(function () {
    'use strict';

    const CHEVRON_SVG = '<svg class="tc-select-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';
    const CHECK_SVG = '<svg class="tc-select-check" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>';

    let openState = null; // { select, wrapper, trigger, menu, list, searchInput, activeIndex, items }

    function shouldEnhance(select) {
        if (!select || select.tagName !== 'SELECT') return false;
        if (select.dataset.tcEnhanced === '1') return false;
        if (select.hasAttribute('data-tc-skip')) return false;
        if (select.multiple) return false;
        if (select.size && select.size > 1) return false;
        // Skip selects inside Filament's non-native custom select component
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
        if (label) label.textContent = getSelectedLabel(select);
        if (trigger) trigger.disabled = select.disabled;
    }

    function positionMenu(trigger, menu) {
        const rect = trigger.getBoundingClientRect();
        const viewportH = window.innerHeight || document.documentElement.clientHeight;
        const viewportW = window.innerWidth || document.documentElement.clientWidth;

        menu.style.minWidth = Math.max(rect.width, 160) + 'px';
        menu.style.maxWidth = Math.min(Math.max(rect.width, 300), viewportW - 24) + 'px';

        // Measure height after mount
        const menuH = Math.min(menu.offsetHeight || 260, 320);
        const spaceBelow = viewportH - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUp = spaceBelow < Math.min(menuH, 220) && spaceAbove > spaceBelow;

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
        if (select.options.length >= 7) {
            const searchWrap = document.createElement('div');
            searchWrap.className = 'tc-select-search-wrap';
            searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.className = 'tc-select-search';
            searchInput.placeholder = 'Cari...';
            searchWrap.appendChild(searchInput);
            menu.appendChild(searchWrap);
        }

        const list = document.createElement('ul');
        list.className = 'tc-select-list';
        list.setAttribute('role', 'listbox');
        menu.appendChild(list);

        const state = { select, wrapper, trigger, menu, list, searchInput, activeIndex: -1, items: [] };
        renderOptions(state, '');

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                renderOptions(state, searchInput.value);
                positionMenu(trigger, menu);
            });
            searchInput.addEventListener('click', (e) => e.stopPropagation());
        }

        document.body.appendChild(menu);
        positionMenu(trigger, menu);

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

        // Watch for Livewire changing options or selected state
        const optObserver = new MutationObserver(() => syncTrigger(select, wrapper));
        optObserver.observe(select, { childList: true, attributes: true, attributeFilter: ['disabled'], subtree: true });
    }

    function scanAll(root) {
        const scope = root && root.querySelectorAll ? root : document;
        scope.querySelectorAll('select').forEach(enhanceSelect);

        // Keep existing triggers in sync after Livewire morphs
        document.querySelectorAll('select[data-tc-enhanced="1"]').forEach((select) => {
            const wrapper = select.closest('.tc-select');
            if (wrapper) syncTrigger(select, wrapper);
        });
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
        positionMenu(openState.trigger, openState.menu);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => scanAll(document));
    } else {
        scanAll(document);
    }

    // Re-scan when Livewire updates the DOM (modals, tabs, SPA navigation)
    const domObserver = new MutationObserver((mutations) => {
        let needsScan = false;
        for (const m of mutations) {
            if (m.addedNodes.length > 0) {
                needsScan = true;
                break;
            }
        }
        if (needsScan) scanAll(document);
    });
    domObserver.observe(document.documentElement, { childList: true, subtree: true });

    document.addEventListener('livewire:navigated', () => {
        closeOpenMenu();
        scanAll(document);
    });
})();
