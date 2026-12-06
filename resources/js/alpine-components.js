import http from './http';

export function registerNearbiAlpine(Alpine) {
    // 1. Global Toast Store
    Alpine.store('toast', {
        items: [],
        _nextId: 1,
        _timers: {},

        push({ type = 'info', message = '', action = null, duration = null } = {}) {
            if (!message) return null;

            // De-duplicate identical visible messages
            const duplicate = this.items.find((t) => t.message === message && t.type === type);
            if (duplicate) return duplicate.id;

            const id = this._nextId++;
            const timeout = duration ?? (type === 'error' ? 8000 : 4000);

            this.items.unshift({ id, type, message, action, duration: timeout });
            if (this.items.length > 3) {
                const removed = this.items.pop();
                if (removed) clearTimeout(this._timers[removed.id]);
            }

            this.startTimer(id, timeout);
            return id;
        },

        success(message, action = null) {
            return this.push({ type: 'success', message, action });
        },

        error(message, action = null) {
            return this.push({ type: 'error', message, action });
        },

        warning(message, action = null) {
            return this.push({ type: 'warning', message, action });
        },

        info(message, action = null) {
            return this.push({ type: 'info', message, action });
        },

        startTimer(id, ms) {
            clearTimeout(this._timers[id]);
            if (!ms || ms <= 0) return;
            this._timers[id] = setTimeout(() => this.dismiss(id), ms);
        },

        pauseTimer(id) {
            clearTimeout(this._timers[id]);
        },

        resumeTimer(id) {
            const item = this.items.find((t) => t.id === id);
            if (item) this.startTimer(id, item.duration);
        },

        dismiss(id) {
            clearTimeout(this._timers[id]);
            delete this._timers[id];
            this.items = this.items.filter((t) => t.id !== id);
        },

        triggerAction(id) {
            const item = this.items.find((t) => t.id === id);
            if (item?.action?.onClick) {
                item.action.onClick();
            }
            this.dismiss(id);
        },
    });

    // 2. Global Confirm Dialog Store (replaces window.confirm)
    Alpine.store('confirm', {
        isOpen: false,
        title: 'Confirm action',
        message: '',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        tone: 'danger',
        _resolver: null,
        _previousFocus: null,

        ask({ title = 'Confirm action', message = 'Are you sure?', confirmLabel = 'Delete', cancelLabel = 'Cancel', tone = 'danger' } = {}) {
            this._previousFocus = document.activeElement;
            this.title = title;
            this.message = message;
            this.confirmLabel = confirmLabel;
            this.cancelLabel = cancelLabel;
            this.tone = tone;
            this.isOpen = true;

            return new Promise((resolve) => {
                this._resolver = resolve;
            });
        },

        resolve(accepted) {
            this.isOpen = false;
            const res = this._resolver;
            this._resolver = null;
            if (this._previousFocus && typeof this._previousFocus.focus === 'function') {
                setTimeout(() => this._previousFocus?.focus(), 20);
            }
            if (res) res(accepted);
        },
    });

    // 3. Session Expired Modal Store (401 / 419)
    Alpine.store('sessionModal', {
        isOpen: false,
        message: 'Your session expired. Please sign in again.',
        loginUrl: '/shopkeeper/login',

        open(message, loginUrl) {
            if (this.isOpen) return;
            this.message = message || this.message;
            this.loginUrl = loginUrl || this.loginUrl;
            this.isOpen = true;
        },

        redirectNow() {
            window.location.href = this.loginUrl;
        },
    });

    // 4. Reusable ajaxForm component
    Alpine.data('ajaxForm', (config = {}) => ({
        submitting: false,
        errors: {},

        hasError(field) {
            return Array.isArray(this.errors[field]) && this.errors[field].length > 0;
        },

        firstError(field) {
            return this.hasError(field) ? this.errors[field][0] : '';
        },

        clearError(field) {
            if (this.errors[field]) {
                const next = { ...this.errors };
                delete next[field];
                this.errors = next;
            }
        },

        async submit(event) {
            if (this.submitting) return;
            const form = event.target;
            const url = form.getAttribute('action') || window.location.href;
            const methodInput = form.querySelector('input[name="_method"]');
            const method = (methodInput?.value || form.getAttribute('method') || 'POST').toUpperCase();

            this.submitting = true;
            this.errors = {};

            const formData = new FormData(form);
            if (method !== 'POST' && !formData.has('_method')) {
                formData.append('_method', method);
            }

            const res = await http.post(url, formData);
            this.submitting = false;

            if (res.ok) {
                if (res.message) {
                    Alpine.store('toast').success(res.message);
                }
                if (config.resetOnSuccess) {
                    form.reset();
                }
                if (typeof config.onSuccess === 'function') {
                    config.onSuccess(res.data, res, form);
                }
                this.$dispatch('ajax-success', { data: res.data, response: res, form });
                return;
            }

            if (res.status === 422 && res.errors && Object.keys(res.errors).length > 0) {
                this.errors = res.errors;
                Alpine.store('toast').error(res.message || 'Please fix the highlighted fields.');
                this.$nextTick(() => {
                    const firstField = Object.keys(this.errors)[0];
                    const el = form.querySelector(`[name="${firstField}"]`);
                    el?.focus();
                });
                return;
            }

            const msg = res.reference ? `${res.message} (Ref: ${res.reference})` : res.message;
            Alpine.store('toast').error(msg);
        },
    }));

    // 5. Reusable dataTable component (JSON rows, search debounce, filter, sort, pagination)
    Alpine.data('dataTable', (config = {}) => ({
        items: config.initialItems || [],
        counts: config.initialCounts || { total: 0, drafts: 0, active: 0 },
        pagination: config.initialPagination || { current_page: 1, last_page: 1, total: 0, per_page: 20 },
        filters: {
            status: config.initialStatus || 'all',
            q: config.initialSearch || '',
            sort: config.initialSort || 'latest',
            page: config.initialPagination?.current_page || 1,
        },
        endpoint: config.endpoint || window.location.pathname,
        loading: false,
        loadError: '',
        highlightedId: null,
        _abortController: null,
        _searchTimer: null,

        init() {
            window.addEventListener('popstate', () => {
                const params = new URLSearchParams(window.location.search);
                this.filters.status = params.get('status') || 'all';
                this.filters.q = params.get('q') || '';
                this.filters.sort = params.get('sort') || 'latest';
                this.filters.page = parseInt(params.get('page') || '1', 10) || 1;
                this.fetchRows(false);
            });
        },

        debouncedSearch() {
            clearTimeout(this._searchTimer);
            this._searchTimer = setTimeout(() => {
                this.filters.page = 1;
                this.fetchRows(true);
            }, 300);
        },

        setStatus(status) {
            this.filters.status = status;
            this.filters.page = 1;
            this.fetchRows(true);
        },

        setSort(sort) {
            this.filters.sort = sort;
            this.filters.page = 1;
            this.fetchRows(true);
        },

        goToPage(page) {
            if (page < 1 || page > (this.pagination?.last_page || 1)) return;
            this.filters.page = page;
            this.fetchRows(true);
        },

        async fetchRows(pushHistory = true) {
            if (this._abortController) {
                this._abortController.abort();
            }
            this._abortController = new AbortController();

            const params = new URLSearchParams();
            if (this.filters.status && this.filters.status !== 'all') params.set('status', this.filters.status);
            else params.set('status', 'all');
            if (this.filters.q.trim()) params.set('q', this.filters.q.trim());
            if (this.filters.sort && this.filters.sort !== 'latest') params.set('sort', this.filters.sort);
            if (this.filters.page > 1) params.set('page', String(this.filters.page));

            const queryString = params.toString();
            const targetUrl = queryString ? `${this.endpoint}?${queryString}` : this.endpoint;

            if (pushHistory) {
                window.history.pushState({}, '', targetUrl);
            }

            this.loading = true;
            this.loadError = '';

            const res = await http.get(targetUrl, { signal: this._abortController.signal });
            if (res.aborted) return;

            this.loading = false;

            if (!res.ok) {
                this.loadError = res.message || 'Unable to load records.';
                return;
            }

            this.items = res.data?.items || [];
            if (res.data?.counts) this.counts = res.data.counts;
            if (res.data?.pagination) this.pagination = res.data.pagination;
            this.$nextTick(() => window.lucide?.createIcons?.());
        },

        upsertItem(item, counts = null) {
            if (!item) return;
            const idx = this.items.findIndex((x) => x.id === item.id);
            if (idx >= 0) {
                this.items.splice(idx, 1, item);
            } else {
                this.items.unshift(item);
            }
            if (counts) this.counts = counts;
            this.flashHighlight(item.id);
            this.$nextTick(() => window.lucide?.createIcons?.());
        },

        removeItem(id, counts = null) {
            this.items = this.items.filter((x) => x.id !== id);
            if (counts) this.counts = counts;
        },

        flashHighlight(id) {
            this.highlightedId = id;
            setTimeout(() => {
                if (this.highlightedId === id) this.highlightedId = null;
            }, 1500);
        },
    }));

    // 6. Optimistic Toggle Switch
    Alpine.data('toggleSwitch', ({ url, initial = false, method = 'PATCH', field = 'is_active', onSuccess = null } = {}) => ({
        value: Boolean(initial),
        busy: false,

        async toggle() {
            if (this.busy) return;
            const prev = this.value;
            this.value = !prev;
            this.busy = true;

            const res = await http[method.toLowerCase()](url, { [field]: this.value ? 1 : 0 });
            this.busy = false;

            if (!res.ok) {
                this.value = prev; // Rollback optimistic update
                Alpine.store('toast').error(res.message || 'Could not update status.');
                return;
            }

            if (res.message) Alpine.store('toast').success(res.message);
            if (typeof onSuccess === 'function') onSuccess(res.data);
        },
    }));

    // 7. Optimistic Inline Edit
    Alpine.data('inlineEdit', ({ url, method = 'PATCH', initial = {}, onSuccess = null } = {}) => ({
        editing: false,
        saving: false,
        values: { ...initial },
        errors: {},

        async save() {
            if (this.saving) return;
            const prev = { ...this.values };
            this.saving = true;
            this.errors = {};

            const res = await http[method.toLowerCase()](url, this.values);
            this.saving = false;

            if (!res.ok) {
                this.values = prev;
                if (res.status === 422 && res.errors) {
                    this.errors = res.errors;
                }
                Alpine.store('toast').error(res.message || 'Could not save changes.');
                return;
            }

            this.editing = false;
            if (res.message) Alpine.store('toast').success(res.message);
            if (typeof onSuccess === 'function') onSuccess(res.data);
        },
    }));
}
