/* ==========================================================================
   TantriCell Clipboard Fallback (HTTP .test / non-secure context safe)
   Makes Filament copyable() buttons work on http://tantricell.test by falling
   back to execCommand('copy') when navigator.clipboard.writeText is blocked.
   On HTTPS production, native navigator.clipboard runs first unchanged.
   ========================================================================== */
(function () {
    'use strict';

    function legacyCopy(text) {
        return new Promise(function (resolve, reject) {
            try {
                const ta = document.createElement('textarea');
                ta.value = String(text ?? '');
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.top = '-9999px';
                ta.style.left = '-9999px';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                ta.setSelectionRange(0, ta.value.length);
                const ok = document.execCommand('copy');
                document.body.removeChild(ta);
                if (ok) {
                    resolve();
                } else {
                    reject(new Error('execCommand copy failed'));
                }
            } catch (err) {
                reject(err);
            }
        });
    }

    const nativeWrite = window.navigator.clipboard && typeof window.navigator.clipboard.writeText === 'function'
        ? window.navigator.clipboard.writeText.bind(window.navigator.clipboard)
        : null;

    function safeWriteText(text) {
        if (nativeWrite && window.isSecureContext) {
            return nativeWrite(text).catch(function () {
                return legacyCopy(text);
            });
        }
        return legacyCopy(text);
    }

    try {
        if (window.navigator.clipboard) {
            window.navigator.clipboard.writeText = safeWriteText;
        } else {
            Object.defineProperty(window.navigator, 'clipboard', {
                configurable: true,
                value: { writeText: safeWriteText },
            });
        }
    } catch (e) {
        // Fallback: if browser locks navigator.clipboard.writeText, intercept Filament copy clicks directly
        document.addEventListener('click', function (ev) {
            const target = ev.target && ev.target.closest ? ev.target.closest('.fi-copyable, [x-on\\:click*="clipboard"]') : null;
            if (!target) return;
            const text = (target.dataset.copyValue || target.innerText || '').trim();
            if (text && !window.isSecureContext) {
                legacyCopy(text).catch(function () {});
            }
        }, true);
    }
})();
