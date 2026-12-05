@extends('layouts.admin')

@section('title', 'Search Insights — Nearbi Admin')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Search Insights</h1>
            <p class="text-sm text-slate-500">Customer demand and zero-result searches over the last {{ $days }} days</p>
        </div>
        <div class="flex gap-2 text-sm">
            @foreach ([7 => '7d', 30 => '30d', 90 => '90d'] as $d => $label)
                <a href="{{ route('admin.search-insights', ['days' => $d]) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $days === $d ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Top Searched Queries</h2>
            @if ($topQueries->isEmpty())
                <p class="text-sm text-slate-500">No search logs recorded yet.</p>
            @else
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2">Query</th>
                            <th class="py-2 text-right">Searches</th>
                            <th class="py-2 text-right">Avg Results</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($topQueries as $row)
                            <tr>
                                <td class="py-2 font-medium text-slate-800">{{ $row->query }}</td>
                                <td class="py-2 text-right text-slate-600">{{ $row->search_count }}</td>
                                <td class="py-2 text-right text-slate-600">{{ $row->avg_results }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-4">Top "Not Found" Queries by Area</h2>
            @if ($topNotFoundByArea->isEmpty())
                <p class="text-sm text-slate-500">No zero-result searches recorded yet.</p>
            @else
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                        <tr>
                            <th class="py-2">Query</th>
                            <th class="py-2">Area (Lat, Lng)</th>
                            <th class="py-2 text-right">Misses</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($topNotFoundByArea as $row)
                            <tr>
                                <td class="py-2 font-medium text-slate-800">{{ $row->query }}</td>
                                <td class="py-2 text-xs font-mono text-slate-500">{{ $row->area_lat }}, {{ $row->area_lng }}</td>
                                <td class="py-2 text-right">
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-rose-100 text-rose-700">{{ $row->miss_count }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection
