const WorkApp = {
    init() {
        this.bindSidebarToggle();
        this.bindDropdowns();
        this.bindOverlays();
        this.bindConfirmForms();
        this.autoDismissFlashToasts();
    },

    csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    },

    toast(message, type = 'success') {
        const container = document.getElementById('app-toast-container');
        if (!container || !message) {
            return;
        }

        const palette = {
            success: 'border-emerald-200 bg-white text-slate-900',
            error: 'border-red-200 bg-white text-red-700',
            warning: 'border-amber-200 bg-white text-amber-800',
            info: 'border-blue-200 bg-white text-slate-900',
        };

        const dot = {
            success: 'bg-[#16A34A]',
            error: 'bg-[#DC2626]',
            warning: 'bg-[#D97706]',
            info: 'bg-[#2563EB]',
        };

        const el = document.createElement('div');
        el.className = `pointer-events-auto flex items-center gap-2.5 rounded-md border px-3 py-2 text-[13px] shadow-sm transition-opacity duration-200 ${palette[type] || palette.info}`;
        el.setAttribute('role', 'status');

        const indicator = document.createElement('span');
        indicator.className = `h-2 w-2 shrink-0 rounded-full ${dot[type] || dot.info}`;

        const text = document.createElement('span');
        text.className = 'flex-1 leading-snug';
        text.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'ml-1 rounded p-0.5 text-slate-400 hover:text-slate-700';
        closeBtn.setAttribute('aria-label', 'Đóng thông báo');
        closeBtn.textContent = '×';
        closeBtn.addEventListener('click', () => el.remove());

        el.appendChild(indicator);
        el.appendChild(text);
        el.appendChild(closeBtn);
        container.appendChild(el);

        window.setTimeout(() => {
            el.style.opacity = '0';
            window.setTimeout(() => el.remove(), 200);
        }, 4000);
    },

    bindSidebarToggle() {
        const sidebar = document.getElementById('app-desktop-sidebar');
        const toggleBtn = document.getElementById('app-sidebar-toggle');
        if (!sidebar || !toggleBtn) {
            return;
        }

        toggleBtn.addEventListener('click', async () => {
            const collapsed = sidebar.classList.toggle('is-collapsed');
            toggleBtn.setAttribute('aria-expanded', String(!collapsed));
            const endpoint = toggleBtn.dataset.endpoint;
            if (!endpoint) {
                return;
            }

            try {
                await fetch(endpoint, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    body: JSON.stringify({ collapsed }),
                });
            } catch {
                // Giữ trạng thái UI cục bộ nếu mạng tạm gián đoạn
            }
        });
    },

    bindDropdowns() {
        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-dropdown-toggle]');
            if (trigger) {
                const targetId = trigger.getAttribute('data-dropdown-toggle');
                const menu = targetId ? document.getElementById(targetId) : null;
                document.querySelectorAll('[data-dropdown-menu]').forEach((item) => {
                    if (item !== menu) {
                        item.classList.add('hidden');
                    }
                });
                if (menu) {
                    const isHidden = menu.classList.toggle('hidden');
                    trigger.setAttribute('aria-expanded', String(!isHidden));
                }
                return;
            }

            if (!event.target.closest('[data-dropdown-menu]')) {
                document.querySelectorAll('[data-dropdown-menu]').forEach((item) => {
                    item.classList.add('hidden');
                });
            }
        });
    },

    bindOverlays() {
        document.addEventListener('click', (event) => {
            const openTrigger = event.target.closest('[data-open-overlay]');
            if (openTrigger) {
                const id = openTrigger.getAttribute('data-open-overlay');
                if (id) {
                    this.openOverlay(id);
                }
                return;
            }

            const closeTrigger = event.target.closest('[data-close-overlay]');
            if (closeTrigger) {
                const id = closeTrigger.getAttribute('data-close-overlay');
                if (id) {
                    this.closeOverlay(id);
                }
                return;
            }

            const backdrop = event.target.closest('[data-overlay-backdrop]');
            if (backdrop && event.target === backdrop) {
                backdrop.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelectorAll('[data-overlay-backdrop]:not(.hidden)').forEach((el) => {
                    el.classList.add('hidden');
                });
                document.querySelectorAll('[data-dropdown-menu]:not(.hidden)').forEach((el) => {
                    el.classList.add('hidden');
                });
            }
        });
    },

    openOverlay(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('hidden');
        }
    },

    closeOverlay(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('hidden');
        }
    },

    bindConfirmForms() {
        const dialog = document.getElementById('app-confirm-dialog');
        const titleEl = document.getElementById('app-confirm-title');
        const messageEl = document.getElementById('app-confirm-message');
        const acceptBtn = document.getElementById('app-confirm-accept');
        if (!dialog || !acceptBtn) {
            return;
        }

        let pendingForm = null;

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            pendingForm = form;
            if (titleEl) {
                titleEl.textContent = form.dataset.confirmTitle || 'Xác nhận thao tác';
            }
            if (messageEl) {
                messageEl.textContent = form.dataset.confirm || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
            }
            dialog.classList.remove('hidden');
        });

        acceptBtn.addEventListener('click', () => {
            dialog.classList.add('hidden');
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                pendingForm.requestSubmit();
                pendingForm = null;
            }
        });
    },

    autoDismissFlashToasts() {
        const flashEl = document.querySelector('[data-flash-toast]');
        if (flashEl) {
            const message = flashEl.getAttribute('data-flash-toast');
            const type = flashEl.getAttribute('data-flash-type') || 'success';
            if (message) {
                this.toast(message, type);
            }
        }
    },
};

window.WorkApp = WorkApp;
document.addEventListener('DOMContentLoaded', () => WorkApp.init());
