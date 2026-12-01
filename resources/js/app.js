const WorkApp = {
    currentTask: null,
    hideCompletedChecklists: false,

    init() {
        this.bindSidebarToggle();
        this.bindDropdowns();
        this.bindOverlays();
        this.bindConfirmForms();
        this.bindTaskRowInteractions();
        this.bindBulkActions();
        this.bindKanbanInteractions();
        this.bindDrawerInteractions();
        this.bindCommandPalette();
        this.bindLiveTimers();
        this.bindCalendarInteractions();
        this.bindPwaLifecycle();
        this.autoDismissFlashToasts();
    },

    csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    },

    async apiFetch(url, options = {}) {
        const headers = {
            Accept: 'application/json',
            'X-CSRF-TOKEN': this.csrfToken(),
            ...(options.headers || {}),
        };

        if (options.body && !(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(url, { ...options, headers });
        let data = {};
        try {
            data = await response.json();
        } catch {
            data = {};
        }

        return { ok: response.ok, status: response.status, data };
    },

    toast(message, type = 'success', undoCallback = null) {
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

        el.appendChild(indicator);
        el.appendChild(text);

        if (typeof undoCallback === 'function') {
            const undoBtn = document.createElement('button');
            undoBtn.type = 'button';
            undoBtn.className = 'rounded px-1.5 py-0.5 text-[12px] font-semibold text-[#2563EB] hover:bg-blue-50 cursor-pointer';
            undoBtn.textContent = 'Hoàn tác';
            undoBtn.addEventListener('click', () => {
                undoCallback();
                el.remove();
            });
            el.appendChild(undoBtn);
        }

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'ml-1 rounded p-0.5 text-slate-400 hover:text-slate-700 cursor-pointer';
        closeBtn.setAttribute('aria-label', 'Đóng thông báo');
        closeBtn.textContent = '×';
        closeBtn.addEventListener('click', () => el.remove());

        el.appendChild(closeBtn);
        container.appendChild(el);

        window.setTimeout(() => {
            el.style.opacity = '0';
            window.setTimeout(() => el.remove(), 200);
        }, 5000);
    },

    showConfirm(title, message) {
        return new Promise((resolve) => {
            const dialog = document.getElementById('app-confirm-dialog');
            const titleEl = document.getElementById('app-confirm-title');
            const messageEl = document.getElementById('app-confirm-message');
            const acceptBtn = document.getElementById('app-confirm-accept');
            if (!dialog || !acceptBtn) {
                resolve(false);
                return;
            }

            if (titleEl) {
                titleEl.textContent = title;
            }
            if (messageEl) {
                messageEl.textContent = message;
            }
            dialog.classList.remove('hidden');

            const cleanup = () => {
                acceptBtn.removeEventListener('click', onAccept);
                dialog.removeEventListener('click', onCancel);
            };

            const onAccept = () => {
                cleanup();
                dialog.classList.add('hidden');
                resolve(true);
            };

            const onCancel = (e) => {
                if (e.target.closest('[data-close-overlay="app-confirm-dialog"]') || e.target === dialog) {
                    cleanup();
                    dialog.classList.add('hidden');
                    resolve(false);
                }
            };

            acceptBtn.addEventListener('click', onAccept);
            dialog.addEventListener('click', onCancel);
        });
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
                await this.apiFetch(endpoint, {
                    method: 'PATCH',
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
        document.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            const ok = await this.showConfirm(
                form.dataset.confirmTitle || 'Xác nhận thao tác',
                form.dataset.confirm || 'Bạn có chắc chắn muốn thực hiện thao tác này?'
            );
            if (ok) {
                form.dataset.confirmed = 'true';
                form.requestSubmit();
            }
        });
    },

    applyRowCompletedState(taskId, isCompleted) {
        const row = document.querySelector(`[data-task-row="${taskId}"]`);
        if (!row) {
            return;
        }
        const btn = row.querySelector(`[data-task-toggle="${taskId}"]`);
        const title = row.querySelector('[data-task-title]');
        if (btn) {
            btn.dataset.completed = isCompleted ? '1' : '0';
            btn.className = `flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition-colors cursor-pointer ${
                isCompleted
                    ? 'border-[#16A34A] bg-[#16A34A] text-white'
                    : 'border-[#CBD5E1] bg-white text-transparent hover:border-[#2563EB]'
            }`;
        }
        if (title) {
            title.classList.toggle('line-through', isCompleted);
            title.classList.toggle('text-[#64748B]', isCompleted);
            title.classList.toggle('text-[#0F172A]', !isCompleted);
        }
    },

    async toggleTaskComplete(taskId, currentlyCompleted, confirmChildren = false) {
        const nextCompleted = !currentlyCompleted;
        this.applyRowCompletedState(taskId, nextCompleted);

        const endpoint = nextCompleted
            ? `/tasks/${taskId}/complete`
            : `/tasks/${taskId}/reopen`;

        try {
            const res = await this.apiFetch(endpoint, {
                method: 'POST',
                body: JSON.stringify({ confirm_incomplete_children: confirmChildren }),
            });

            if (res.status === 409 && res.data.requires_confirmation) {
                this.applyRowCompletedState(taskId, currentlyCompleted);
                const confirmed = await this.showConfirm(
                    'Còn mục chưa hoàn thành',
                    res.data.message || 'Công việc này vẫn còn mục con chưa xong. Bạn vẫn muốn hoàn thành?'
                );
                if (confirmed) {
                    return this.toggleTaskComplete(taskId, currentlyCompleted, true);
                }
                return false;
            }

            if (!res.ok) {
                this.applyRowCompletedState(taskId, currentlyCompleted);
                this.toast(res.data.message || 'Không thể cập nhật trạng thái công việc.', 'error');
                return false;
            }

            if (nextCompleted) {
                this.toast('Đã hoàn thành công việc.', 'success', () => {
                    this.toggleTaskComplete(taskId, true);
                });
            } else {
                this.toast('Đã mở lại công việc.', 'info');
            }

            if (this.currentTask && this.currentTask.id === Number(taskId) && res.data.task) {
                this.renderDrawerTask(res.data.task);
            }

            return true;
        } catch {
            this.applyRowCompletedState(taskId, currentlyCompleted);
            this.toast('Mất kết nối mạng, đã khôi phục trạng thái.', 'error');
            return false;
        }
    },

    bindTaskRowInteractions() {
        document.addEventListener('click', (event) => {
            const toggleBtn = event.target.closest('[data-task-toggle]');
            if (toggleBtn) {
                const taskId = toggleBtn.getAttribute('data-task-toggle');
                const isCompleted = toggleBtn.dataset.completed === '1';
                this.toggleTaskComplete(taskId, isCompleted);
                return;
            }

            const openTrigger = event.target.closest('[data-open-task]');
            if (openTrigger) {
                const taskId = openTrigger.getAttribute('data-open-task');
                if (taskId) {
                    this.openTaskDrawer(taskId);
                }
            }
        });

        // Kéo thả sắp xếp thứ tự trong List View
        let draggedRow = null;
        document.addEventListener('dragstart', (event) => {
            const row = event.target.closest('[data-task-row]');
            if (row) {
                draggedRow = row;
                row.classList.add('opacity-50');
            }
        });

        document.addEventListener('dragend', (event) => {
            const row = event.target.closest('[data-task-row]');
            if (row) {
                row.classList.remove('opacity-50');
                draggedRow = null;
            }
        });

        document.addEventListener('dragover', (event) => {
            const targetRow = event.target.closest('[data-task-row]');
            if (draggedRow && targetRow && draggedRow !== targetRow && draggedRow.parentElement === targetRow.parentElement) {
                event.preventDefault();
                const rect = targetRow.getBoundingClientRect();
                const after = event.clientY > rect.top + rect.height / 2;
                targetRow.parentElement.insertBefore(draggedRow, after ? targetRow.nextSibling : targetRow);
            }
        });

        document.addEventListener('drop', async (event) => {
            const targetRow = event.target.closest('[data-task-row]');
            if (draggedRow && targetRow && draggedRow.parentElement === targetRow.parentElement) {
                const list = draggedRow.parentElement;
                const taskIds = Array.from(list.querySelectorAll('[data-task-row]')).map((el) => Number(el.dataset.taskRow));
                await this.apiFetch('/tasks/reorder', {
                    method: 'PATCH',
                    body: JSON.stringify({ task_ids: taskIds }),
                });
            }
        });
    },

    bindBulkActions() {
        const bar = document.getElementById('bulk-actions-bar');
        const hiddenIds = document.getElementById('bulk-hidden-ids');
        const countEl = document.getElementById('bulk-selected-count');
        const actionSelect = document.getElementById('bulk-action-select');
        const dateInput = document.getElementById('bulk-scheduled-date');
        const prioritySelect = document.getElementById('bulk-priority');
        const projectSelect = document.getElementById('bulk-project-id');

        if (!bar || !hiddenIds || !countEl) {
            return;
        }

        const refreshBar = () => {
            const checked = Array.from(document.querySelectorAll('[data-bulk-checkbox]:checked'));
            countEl.textContent = String(checked.length);
            hiddenIds.innerHTML = '';
            checked.forEach((cb) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'task_ids[]';
                input.value = cb.value;
                hiddenIds.appendChild(input);
            });
            bar.classList.toggle('hidden', checked.length === 0);
            bar.classList.toggle('flex', checked.length > 0);
        };

        document.addEventListener('change', (event) => {
            if (event.target.matches('[data-bulk-checkbox]')) {
                refreshBar();
            }
        });

        if (actionSelect) {
            actionSelect.addEventListener('change', () => {
                const val = actionSelect.value;
                dateInput?.classList.toggle('hidden', val !== 'move_date');
                prioritySelect?.classList.toggle('hidden', val !== 'set_priority');
                projectSelect?.classList.toggle('hidden', val !== 'move_project');
            });
        }
    },

    bindKanbanInteractions() {
        document.addEventListener('change', async (event) => {
            const select = event.target.closest('[data-kanban-status-select]');
            if (!select) {
                return;
            }
            const taskId = select.getAttribute('data-kanban-status-select');
            const newStatus = select.value;
            const res = await this.apiFetch(`/tasks/${taskId}`, {
                method: 'PUT',
                body: JSON.stringify({ status: newStatus }),
            });
            if (res.ok) {
                window.location.reload();
            } else {
                this.toast(res.data.message || 'Không thể chuyển trạng thái.', 'error');
            }
        });

        let draggedCard = null;
        document.addEventListener('dragstart', (event) => {
            const card = event.target.closest('[data-kanban-card]');
            if (card) {
                draggedCard = card;
            }
        });

        document.addEventListener('dragover', (event) => {
            if (draggedCard && event.target.closest('[data-kanban-column]')) {
                event.preventDefault();
            }
        });

        document.addEventListener('drop', async (event) => {
            const column = event.target.closest('[data-kanban-column]');
            if (draggedCard && column) {
                event.preventDefault();
                const taskId = draggedCard.getAttribute('data-kanban-card');
                const newStatus = column.getAttribute('data-kanban-column');
                const res = await this.apiFetch(`/tasks/${taskId}`, {
                    method: 'PUT',
                    body: JSON.stringify({ status: newStatus }),
                });
                draggedCard = null;
                if (res.ok) {
                    window.location.reload();
                } else {
                    this.toast(res.data.message || 'Không thể cập nhật trạng thái.', 'error');
                }
            }
        });
    },

    async openTaskDrawer(taskId) {
        const drawer = document.getElementById('app-task-drawer');
        const loading = document.getElementById('drawer-loading');
        const content = document.getElementById('drawer-content');
        if (!drawer || !loading || !content) {
            return;
        }

        drawer.classList.remove('hidden');
        loading.classList.remove('hidden');
        content.classList.add('hidden');

        try {
            const res = await this.apiFetch(`/tasks/${taskId}`);
            if (!res.ok || !res.data.task) {
                this.toast('Không thể tải chi tiết công việc.', 'error');
                drawer.classList.add('hidden');
                return;
            }
            this.renderDrawerTask(res.data.task);
            loading.classList.add('hidden');
            content.classList.remove('hidden');
        } catch {
            this.toast('Lỗi kết nối khi tải chi tiết công việc.', 'error');
            drawer.classList.add('hidden');
        }
    },

    renderDrawerTask(task) {
        this.currentTask = task;

        document.getElementById('drawer-task-id').value = task.id;
        document.getElementById('drawer-expected-updated-at').value = task.updated_at || '';
        document.getElementById('drawer-title').value = task.title || '';
        document.getElementById('drawer-status').value = task.status || 'pending';
        document.getElementById('drawer-priority').value = task.priority || 'P3';
        document.getElementById('drawer-scheduled-date').value = task.scheduled_date || '';
        document.getElementById('drawer-deadline').value = task.deadline_input || '';
        document.getElementById('drawer-project-id').value = task.project_id ? String(task.project_id) : '';
        document.getElementById('drawer-estimated-minutes').value = task.estimated_minutes ? String(task.estimated_minutes) : '';
        document.getElementById('drawer-description').value = task.description || '';
        document.getElementById('drawer-note').value = task.note || '';
        document.getElementById('drawer-auto-rollover').checked = Boolean(task.auto_rollover);

        const overdueBadge = document.getElementById('drawer-overdue-badge');
        if (overdueBadge) {
            overdueBadge.classList.toggle('hidden', !task.is_overdue);
        }

        const completeLabel = document.getElementById('drawer-complete-label');
        if (completeLabel) {
            completeLabel.textContent = task.status === 'completed' ? 'Mở lại' : 'Hoàn thành';
        }

        const pinBtn = document.getElementById('drawer-pin-btn');
        if (pinBtn) {
            pinBtn.classList.toggle('text-[#D97706]', Boolean(task.is_pinned));
        }

        const meta = document.getElementById('drawer-rollover-meta');
        if (meta) {
            meta.textContent = task.rollover_count > 0 ? `Đã chuyển ${task.rollover_count} lần` : '';
        }

        const selectedTagIds = new Set((task.tags || []).map((t) => Number(t.id)));
        document.querySelectorAll('.drawer-tag-checkbox').forEach((cb) => {
            cb.checked = selectedTagIds.has(Number(cb.value));
        });

        this.renderDrawerChecklists(task.checklists || []);
        this.renderDrawerSubtasks(task.subtasks || []);
        this.renderDrawerAttachments(task.attachments || []);
        this.renderDrawerReminders(task.reminders || []);
        this.renderDrawerRollovers(task.rollovers || []);
        this.renderDrawerActivities(task.activities || []);
    },

    renderDrawerChecklists(items) {
        const listEl = document.getElementById('drawer-checklist-items');
        const progressEl = document.getElementById('drawer-checklist-progress');
        if (!listEl) {
            return;
        }

        const doneCount = items.filter((i) => i.is_completed).length;
        if (progressEl) {
            progressEl.textContent = items.length > 0 ? `(${doneCount}/${items.length})` : '';
        }

        listEl.innerHTML = '';
        items.forEach((item) => {
            if (this.hideCompletedChecklists && item.is_completed) {
                return;
            }

            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1.5 text-[13px]';

            const left = document.createElement('label');
            left.className = 'flex min-w-0 flex-1 cursor-pointer items-center gap-2';

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.checked = Boolean(item.is_completed);
            cb.className = 'h-4 w-4 shrink-0 rounded border-[#CBD5E1] text-[#2563EB]';
            cb.addEventListener('change', async () => {
                const res = await this.apiFetch(`/checklists/${item.id}/toggle`, { method: 'POST' });
                if (res.ok && res.data.item) {
                    item.is_completed = res.data.item.is_completed;
                    this.renderDrawerChecklists(this.currentTask.checklists);
                    if (res.data.suggest_complete_parent) {
                        const finishParent = await this.showConfirm(
                            'Hoàn thành công việc cha?',
                            'Tất cả các mục checklist đã xong. Bạn có muốn đánh dấu hoàn thành công việc cha không?'
                        );
                        if (finishParent) {
                            await this.toggleTaskComplete(this.currentTask.id, false, true);
                        }
                    } else if (res.data.auto_completed_parent) {
                        this.applyRowCompletedState(this.currentTask.id, true);
                        this.openTaskDrawer(this.currentTask.id);
                    }
                }
            });

            const span = document.createElement('span');
            span.className = `truncate ${item.is_completed ? 'line-through text-[#64748B]' : 'text-[#0F172A]'}`;
            span.textContent = item.content;

            left.appendChild(cb);
            left.appendChild(span);

            const actions = document.createElement('div');
            actions.className = 'flex shrink-0 items-center gap-1';

            const convertBtn = document.createElement('button');
            convertBtn.type = 'button';
            convertBtn.className = 'rounded px-1.5 py-0.5 text-[11px] text-[#64748B] hover:bg-white hover:text-[#2563EB] cursor-pointer';
            convertBtn.textContent = 'Thành con';
            convertBtn.addEventListener('click', async () => {
                const res = await this.apiFetch(`/checklists/${item.id}/convert-subtask`, { method: 'POST' });
                if (res.ok) {
                    this.toast('Đã chuyển thành công việc con.');
                    this.openTaskDrawer(this.currentTask.id);
                }
            });

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'rounded px-1.5 py-0.5 text-[12px] text-[#94A3B8] hover:text-[#DC2626] cursor-pointer';
            delBtn.textContent = '×';
            delBtn.setAttribute('aria-label', 'Xóa mục');
            delBtn.addEventListener('click', async () => {
                const res = await this.apiFetch(`/checklists/${item.id}`, { method: 'DELETE' });
                if (res.ok) {
                    this.currentTask.checklists = this.currentTask.checklists.filter((c) => c.id !== item.id);
                    this.renderDrawerChecklists(this.currentTask.checklists);
                }
            });

            actions.appendChild(convertBtn);
            actions.appendChild(delBtn);

            row.appendChild(left);
            row.appendChild(actions);
            listEl.appendChild(row);
        });
    },

    renderDrawerSubtasks(subtasks) {
        const listEl = document.getElementById('drawer-subtasks-list');
        if (!listEl) {
            return;
        }

        listEl.innerHTML = '';
        if (subtasks.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-[12.5px] text-[#64748B]';
            empty.textContent = 'Chưa có công việc con.';
            listEl.appendChild(empty);
            return;
        }

        subtasks.forEach((sub) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'flex w-full items-center justify-between rounded-[5px] border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-left text-[13px] hover:bg-[#F8FAFC] cursor-pointer';
            btn.addEventListener('click', () => this.openTaskDrawer(sub.id));

            const title = document.createElement('span');
            title.className = `truncate ${sub.status === 'completed' ? 'line-through text-[#64748B]' : 'text-[#0F172A]'}`;
            title.textContent = sub.title;

            const badge = document.createElement('span');
            badge.className = 'ml-2 shrink-0 text-[11px] text-[#64748B]';
            badge.textContent = sub.status_label;

            btn.appendChild(title);
            btn.appendChild(badge);
            listEl.appendChild(btn);
        });
    },

    renderDrawerRollovers(rollovers) {
        const section = document.getElementById('drawer-rollovers-section');
        const listEl = document.getElementById('drawer-rollovers-list');
        if (!section || !listEl) {
            return;
        }
        listEl.innerHTML = '';
        section.classList.toggle('hidden', rollovers.length === 0);

        rollovers.forEach((r, idx) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1.5';

            const info = document.createElement('span');
            info.textContent = `${r.from_date_formatted} → ${r.to_date_formatted} (${r.trigger_type})`;
            row.appendChild(info);

            if (idx === 0) {
                const undoForm = document.createElement('form');
                undoForm.method = 'POST';
                undoForm.action = `/rollover/${r.id}/undo`;
                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = this.csrfToken();
                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'DELETE';
                const btn = document.createElement('button');
                btn.type = 'submit';
                btn.className = 'font-medium text-[#2563EB] hover:underline cursor-pointer';
                btn.textContent = 'Hoàn tác';
                undoForm.appendChild(csrf);
                undoForm.appendChild(method);
                undoForm.appendChild(btn);
                row.appendChild(undoForm);
            }

            listEl.appendChild(row);
        });
    },

    renderDrawerActivities(activities) {
        const listEl = document.getElementById('drawer-activities-list');
        if (!listEl) {
            return;
        }
        listEl.innerHTML = '';

        const labels = {
            'task.created': 'Tạo công việc',
            'task.updated': 'Cập nhật thông tin',
            'task.completed': 'Đánh dấu hoàn thành',
            'task.reopened': 'Mở lại công việc',
            'task.duplicated': 'Nhân bản công việc',
            'task.deleted': 'Chuyển vào thùng rác',
            'task.restored': 'Khôi phục từ thùng rác',
        };

        if (activities.length === 0) {
            listEl.textContent = 'Chưa có lịch sử ghi nhận.';
            return;
        }

        activities.forEach((act) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2';
            const left = document.createElement('span');
            left.textContent = labels[act.action] || act.action;
            const right = document.createElement('span');
            right.textContent = act.created_at_formatted || '';
            row.appendChild(left);
            row.appendChild(right);
            listEl.appendChild(row);
        });
    },

    renderDrawerAttachments(attachments) {
        const listEl = document.getElementById('drawer-attachments-list');
        if (!listEl) {
            return;
        }
        listEl.innerHTML = '';

        if (attachments.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-[12.5px] text-[#64748B]';
            empty.textContent = 'Chưa có tệp đính kèm.';
            listEl.appendChild(empty);
            return;
        }

        attachments.forEach((att) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1.5 text-[12.5px]';

            const left = document.createElement('div');
            left.className = 'flex min-w-0 flex-1 items-center gap-2';

            if (att.is_image && att.preview_url) {
                const img = document.createElement('img');
                img.src = att.preview_url;
                img.alt = att.original_name;
                img.className = 'h-7 w-7 shrink-0 rounded object-cover border border-[#E2E8F0]';
                left.appendChild(img);
            }

            const link = document.createElement('a');
            link.href = att.download_url;
            link.className = 'truncate font-medium text-[#0F172A] hover:text-[#2563EB] hover:underline';
            link.textContent = att.original_name;
            left.appendChild(link);

            const size = document.createElement('span');
            size.className = 'shrink-0 text-[11px] text-[#64748B]';
            size.textContent = att.size || '';
            left.appendChild(size);

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'shrink-0 rounded px-1.5 py-0.5 text-[12px] text-[#94A3B8] hover:text-[#DC2626] cursor-pointer';
            delBtn.textContent = '×';
            delBtn.setAttribute('aria-label', 'Xóa tệp đính kèm');
            delBtn.addEventListener('click', async () => {
                const res = await this.apiFetch(`/attachments/${att.id}`, { method: 'DELETE' });
                if (res.ok) {
                    this.currentTask.attachments = this.currentTask.attachments.filter((a) => a.id !== att.id);
                    this.renderDrawerAttachments(this.currentTask.attachments);
                    this.toast('Đã xóa tệp đính kèm.', 'info');
                }
            });

            row.appendChild(left);
            row.appendChild(delBtn);
            listEl.appendChild(row);
        });
    },

    renderDrawerReminders(reminders) {
        const listEl = document.getElementById('drawer-reminders-list');
        if (!listEl) {
            return;
        }
        listEl.innerHTML = '';

        if (reminders.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-[12.5px] text-[#64748B]';
            empty.textContent = 'Chưa đặt lịch nhắc nhở.';
            listEl.appendChild(empty);
            return;
        }

        const channelLabels = { both: 'App + Email', app: 'Trong app', email: 'Email' };

        reminders.forEach((rem) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1.5 text-[12.5px]';

            const left = document.createElement('span');
            left.className = 'text-[#0F172A]';
            left.textContent = `${rem.remind_at_formatted} (${channelLabels[rem.channel] || rem.channel})`;

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'rounded px-1.5 py-0.5 text-[12px] text-[#94A3B8] hover:text-[#DC2626] cursor-pointer';
            delBtn.textContent = '×';
            delBtn.setAttribute('aria-label', 'Xóa nhắc nhở');
            delBtn.addEventListener('click', async () => {
                const res = await this.apiFetch(`/reminders/${rem.id}`, { method: 'DELETE' });
                if (res.ok) {
                    this.currentTask.reminders = this.currentTask.reminders.filter((r) => r.id !== rem.id);
                    this.renderDrawerReminders(this.currentTask.reminders);
                }
            });

            row.appendChild(left);
            row.appendChild(delBtn);
            listEl.appendChild(row);
        });
    },

    bindDrawerInteractions() {
        const form = document.getElementById('drawer-task-form');
        if (form) {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!this.currentTask) {
                    return;
                }

                const tagIds = Array.from(document.querySelectorAll('.drawer-tag-checkbox:checked')).map((el) => Number(el.value));
                const payload = {
                    title: document.getElementById('drawer-title').value,
                    status: document.getElementById('drawer-status').value,
                    priority: document.getElementById('drawer-priority').value,
                    scheduled_date: document.getElementById('drawer-scheduled-date').value || null,
                    deadline: document.getElementById('drawer-deadline').value || null,
                    project_id: document.getElementById('drawer-project-id').value || null,
                    estimated_minutes: document.getElementById('drawer-estimated-minutes').value || null,
                    description: document.getElementById('drawer-description').value || null,
                    note: document.getElementById('drawer-note').value || null,
                    auto_rollover: document.getElementById('drawer-auto-rollover').checked,
                    tag_ids: tagIds,
                    expected_updated_at: document.getElementById('drawer-expected-updated-at').value || null,
                };

                const res = await this.apiFetch(`/tasks/${this.currentTask.id}`, {
                    method: 'PUT',
                    body: JSON.stringify(payload),
                });

                if (res.status === 409) {
                    this.toast(res.data.message || 'Dữ liệu đã thay đổi ở phiên khác.', 'warning');
                    this.openTaskDrawer(this.currentTask.id);
                    return;
                }

                if (!res.ok) {
                    this.toast(res.data.message || 'Không thể lưu thay đổi.', 'error');
                    return;
                }

                this.toast('Đã lưu cập nhật công việc.');
                this.renderDrawerTask(res.data.task);
                window.setTimeout(() => window.location.reload(), 400);
            });
        }

        document.getElementById('drawer-complete-btn')?.addEventListener('click', async () => {
            if (!this.currentTask) {
                return;
            }
            const isCompleted = this.currentTask.status === 'completed';
            await this.toggleTaskComplete(this.currentTask.id, isCompleted);
        });

        document.getElementById('drawer-pin-btn')?.addEventListener('click', async () => {
            if (!this.currentTask) {
                return;
            }
            const res = await this.apiFetch(`/tasks/${this.currentTask.id}/pin`, { method: 'POST' });
            if (res.ok) {
                this.currentTask.is_pinned = res.data.is_pinned;
                this.renderDrawerTask(this.currentTask);
                this.toast(res.data.is_pinned ? 'Đã ghim công việc.' : 'Đã bỏ ghim công việc.', 'info');
            }
        });

        document.getElementById('drawer-duplicate-btn')?.addEventListener('click', async () => {
            if (!this.currentTask) {
                return;
            }
            const res = await this.apiFetch(`/tasks/${this.currentTask.id}/duplicate`, { method: 'POST' });
            if (res.ok) {
                this.toast('Đã nhân bản công việc.');
                window.setTimeout(() => window.location.reload(), 400);
            }
        });

        document.getElementById('drawer-archive-btn')?.addEventListener('click', async () => {
            if (!this.currentTask) {
                return;
            }
            const endpoint = this.currentTask.archived_at
                ? `/tasks/${this.currentTask.id}/unarchive`
                : `/tasks/${this.currentTask.id}/archive`;
            const res = await this.apiFetch(endpoint, { method: 'POST' });
            if (res.ok) {
                this.toast(res.data.message || 'Đã cập nhật lưu trữ.');
                window.setTimeout(() => window.location.reload(), 400);
            }
        });

        document.getElementById('drawer-delete-btn')?.addEventListener('click', async () => {
            if (!this.currentTask) {
                return;
            }
            const taskId = this.currentTask.id;
            const res = await this.apiFetch(`/tasks/${taskId}`, { method: 'DELETE' });
            if (res.ok) {
                this.closeOverlay('app-task-drawer');
                document.querySelector(`[data-task-row="${taskId}"]`)?.remove();
                this.toast('Đã chuyển công việc vào thùng rác.', 'info', async () => {
                    await this.apiFetch(`/tasks/${taskId}/restore`, { method: 'POST' });
                    window.location.reload();
                });
            }
        });

        document.getElementById('drawer-hide-completed-checklists')?.addEventListener('change', (e) => {
            this.hideCompletedChecklists = e.target.checked;
            if (this.currentTask) {
                this.renderDrawerChecklists(this.currentTask.checklists || []);
            }
        });

        document.getElementById('drawer-checklist-add-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!this.currentTask) {
                return;
            }
            const input = document.getElementById('drawer-checklist-new-input');
            const content = input.value.trim();
            if (!content) {
                return;
            }

            const res = await this.apiFetch(`/tasks/${this.currentTask.id}/checklists`, {
                method: 'POST',
                body: JSON.stringify({ content }),
            });
            if (res.ok && res.data.item) {
                input.value = '';
                this.currentTask.checklists.push(res.data.item);
                this.renderDrawerChecklists(this.currentTask.checklists);
            }
        });

        document.getElementById('drawer-subtask-add-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!this.currentTask) {
                return;
            }
            const input = document.getElementById('drawer-subtask-new-input');
            const title = input.value.trim();
            if (!title) {
                return;
            }

            const res = await this.apiFetch('/tasks', {
                method: 'POST',
                body: JSON.stringify({
                    title,
                    parent_id: this.currentTask.id,
                    project_id: this.currentTask.project_id,
                }),
            });
            if (res.ok && res.data.task) {
                input.value = '';
                this.currentTask.subtasks.push(res.data.task);
                this.renderDrawerSubtasks(this.currentTask.subtasks);
            }
        });

        document.getElementById('drawer-start-timer-btn')?.addEventListener('click', async () => {
            if (!this.currentTask) {
                return;
            }
            const res = await this.apiFetch('/time-entries/start', {
                method: 'POST',
                body: JSON.stringify({
                    task_id: this.currentTask.id,
                    mode: 'timer',
                }),
            });
            if (res.ok) {
                this.toast('Đã bắt đầu tính giờ cho công việc.');
                window.setTimeout(() => window.location.reload(), 400);
            } else {
                this.toast(res.data.message || 'Không thể bắt đầu tính giờ.', 'error');
            }
        });

        document.getElementById('drawer-attachment-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!this.currentTask) {
                return;
            }
            const fileInput = document.getElementById('drawer-attachment-file');
            if (!fileInput?.files?.length) {
                return;
            }
            const formData = new FormData();
            formData.append('attachable_type', 'task');
            formData.append('attachable_id', String(this.currentTask.id));
            formData.append('file', fileInput.files[0]);

            const res = await this.apiFetch('/attachments', {
                method: 'POST',
                body: formData,
            });
            if (res.ok && res.data.attachment) {
                fileInput.value = '';
                this.currentTask.attachments.unshift(res.data.attachment);
                this.renderDrawerAttachments(this.currentTask.attachments);
                this.toast('Đã tải lên tệp đính kèm.');
            } else {
                this.toast(res.data.message || 'Tệp không hợp lệ hoặc vượt quá giới hạn.', 'error');
            }
        });

        document.getElementById('drawer-reminder-form')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!this.currentTask) {
                return;
            }
            const atInput = document.getElementById('drawer-reminder-at');
            const channelSelect = document.getElementById('drawer-reminder-channel');
            if (!atInput?.value) {
                return;
            }
            const res = await this.apiFetch(`/tasks/${this.currentTask.id}/reminders`, {
                method: 'POST',
                body: JSON.stringify({
                    remind_at: atInput.value,
                    channel: channelSelect?.value || 'both',
                }),
            });
            if (res.ok && res.data.reminder) {
                atInput.value = '';
                this.currentTask.reminders.push(res.data.reminder);
                this.renderDrawerReminders(this.currentTask.reminders);
                this.toast('Đã đặt lịch nhắc nhở.');
            } else {
                this.toast(res.data.message || 'Không thể đặt nhắc nhở.', 'error');
            }
        });
    },

    bindCommandPalette() {
        const palette = document.getElementById('app-command-palette');
        const input = document.getElementById('command-palette-input');
        const resultsEl = document.getElementById('command-palette-results');
        if (!palette || !input || !resultsEl) {
            return;
        }

        let debounceTimer = null;
        let abortController = null;

        const openPalette = () => {
            this.openOverlay('app-command-palette');
            window.setTimeout(() => input.focus(), 20);
        };

        document.addEventListener('click', (event) => {
            if (event.target.closest('[data-open-overlay="app-command-palette"]')) {
                window.setTimeout(() => input.focus(), 20);
            }
        });

        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                if (palette.classList.contains('hidden')) {
                    openPalette();
                } else {
                    this.closeOverlay('app-command-palette');
                }
            }
        });

        const renderSection = (title, items, makeLink) => {
            if (!items || items.length === 0) {
                return null;
            }
            const wrap = document.createElement('div');
            wrap.className = 'mb-2';
            const heading = document.createElement('p');
            heading.className = 'px-2 py-1 text-[11px] font-semibold tracking-wider text-[#64748B] uppercase';
            heading.textContent = title;
            wrap.appendChild(heading);

            items.forEach((item) => {
                wrap.appendChild(makeLink(item));
            });
            return wrap;
        };

        input.addEventListener('input', () => {
            const q = input.value.trim();
            window.clearTimeout(debounceTimer);

            if (q === '') {
                resultsEl.innerHTML = '';
                const hint = document.createElement('p');
                hint.className = 'px-2 py-3 text-center';
                hint.textContent = 'Nhập từ khóa để tìm nhanh trong toàn bộ dữ liệu...';
                resultsEl.appendChild(hint);
                return;
            }

            debounceTimer = window.setTimeout(async () => {
                if (abortController) {
                    abortController.abort();
                }
                abortController = new AbortController();

                try {
                    const response = await fetch(`/api/search?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                        signal: abortController.signal,
                    });
                    if (!response.ok) {
                        return;
                    }
                    const payload = await response.json();
                    const resData = payload.results || payload || {};
                    resultsEl.innerHTML = '';

                    const groups = [
                        renderSection('Công việc', resData.tasks, (t) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'flex w-full items-center justify-between rounded-[5px] px-2.5 py-1.5 text-left text-[#0F172A] hover:bg-[#F8FAFC] cursor-pointer';
                            btn.addEventListener('click', () => {
                                this.closeOverlay('app-command-palette');
                                if (document.getElementById('app-task-drawer')) {
                                    this.openTaskDrawer(t.id);
                                } else {
                                    window.location.href = `/tasks?q=${encodeURIComponent(t.title)}`;
                                }
                            });
                            const name = document.createElement('span');
                            name.className = 'truncate font-medium';
                            name.textContent = t.title;
                            const badge = document.createElement('span');
                            badge.className = 'ml-2 shrink-0 text-[11px] text-[#64748B]';
                            badge.textContent = `${t.priority || ''} ${t.scheduled_date_formatted || ''}`.trim();
                            btn.appendChild(name);
                            btn.appendChild(badge);
                            return btn;
                        }),
                        renderSection('Dự án', resData.projects, (p) => {
                            const a = document.createElement('a');
                            a.href = p.url;
                            a.className = 'flex items-center justify-between rounded-[5px] px-2.5 py-1.5 text-[#0F172A] hover:bg-[#F8FAFC]';
                            const name = document.createElement('span');
                            name.className = 'truncate font-medium';
                            name.textContent = p.name;
                            a.appendChild(name);
                            return a;
                        }),
                        renderSection('Mục tiêu', resData.goals, (g) => {
                            const a = document.createElement('a');
                            a.href = g.url;
                            a.className = 'flex items-center justify-between rounded-[5px] px-2.5 py-1.5 text-[#0F172A] hover:bg-[#F8FAFC]';
                            const name = document.createElement('span');
                            name.className = 'truncate font-medium';
                            name.textContent = g.title;
                            a.appendChild(name);
                            return a;
                        }),
                        renderSection('Ghi chú', resData.notes, (n) => {
                            const a = document.createElement('a');
                            a.href = n.url;
                            a.className = 'flex items-center justify-between rounded-[5px] px-2.5 py-1.5 text-[#0F172A] hover:bg-[#F8FAFC]';
                            const name = document.createElement('span');
                            name.className = 'truncate font-medium';
                            name.textContent = n.title;
                            a.appendChild(name);
                            return a;
                        }),
                    ].filter(Boolean);

                    if (groups.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'px-2 py-3 text-center';
                        empty.textContent = 'Không tìm thấy kết quả phù hợp.';
                        resultsEl.appendChild(empty);
                    } else {
                        groups.forEach((g) => resultsEl.appendChild(g));
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        resultsEl.textContent = 'Không thể tìm kiếm lúc này.';
                    }
                }
            }, 220);
        });
    },

    bindLiveTimers() {
        const nodes = Array.from(document.querySelectorAll('[data-live-timer]'));
        if (nodes.length === 0) {
            return;
        }

        const formatHms = (totalSeconds) => {
            const sec = Math.max(0, Math.floor(totalSeconds));
            const h = String(Math.floor(sec / 3600)).padStart(2, '0');
            const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
            const s = String(sec % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        };

        window.setInterval(() => {
            nodes.forEach((el) => {
                if (el.getAttribute('data-running') !== '1') {
                    return;
                }
                const next = Number(el.getAttribute('data-elapsed') || '0') + 1;
                el.setAttribute('data-elapsed', String(next));
                el.textContent = formatHms(next);
            });
        }, 1000);
    },

    bindCalendarInteractions() {
        const cells = document.querySelectorAll('[data-calendar-cell]');
        if (cells.length === 0) {
            return;
        }

        let draggedTaskId = null;

        document.querySelectorAll('[data-calendar-task]').forEach((card) => {
            card.setAttribute('draggable', 'true');
            card.addEventListener('dragstart', (event) => {
                draggedTaskId = card.getAttribute('data-calendar-task');
                event.dataTransfer?.setData('text/plain', draggedTaskId || '');
            });
        });

        cells.forEach((cell) => {
            cell.addEventListener('dragover', (event) => {
                event.preventDefault();
                cell.classList.add('ring-2', 'ring-[#2563EB]');
            });

            cell.addEventListener('dragleave', () => {
                cell.classList.remove('ring-2', 'ring-[#2563EB]');
            });

            cell.addEventListener('drop', async (event) => {
                event.preventDefault();
                cell.classList.remove('ring-2', 'ring-[#2563EB]');
                const taskId = draggedTaskId || event.dataTransfer?.getData('text/plain');
                const targetDate = cell.getAttribute('data-calendar-cell');
                if (!taskId || !targetDate) {
                    return;
                }

                const res = await this.apiFetch(`/calendar/tasks/${taskId}/move`, {
                    method: 'PATCH',
                    body: JSON.stringify({ scheduled_date: targetDate }),
                });

                if (res.ok) {
                    this.toast('Đã chuyển ngày thực hiện công việc.');
                    window.setTimeout(() => window.location.reload(), 250);
                } else {
                    this.toast(res.data.message || 'Không thể chuyển ngày.', 'error');
                }
            });
        });
    },

    bindPwaLifecycle() {
        const clearStaticCaches = async () => {
            if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_WORKAPP_CACHE' });
            }
            if ('caches' in window) {
                const keys = await window.caches.keys();
                await Promise.all(keys.map((k) => window.caches.delete(k)));
            }
        };

        if (document.querySelector('[data-clear-pwa-cache="1"]')) {
            clearStaticCaches();
        }

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[action*="/logout"]');
            if (form) {
                clearStaticCaches();
            }
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
                    reg.addEventListener('updatefound', () => {
                        const nextWorker = reg.installing;
                        if (!nextWorker) {
                            return;
                        }
                        nextWorker.addEventListener('statechange', () => {
                            if (nextWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                const banner = document.getElementById('pwa-update-banner');
                                const reloadBtn = document.getElementById('pwa-reload-btn');
                                if (banner && reloadBtn) {
                                    banner.classList.remove('hidden');
                                    banner.classList.add('flex');
                                    reloadBtn.addEventListener('click', () => {
                                        nextWorker.postMessage({ type: 'SKIP_WAITING' });
                                        window.location.reload();
                                    });
                                }
                            }
                        });
                    });
                } catch {
                    // Bỏ qua nếu môi trường không hỗ trợ SW (ví dụ chế độ ẩn danh hoặc non-HTTPS ngoài localhost)
                }
            });
        }

        // Banner hướng dẫn cài đặt PWA (Android/Desktop prompt & iOS Safari Add to Home Screen)
        const installBanner = document.getElementById('pwa-install-banner');
        const installBtn = document.getElementById('pwa-install-btn');
        const installMessage = document.getElementById('pwa-install-message');
        const dismissBtn = document.getElementById('pwa-install-dismiss');

        if (!installBanner || window.localStorage.getItem('workapp_pwa_dismissed') === '1') {
            return;
        }

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        if (isStandalone) {
            return;
        }

        let deferredPrompt = null;

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt = event;
            installBanner.classList.remove('hidden');
            installBanner.classList.add('flex');
            installBtn?.classList.remove('hidden');
        });

        installBtn?.addEventListener('click', async () => {
            if (!deferredPrompt) {
                return;
            }
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            installBanner.classList.add('hidden');
        });

        const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
        const isSafari = /safari/i.test(window.navigator.userAgent) && !/crios|fxios|edgios/i.test(window.navigator.userAgent);
        if (isIos && isSafari && installMessage) {
            installMessage.textContent = 'Trên iOS Safari: nhấn nút Chia sẻ (Share) rồi chọn "Thêm vào MH chính" để cài Work App.';
            installBanner.classList.remove('hidden');
            installBanner.classList.add('flex');
        }

        dismissBtn?.addEventListener('click', () => {
            window.localStorage.setItem('workapp_pwa_dismissed', '1');
            installBanner.classList.add('hidden');
            installBanner.classList.remove('flex');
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
