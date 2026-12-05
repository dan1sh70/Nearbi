@extends('layouts.admin')

@section('title', 'Shops & Verification — Nearbi Admin')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Shops & Verification</h1>
            <p class="text-sm text-slate-500">Approve pending shops, reject with reason, or toggle active status</p>
        </div>
        <div class="flex gap-2 text-sm">
            @foreach ([null => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
                <a href="{{ route('admin.shops.index', $key ? ['status' => $key] : []) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $status === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Shop</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shops as $shop)
                    <tr x-data="{ rejecting: false }">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.shops.show', $shop) }}" class="font-medium text-emerald-700 hover:underline">{{ $shop->name }}</a>
                            <div class="text-xs text-slate-500">{{ $shop->address }}, {{ $shop->city }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <div>{{ $shop->user?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $shop->user?->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ $shop->map_url }}" target="_blank" class="text-xs text-emerald-600 hover:underline">
                                {{ number_format($shop->latitude, 4) }}, {{ number_format($shop->longitude, 4) }} ↗
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-xs rounded-full font-medium
                                {{ $shop->verification_status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($shop->verification_status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ ucfirst($shop->verification_status) }}
                            </span>
                            @if ($shop->is_active)
                                <span class="ml-1 px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-800">Active</span>
                            @else
                                <span class="ml-1 px-2 py-0.5 text-xs rounded-full bg-slate-100 text-slate-600">Inactive</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @if ($shop->verification_status !== 'approved')
                                <form method="POST" action="{{ route('admin.shops.approve', $shop) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-2.5 py-1 text-xs bg-emerald-600 text-white rounded hover:bg-emerald-700">
                                        Approve
                                    </button>
                                </form>
                            @endif

                            <button type="button" @click="rejecting = !rejecting"
                                    class="px-2.5 py-1 text-xs bg-rose-50 text-rose-700 border border-rose-200 rounded hover:bg-rose-100">
                                Reject
                            </button>

                            <form method="POST" action="{{ route('admin.shops.toggle-active', $shop) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-2.5 py-1 text-xs bg-slate-100 text-slate-700 rounded hover:bg-slate-200">
                                    {{ $shop->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>

                            <div x-show="rejecting" class="mt-2 text-left">
                                <form method="POST" action="{{ route('admin.shops.reject', $shop) }}" class="flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="reason" placeholder="Rejection reason..." required
                                           class="flex-1 px-2 py-1 text-xs border border-slate-300 rounded">
                                    <button type="submit" class="px-2.5 py-1 text-xs bg-rose-600 text-white rounded">Confirm</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No shops found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $shops->links() }}</div>
@endsection
