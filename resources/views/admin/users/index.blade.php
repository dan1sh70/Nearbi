@extends('layouts.admin')

@section('title', 'Users — Nearbi Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Users</h1>
            <p class="text-sm text-slate-500">Manage customers, shopkeepers, and admins</p>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or email..."
                   class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-white">
            <select name="role" class="px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-white">
                <option value="">All Roles</option>
                <option value="customer" @selected(request('role') === 'customer')>Customer</option>
                <option value="shopkeeper" @selected(request('role') === 'shopkeeper')>Shopkeeper</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            </select>
            <button type="submit" class="px-3 py-1.5 text-sm bg-slate-900 text-white rounded-lg">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr x-data="{
                            isActive: @js((bool) $user->is_active),
                            busy: false,
                            async toggleUser() {
                                if (this.busy) return;
                                const prev = this.isActive;
                                this.isActive = !prev;
                                this.busy = true;
                                const res = await window.http.patch(@js(route('admin.users.toggle-active', $user)));
                                this.busy = false;
                                if (!res.ok) {
                                    this.isActive = prev;
                                    $store.toast.error(res.message);
                                    return;
                                }
                                $store.toast.success(res.message);
                            },
                            async deleteUser() {
                                if (this.busy) return;
                                const ok = await $store.confirm.ask({
                                    title: 'Delete user account?',
                                    message: 'Permanently delete {{ addslashes($user->name) }} ({{ $user->email }})? This cannot be undone.',
                                    confirmLabel: 'Delete User',
                                    tone: 'danger'
                                });
                                if (!ok) return;
                                this.busy = true;
                                const res = await window.http.delete(@js(route('admin.users.destroy', $user)));
                                this.busy = false;
                                if (!res.ok) { $store.toast.error(res.message); return; }
                                $el.remove();
                                $store.toast.success(res.message);
                            }
                        }">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->phone ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-700 font-medium">
                                {{ ucfirst($user->role) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span :class="isActive ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                  class="px-2 py-0.5 text-xs rounded-full"
                                  x-text="isActive ? 'Active' : 'Disabled'"></span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}"
                                  @submit.prevent="toggleUser()" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        class="px-2.5 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200 disabled:opacity-50"
                                        x-text="isActive ? 'Deactivate' : 'Activate'"></button>
                            </form>
                            @if (! $user->isAdmin())
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                      @submit.prevent="deleteUser()" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" :disabled="busy" class="px-2.5 py-1 text-xs bg-rose-50 text-rose-700 rounded hover:bg-rose-100 disabled:opacity-50">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
