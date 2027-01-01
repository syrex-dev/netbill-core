/* ==========================================================================
   TantriCell Mobile Table-to-Card Labeler (Livewire-Safe, Loop-Free)
   Annotates:
     1) Filament 5 .fi-ta-table cells with data-tc-label / data-tc-actions
     2) Custom Blade tables inside .fi-page with .tc-auto-card + data-tc-label
   so @media (max-width: 767px) renders zero-scroll stacked cards on mobile.
   Desktop/tablet (>= 768px) remains 100% untouched standard table.
   ========================================================================== */
(function () {
    'use strict';

    let pendingTimer = null;

    function extractHeaderText(cell) {
        const clone = cell.cloneNode(true);
        clone.querySelectorAll('svg, button.fi-sr-only, .fi-sr-only, input').forEach((el) => el.remove());
        return (clone.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function labelFilamentTable(table) {
        if (!table || !table.classList.contains('fi-ta-table')) return;

        const headerRow = table.querySelector('thead tr');
        if (!headerRow) return;

        const headers = Array.from(headerRow.children).map((th) => {
            if (th.classList.contains('fi-ta-selection-cell')) return null;
            return extractHeaderText(th) || null;
        });

        table.querySelectorAll('tbody tr.fi-ta-row').forEach((row) => {
            const cells = Array.from(row.children);
            const hasSelection = cells.some((c) => c.classList.contains('fi-ta-selection-cell'));
            let primaryAssigned = false;

            cells.forEach((td, idx) => {
                if (td.classList.contains('fi-ta-selection-cell')) {
                    if (td.dataset.tcSelect !== '1') td.dataset.tcSelect = '1';
                    return;
                }

                if (td.querySelector('.fi-ta-actions')) {
                    if (td.dataset.tcActions !== '1') td.dataset.tcActions = '1';
                    if (td.hasAttribute('data-tc-label')) td.removeAttribute('data-tc-label');
                    if (td.hasAttribute('data-tc-primary')) td.removeAttribute('data-tc-primary');
                    return;
                }

                const label = headers[idx] || '';
                if (label !== '') {
                    if (td.dataset.tcLabel !== label) td.dataset.tcLabel = label;

                    if (!primaryAssigned) {
                        if (td.dataset.tcPrimary !== '1') td.dataset.tcPrimary = '1';
                        primaryAssigned = true;
                    } else if (td.hasAttribute('data-tc-primary')) {
                        td.removeAttribute('data-tc-primary');
                    }

                    if (label.toLowerCase() === 'status') {
                        if (td.dataset.tcStatus !== '1') td.dataset.tcStatus = '1';
                    } else if (td.hasAttribute('data-tc-status')) {
                        td.removeAttribute('data-tc-status');
                    }
                } else {
                    if (td.hasAttribute('data-tc-label')) td.removeAttribute('data-tc-label');
                    if (td.hasAttribute('data-tc-primary')) td.removeAttribute('data-tc-primary');
                }
            });

            if (hasSelection) {
                if (row.dataset.tcHasSelect !== '1') row.dataset.tcHasSelect = '1';
            } else if (row.hasAttribute('data-tc-has-select')) {
                row.removeAttribute('data-tc-has-select');
            }
        });

        if (table.dataset.tcLabeled !== '1') {
            table.dataset.tcLabeled = '1';
        }
    }

    function labelCustomTable(table) {
        if (!table || table.classList.contains('fi-ta-table')) return;
        if (table.classList.contains('tc-no-card-table')) return;
        if (table.closest('.tc-imp-desktop-only, .tc-desktop-only, .tc-no-card-table')) return;

        const headerRow = table.querySelector('thead tr');
        if (!headerRow) return;

        const headers = Array.from(headerRow.children).map((th) => extractHeaderText(th));
        if (headers.length < 2) return;

        const rows = table.querySelectorAll('tbody tr');
        rows.forEach((row) => {
            const cells = Array.from(row.children);
            if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                if (cells[0].dataset.tcEmpty !== '1') cells[0].dataset.tcEmpty = '1';
                return;
            }

            cells.forEach((td, idx) => {
                if (td.hasAttribute('colspan')) return;
                const label = headers[idx] || '';
                if (label !== '' && td.dataset.tcLabel !== label) {
                    td.dataset.tcLabel = label;
                }
            });
        });

        if (!table.classList.contains('tc-auto-card')) {
            table.classList.add('tc-auto-card');
        }
        const scrollWrap = table.closest('.overflow-x-auto');
        if (scrollWrap && !scrollWrap.classList.contains('tc-auto-card-wrap')) {
            scrollWrap.classList.add('tc-auto-card-wrap');
        }
    }

    function scanAllTables() {
        document.querySelectorAll('.fi-ta-table').forEach(labelFilamentTable);
        document.querySelectorAll('.fi-page table').forEach(labelCustomTable);
    }

    function scheduleScan() {
        if (pendingTimer) clearTimeout(pendingTimer);
        pendingTimer = setTimeout(scanAllTables, 60);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scanAllTables);
    } else {
        scanAllTables();
    }

    document.addEventListener('livewire:navigated', scheduleScan);
    document.addEventListener('livewire:init', () => {
        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('morphed', scheduleScan);
        }
    });

    const observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            if (m.type === 'childList' && m.addedNodes.length > 0) {
                scheduleScan();
                break;
            }
        }
    });

    function startObserver() {
        const root = document.querySelector('.fi-main') || document.body;
        if (root) {
            observer.observe(root, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startObserver);
    } else {
        startObserver();
    }
})();
