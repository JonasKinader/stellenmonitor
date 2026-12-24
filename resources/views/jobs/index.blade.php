<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stellenmonitor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-900">
<div class="max-w-6xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-4">Stellenmonitor</h1>

    <form method="GET" class="flex flex-wrap gap-2 mb-4">
        <input name="q" value="{{ request('q') }}" placeholder="Titel oder Firma"
               class="border rounded px-3 py-2 bg-white">

        <select name="status" class="border rounded px-3 py-2 bg-white">
            <option value="">Alle Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>

        <select name="source" class="border rounded px-3 py-2 bg-white">
            <option value="">Alle Quellen</option>
            @foreach ($sources as $source)
                <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
            @endforeach
        </select>

        <select name="work_mode" class="border rounded px-3 py-2 bg-white">
            <option value="">Alle Arbeitsmodelle</option>
            @foreach ($workModes as $mode)
                <option value="{{ $mode->value }}" @selected(request('work_mode') === $mode->value)>
                    {{ $mode->label() }}
                </option>
            @endforeach
        </select>

        <button class="bg-blue-600 text-white rounded px-4 py-2">Filtern</button>
    </form>

    <p class="text-sm text-gray-600 mb-2">{{ $jobs->total() }} Stellen</p>

    <table class="w-full bg-white rounded shadow text-sm">
        <thead class="bg-gray-50 text-left">
        <tr>
            <th class="p-2">Stelle</th>
            <th class="p-2">Firma</th>
            <th class="p-2">Ort</th>
            <th class="p-2">Arbeitsmodell</th>
            <th class="p-2">Quelle</th>
            <th class="p-2">Online seit</th>
            <th class="p-2">Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($jobs as $job)
            <tr class="border-t">
                <td class="p-2">
                    <a href="{{ $job->url }}" target="_blank" class="text-blue-700 hover:underline">{{ $job->title }}</a>
                </td>
                <td class="p-2">{{ $job->company }}</td>
                <td class="p-2">
                    {{ $job->city }}
                    @if ($job->distance_km)
                        <span class="text-gray-500">({{ $job->distance_km }} km)</span>
                    @endif
                </td>
                <td class="p-2">
                    <span class="text-xs rounded px-2 py-1 whitespace-nowrap {{ $job->work_mode->badgeClasses() }}">
                        {{ $job->work_mode->label() }}
                    </span>
                </td>
                <td class="p-2">{{ $job->source }}</td>
                <td class="p-2">{{ $job->published_at?->format('d.m.Y') }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('jobs.status', $job) }}">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" class="border rounded px-2 py-1">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($job->status === $status)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="p-4 text-center text-gray-500">Keine Stellen gefunden.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div class="mt-4">{{ $jobs->links() }}</div>
</div>
</body>
</html>
