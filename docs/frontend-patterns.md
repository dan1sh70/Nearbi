# How to Add Zero-Reload AJAX CRUD to a Nearbi Dashboard Page

This guide documents the shared frontend + backend pattern used on `/shopkeeper/listings` so every dashboard page behaves consistently without full page reloads.

---

## 1. Backend Checklist

1. **Messages**: Put all user-facing success and error strings in `lang/en/messages.php` (never hardcode strings in controllers).
2. **FormRequests**: Create a `FormRequest` with custom human validation messages in `messages()`.
3. **Controller Responses**: Use `App\Http\Traits\ApiResponse`:
   - Return `$this->successResponse($request, __('messages....'), ['item' => ..., 'counts' => ...])`
   - Return `$this->errorResponse($request, __('messages....'), 422, ['field' => [...]])`
   - Return `$this->serverErrorResponse($request, $exception, 'context')` in `catch` blocks.
   - Because `ApiResponse` checks `$request->expectsJson()`, non-JavaScript form submissions automatically fall back to normal redirects with session flash messages.
4. **Return the updated/created resource** (or `['id' => $id]` on delete) plus updated counters so the UI updates in place without refetching the entire page.

---

## 2. Frontend Checklist

### A. Layouts
Both `resources/views/layouts/shopkeeper.blade.php` and `resources/views/layouts/admin.blade.php` already include:
- `<meta name="csrf-token">` and `<meta name="login-url">`
- `@vite(['resources/js/app.js'])` (exposes `window.http` and registers Alpine stores/components)
- `<x-toast-stack />` (toast notifications, styled confirm dialog, and 401/419 session-expired modal)

### B. Forms (`ajaxForm`)
Keep real `method` and `action` attributes on every `<form>` for progressive enhancement, then attach `x-data="ajaxForm()"`:

```blade
<form method="POST" action="{{ route('example.store') }}"
      x-data="ajaxForm({ resetOnSuccess: true })"
      @submit.prevent="submit($event)"
      @ajax-success="$dispatch('my-table:upsert', $event.detail.data)">
    @csrf
    <input type="text" name="name"
           @input="clearError('name')"
           :aria-invalid="hasError('name')"
           :aria-describedby="hasError('name') ? 'err-name' : null">
    <p id="err-name" x-show="hasError('name')" x-text="firstError('name')" class="text-xs text-rose-600"></p>

    <button type="submit" :disabled="submitting">
        <span x-text="submitting ? 'Saving...' : 'Save'"></span>
    </button>
</form>
```

### C. Lists / Tables (`dataTable`)
Hydrate `dataTable` with server-rendered initial JSON so there is zero blank flash:

```blade
<div x-data="dataTable({
    endpoint: @js(route('example.index')),
    initialItems: @js($initialItems),
    initialCounts: @js($initialCounts),
    initialPagination: @js($initialPagination),
})">
    <input type="search" x-model="filters.q" @input="debouncedSearch()">
    <!-- Render items with x-for, skeleton while loading, retry button on loadError -->
</div>
```

### D. Confirmations & Toasts
- Never use `window.alert()`, `window.confirm()`, or `window.prompt()`.
- Use `await $store.confirm.ask({ title, message, confirmLabel, cancelLabel, tone: 'danger' })` before destructive deletes.
- Use `$store.toast.success(...)` / `$store.toast.error(...)` for feedback.

### E. Build Assets
After editing `resources/js/*`, run:
```powershell
npm run build
```
