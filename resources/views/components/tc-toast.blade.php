@php
    $tcToasts = [];
    if (session('status')) {
        $tcToasts[] = ['type' => 'success', 'message' => (string) session('status')];
    }
    if (session('error')) {
        $tcToasts[] = ['type' => 'error', 'message' => (string) session('error')];
    }
    if ($errors->any()) {
        $tcToasts[] = ['type' => 'error', 'message' => (string) $errors->first()];
    }
@endphp

@if (! empty($tcToasts))
    <style>
        .tc-toast-stack {
            position: fixed;
            top: 18px;
            right: 18px;
            z-index: 9999;
            display: grid;
            gap: 10px;
            width: min(360px, calc(100vw - 28px));
            pointer-events: none;
        }
        .tc-toast {
            pointer-events: auto;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 13px;
            border-radius: 10px;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.16), 0 2px 6px rgba(15, 23, 42, 0.06);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 13px;
            line-height: 1.45;
            transform: translateY(-8px);
            opacity: 0;
            transition: transform 0.2s ease, opacity 0.2s ease;
        }
        .tc-toast.is-show {
            transform: translateY(0);
            opacity: 1;
        }
        .tc-toast.is-hide {
            transform: translateY(-8px);
            opacity: 0;
        }
        .tc-toast-icon {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .tc-toast-success .tc-toast-icon {
            background: #dcfce7;
            color: #166534;
        }
        .tc-toast-error .tc-toast-icon {
            background: #fee2e2;
            color: #991b1b;
        }
        .tc-toast-body {
            flex: 1 1 0%;
            min-width: 0;
            overflow-wrap: break-word;
            word-break: normal;
        }
        .tc-toast-title {
            font-weight: 700;
            font-size: 13px;
            margin-bottom: 1px;
        }
        .tc-toast-msg {
            color: #475569;
            font-size: 12.5px;
        }
        button.tc-toast-close {
            width: 24px !important;
            height: 24px !important;
            min-width: 24px !important;
            max-width: 24px !important;
            flex: 0 0 24px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            background: transparent !important;
            border: none !important;
            border-radius: 6px !important;
            box-shadow: none !important;
            color: #94a3b8 !important;
            font-size: 16px !important;
            line-height: 1 !important;
            padding: 0 !important;
            margin: -2px -2px 0 0 !important;
            cursor: pointer !important;
            transform: none !important;
            filter: none !important;
        }
        button.tc-toast-close:hover {
            color: #0f172a !important;
            background: #f1f5f9 !important;
        }
        @media (prefers-color-scheme: dark) {
            .tc-toast {
                background: #181d26;
                color: #f1f5f9;
                border-color: #2c3340;
                box-shadow: 0 14px 32px -8px rgba(0, 0, 0, 0.55);
            }
            .tc-toast-success .tc-toast-icon {
                background: rgba(22, 163, 74, 0.2);
                color: #86efac;
            }
            .tc-toast-error .tc-toast-icon {
                background: rgba(220, 38, 38, 0.2);
                color: #fca5a5;
            }
            .tc-toast-msg {
                color: #94a3b8;
            }
            button.tc-toast-close:hover {
                color: #f8fafc !important;
                background: rgba(255, 255, 255, 0.08) !important;
            }
        }
        @media (max-width: 520px) {
            .tc-toast-stack {
                top: 12px;
                right: 12px;
                left: 12px;
                width: auto;
            }
        }
    </style>

    <div class="tc-toast-stack" aria-live="polite" aria-atomic="true">
        @foreach ($tcToasts as $toast)
            <div class="tc-toast tc-toast-{{ $toast['type'] }}" role="status">
                <span class="tc-toast-icon" aria-hidden="true">{{ $toast['type'] === 'success' ? '✓' : '!' }}</span>
                <div class="tc-toast-body">
                    <div class="tc-toast-title">{{ $toast['type'] === 'success' ? 'Berhasil' : 'Perhatian' }}</div>
                    <div class="tc-toast-msg">{{ $toast['message'] }}</div>
                </div>
                <button type="button" class="tc-toast-close" aria-label="Tutup">&times;</button>
            </div>
        @endforeach
    </div>

    <script>
        (function () {
            document.querySelectorAll('.tc-toast').forEach(function (el) {
                let timer = null;
                const dismiss = function () {
                    el.classList.remove('is-show');
                    el.classList.add('is-hide');
                    setTimeout(function () { el.remove(); }, 220);
                };
                const startTimer = function () {
                    clearTimeout(timer);
                    timer = setTimeout(dismiss, 4500);
                };
                requestAnimationFrame(function () { el.classList.add('is-show'); });
                startTimer();
                el.addEventListener('mouseenter', function () { clearTimeout(timer); });
                el.addEventListener('mouseleave', startTimer);
                const btn = el.querySelector('.tc-toast-close');
                if (btn) btn.addEventListener('click', dismiss);
            });
        })();
    </script>
@endif
