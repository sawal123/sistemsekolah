{{--
    Modal konfirmasi global.
    Menimpa perilaku wire:confirm bawaan Livewire (window.confirm) sehingga semua
    konfirmasi di aplikasi memakai dialog ini. Pemakaian tetap:
        <button wire:click="hapus(1)" wire:confirm="Hapus data ini?">Hapus</button>
    Bisa juga dipanggil manual dari JavaScript:
        window.cmdcConfirm({ title: 'Konfirmasi', message: '...', danger: true })
            .then(ok => {});
--}}

@once
    <style>
        .cmdc-confirm-layer[x-cloak] {
            display: none !important;
        }

        .cmdc-confirm-layer {
            position: fixed;
            inset: 0;
            z-index: 4000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
        }

        .cmdc-confirm-card {
            width: 100%;
            max-width: 24rem;
            padding: 1.5rem;
            border-radius: 18px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #0f172a;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
        }

        html.dark .cmdc-confirm-card {
            background: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }

        .cmdc-confirm-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            margin: 0 auto 0.75rem;
            border-radius: 9999px;
            background: rgba(99, 102, 241, 0.12);
            color: #6366f1;
        }

        .cmdc-confirm-icon--danger {
            background: rgba(244, 63, 94, 0.12);
            color: #f43f5e;
        }

        .cmdc-confirm-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            text-align: center;
        }

        .cmdc-confirm-message {
            margin: 0.5rem 0 0;
            font-size: 0.875rem;
            line-height: 1.6;
            text-align: center;
            color: #475569;
            white-space: pre-line;
        }

        html.dark .cmdc-confirm-message {
            color: rgba(255, 255, 255, 0.65);
        }

        .cmdc-confirm-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }

        .cmdc-confirm-btn {
            flex: 1;
            min-height: 2.75rem;
            padding: 0 1rem;
            border-radius: 12px;
            border: 1px solid transparent;
            font-size: 0.875rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }

        .cmdc-confirm-btn:focus-visible {
            outline: 2px solid #6366f1;
            outline-offset: 2px;
        }

        .cmdc-confirm-btn--cancel {
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #475569;
        }

        .cmdc-confirm-btn--cancel:hover {
            background: #e2e8f0;
        }

        html.dark .cmdc-confirm-btn--cancel {
            background: rgba(255, 255, 255, 0.06);
            border-color: #334155;
            color: rgba(255, 255, 255, 0.75);
        }

        html.dark .cmdc-confirm-btn--cancel:hover {
            background: rgba(255, 255, 255, 0.12);
        }

        .cmdc-confirm-btn--primary {
            background: linear-gradient(to right, #6366f1, #8b5cf6);
            color: #ffffff;
        }

        .cmdc-confirm-btn--primary:hover {
            opacity: 0.9;
        }

        .cmdc-confirm-btn--danger {
            background: linear-gradient(to right, #ef4444, #f43f5e);
            color: #ffffff;
        }

        .cmdc-confirm-btn--danger:hover {
            opacity: 0.9;
        }
    </style>

    <script>
        window.cmdcConfirmDialog = () => ({
            open: false,
            title: 'Konfirmasi',
            message: '',
            confirmText: 'Ya, Lanjutkan',
            cancelText: 'Batalkan',
            danger: false,
            resolver: null,

            handle(event) {
                const detail = event.detail || {};

                this.title = detail.title || 'Konfirmasi';
                this.message = detail.message || '';
                this.danger = !!detail.danger;
                this.confirmText = detail.confirmText || (this.danger ? 'Ya, Hapus' : 'Ya, Lanjutkan');
                this.cancelText = detail.cancelText || 'Batalkan';
                this.resolver = typeof detail.resolve === 'function' ? detail.resolve : null;
                this.open = true;

                this.$nextTick(() => this.$refs.confirmButton && this.$refs.confirmButton.focus());
            },

            settle(result) {
                const resolver = this.resolver;
                this.resolver = null;
                this.open = false;

                if (resolver) {
                    resolver(result);
                }
            },

            confirm() {
                this.settle(true);
            },

            cancel() {
                this.settle(false);
            },
        });

        window.cmdcConfirm = (options = {}) => new Promise((resolve) => {
            // Fallback ke dialog bawaan browser bila komponen ini belum terpasang.
            if (!document.querySelector('.cmdc-confirm-layer')) {
                resolve(window.confirm(options.message || 'Apakah Anda yakin ingin melanjutkan?'));
                return;
            }

            window.dispatchEvent(new CustomEvent('cmdc-confirm', {
                detail: { ...options, resolve },
            }));
        });

        (function registerConfirmOverride() {
            const DANGER_PATTERN = /hapus|delete|batalkan|keluarkan|hapuskan|reset|tolak|kembalikan|nonaktif/i;

            const patch = (el) => {
                if (!el || typeof el.getAttribute !== 'function') {
                    return;
                }

                const attribute = el.getAttribute('wire:confirm');

                if (attribute === null) {
                    return;
                }

                const message = (attribute.replaceAll('\\n', '\n') || '').trim()
                    || 'Apakah Anda yakin ingin melanjutkan?';
                const danger = DANGER_PATTERN.test(message);

                el.__livewire_confirm = (action, instead) => {
                    window.cmdcConfirm({ message, danger }).then((confirmed) => {
                        if (confirmed) {
                            action();
                        } else if (typeof instead === 'function') {
                            instead();
                        }
                    });
                };
            };

            const register = () => {
                if (window.__cmdcConfirmHooked) {
                    return;
                }

                if (!window.Livewire || typeof window.Livewire.hook !== 'function') {
                    return;
                }

                window.__cmdcConfirmHooked = true;

                // Hook ini terdaftar setelah direktif bawaan Livewire, sehingga
                // berjalan paling akhir dan menimpa window.confirm().
                window.Livewire.hook('directive.init', ({ el, directive }) => {
                    if (!directive || directive.value !== 'confirm') {
                        return;
                    }

                    // wire:confirm.prompt butuh input teks; biarkan dialog bawaan.
                    if (directive.modifiers && directive.modifiers.includes('prompt')) {
                        return;
                    }

                    patch(el);
                });
            };

            if (window.Livewire) {
                register();
            } else {
                document.addEventListener('livewire:init', register, { once: true });
            }
        })();
    </script>
@endonce

<div x-data="cmdcConfirmDialog"
    x-on:cmdc-confirm.window="handle($event)"
    x-on:keydown.escape.window="if (open) cancel()"
    x-show="open"
    x-cloak
    x-transition.opacity.duration.150ms
    x-on:click.self="cancel()"
    class="cmdc-confirm-layer"
    role="presentation">
    <div class="cmdc-confirm-card" role="alertdialog" aria-modal="true" aria-labelledby="cmdc-confirm-title"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">

        <div class="cmdc-confirm-icon" :class="danger ? 'cmdc-confirm-icon--danger' : ''">
            <svg x-show="danger" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            <svg x-show="!danger" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>

        <h3 class="cmdc-confirm-title" id="cmdc-confirm-title" x-text="title"></h3>
        <p class="cmdc-confirm-message" x-text="message"></p>

        <div class="cmdc-confirm-actions">
            <button type="button" class="cmdc-confirm-btn cmdc-confirm-btn--cancel" x-on:click="cancel()"
                x-text="cancelText"></button>
            <button type="button" class="cmdc-confirm-btn" x-ref="confirmButton"
                :class="danger ? 'cmdc-confirm-btn--danger' : 'cmdc-confirm-btn--primary'" x-on:click="confirm()"
                x-text="confirmText"></button>
        </div>
    </div>
</div>
