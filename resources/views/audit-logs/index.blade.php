<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic Audit Logs - MediCare SaaS</title>
    <script src="https://tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Clinic Audit Logs</h1>
            <p class="text-sm text-gray-500">Compliance history for all clinical and administrative records</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-wrap gap-2">
                <select name="event" class="rounded-md border-gray-300 text-sm shadow-sm">
                    <option value="">All Actions</option>
                    <option value="created" @selected(request('event') === 'created')>Created</option>
                    <option value="updated" @selected(request('event') === 'updated')>Updated</option>
                    <option value="deleted" @selected(request('event') === 'deleted')>Deleted</option>
                </select>

                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search description..."
                       class="rounded-md border-gray-300 text-sm shadow-sm">

                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                    Filter
                </button>
            </form>

            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm rounded-md hover:bg-gray-300">
                Back to Dashboard
            </a>
        </div>
    </div>

    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Date & Time</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Staff Member</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Action</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Record</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500">Changed Fields</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                            {{ $log->created_at->format('M d, Y h:i A') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">
                            {{ $log->causer->name ?? 'System / Cron' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @php
                                $badge = match($log->event) {
                                    'created' => 'bg-green-100 text-green-800',
                                    'updated' => 'bg-amber-100 text-amber-800',
                                    'deleted' => 'bg-red-100 text-red-800',
                                    default   => 'bg-gray-100 text-gray-800',
                                };
                            @endphp
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $badge }}">
                                        {{ ucfirst($log->event ?? $log->description) }}
                                    </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                            {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            @php
                                $changes = $log->attribute_changes ?? $log->properties;
                                $new = $changes['attributes'] ?? [];
                                $old = $changes['old'] ?? [];
                            @endphp

                            @if (!empty($new))
                                <ul class="space-y-1 text-xs">
                                    @foreach ($new as $field => $value)
                                        @continue(in_array($field, ['updated_at', 'created_at', 'password']))
                                        <li>
                                            <span class="font-semibold">{{ $field }}:</span>
                                            @if (isset($old[$field]))
                                                <span class="line-through text-red-500">{{ is_array($old[$field]) ? json_encode($old[$field]) : $old[$field] }}</span>
                                                &rarr;
                                            @endif
                                            <span class="text-green-700">{{ is_array($value) ? json_encode($value) : $value }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                            No audit activity recorded yet.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-200">
            {{ $logs->links() }}
        </div>
    </div>
</div>
</body>
</html>


