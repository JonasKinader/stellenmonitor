@use('App\Enums\WorkMode')
@use('Illuminate\Support\Carbon')
<!DOCTYPE html>
<html lang="de" class="dark bg-night-950 [color-scheme:dark]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stellenmonitor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-night-950 text-slate-200 antialiased">
<div class="max-w-7xl mx-auto p-6">

    {{-- Header --}}
    <header class="flex flex-wrap items-center gap-4 mb-6">
        <div class="mr-auto">
            <h1 class="text-2xl font-bold text-white">Stellenmonitor</h1>
            @if ($lastFetch)
                <p class="text-xs text-slate-400">
                    Letzter Abruf: {{ Carbon::parse($lastFetch['at'])->timezone('Europe/Berlin')->format('d.m. H:i') }} · {{ $lastFetch['new'] }} neu
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Text search: keeps the other filters as hidden fields --}}
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="hidden" name="source" value="{{ request('source') }}">
                <input type="hidden" name="work_mode" value="{{ request('work_mode') }}">
                <input type="hidden" name="junior" value="{{ request('junior') }}">

                <input name="q" value="{{ request('q') }}" placeholder="Titel oder Firma"
                       class="w-56 rounded-lg bg-night-900 border border-night-700 px-3 py-2 text-sm placeholder-slate-500 focus:outline-none focus:border-indigo-400">

                <button class="rounded-lg bg-indigo-500 hover:bg-indigo-400 px-4 py-2 text-sm font-semibold text-white">Suchen</button>
            </form>

            {{-- Fetch new jobs from all sources --}}
            <form method="POST" action="{{ route('jobs.refresh') }}">
                @csrf
                <flux:button type="submit" icon="arrow-path">Neu abrufen</flux:button>
            </form>

            {{-- Source filter --}}
            <flux:dropdown>
                <flux:button icon:trailing="chevron-down">
                    {{ request('source') ?: 'Alle Quellen' }}
                </flux:button>

                <flux:menu>
                    <flux:menu.item href="{{ request()->fullUrlWithQuery(['source' => null, 'job' => null, 'page' => null]) }}">
                        Alle Quellen
                    </flux:menu.item>
                    @foreach ($sources as $source)
                        <flux:menu.item href="{{ request()->fullUrlWithQuery(['source' => $source, 'job' => null, 'page' => null]) }}">
                            {{ $source }}
                        </flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>

            {{-- Work mode filter --}}
            <flux:dropdown>
                <flux:button icon:trailing="chevron-down">
                    {{ WorkMode::tryFrom(request('work_mode', ''))?->label() ?? 'Alle Arbeitsmodelle' }}
                </flux:button>

                <flux:menu>
                    <flux:menu.item href="{{ request()->fullUrlWithQuery(['work_mode' => null, 'job' => null, 'page' => null]) }}">
                        Alle Arbeitsmodelle
                    </flux:menu.item>
                    @foreach ($workModes as $mode)
                        <flux:menu.item href="{{ request()->fullUrlWithQuery(['work_mode' => $mode->value, 'job' => null, 'page' => null]) }}">
                            {{ $mode->label() }}
                        </flux:menu.item>
                    @endforeach
                </flux:menu>
            </flux:dropdown>
        </div>
    </header>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-indigo-400/40 bg-indigo-400/10 px-4 py-2 text-sm text-indigo-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Tabs by status --}}
    <nav class="flex gap-6 border-b border-night-800 mb-5 text-sm">
        <a href="{{ request()->fullUrlWithQuery(['status' => null, 'junior' => null, 'job' => null, 'page' => null]) }}"
           class="pb-3 -mb-px border-b-2 {{ request('status') || request('junior') ? 'border-transparent text-slate-400 hover:text-white' : 'border-indigo-400 text-white font-semibold' }}">
            Alle <span class="text-slate-500">{{ $total }}</span>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['junior' => 1, 'status' => null, 'job' => null, 'page' => null]) }}"
           class="pb-3 -mb-px border-b-2 {{ request('junior') ? 'border-emerald-400 text-white font-semibold' : 'border-transparent text-emerald-300/80 hover:text-white' }}">
            Junior <span class="text-slate-500">{{ $juniorCount }}</span>
        </a>
        @foreach ($statuses as $status)
            <a href="{{ request()->fullUrlWithQuery(['status' => $status->value, 'junior' => null, 'job' => null, 'page' => null]) }}"
               class="pb-3 -mb-px border-b-2 {{ request('status') === $status->value ? 'border-indigo-400 text-white font-semibold' : 'border-transparent text-slate-400 hover:text-white' }}">
                {{ $status->label() }} <span class="text-slate-500">{{ $counts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="grid gap-5 lg:grid-cols-[1fr_400px]">

        {{-- List --}}
        <section class="space-y-2">
            @forelse ($jobs as $job)
                <a href="{{ request()->fullUrlWithQuery(['job' => $job->id]) }}"
                    class="group flex items-center gap-4 rounded-xl border px-4 py-3 transition
                          {{ $selected?->is($job) ? 'bg-night-800 border-indigo-400' : 'bg-night-900 border-night-800 hover:border-night-700' }}">
                              <div class="size-9 shrink-0 rounded-lg grid place-items-center text-xs font-bold text-indigo-300 transition
                                  {{ $selected?->is($job) ? 'bg-night-950' : 'bg-night-800 group-hover:bg-night-950' }}">
                                  {{ Str::upper(Str::substr($job->company, 0, 2)) }}
                              </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ $job->title }}</p>
                        <p class="truncate text-xs text-slate-400">
                            {{ $job->company }} · {{ $job->city }}@if ($job->distance_km) · {{ $job->distance_km }} km @endif
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        @if (Str::contains($job->title, 'junior', ignoreCase: true))
                            <span class="inline-block rounded-md bg-emerald-400/15 px-2 py-0.5 text-[11px] font-medium text-emerald-300">Junior</span>
                        @endif
                        <span class="inline-block rounded-md px-2 py-0.5 text-[11px] font-medium {{ $job->status->badgeClasses() }}">
                            {{ $job->status->label() }}
                        </span>
                        <p class="mt-1 text-[11px] text-slate-500">{{ $job->work_mode->label() }}</p>
                    </div>
                </a>
            @empty
                <p class="rounded-xl bg-night-900 p-6 text-center text-slate-400">Keine Stellen gefunden.</p>
            @endforelse

            {{-- Simple pagination --}}
            @if ($jobs->hasPages())
                <div class="flex justify-between pt-2 text-sm">
                    <a href="{{ $jobs->previousPageUrl() }}" class="{{ $jobs->onFirstPage() ? 'invisible' : 'text-indigo-300 hover:text-white' }}">← Zurück</a>
                    <span class="text-slate-500">Seite {{ $jobs->currentPage() }} von {{ $jobs->lastPage() }}</span>
                    <a href="{{ $jobs->nextPageUrl() }}" class="{{ $jobs->hasMorePages() ? 'text-indigo-300 hover:text-white' : 'invisible' }}">Weiter →</a>
                </div>
            @endif
        </section>

        {{-- Detail panel --}}
        @if ($selected)
            <aside class="self-start lg:sticky lg:top-6 overflow-hidden rounded-2xl border border-night-800 bg-night-900">
                <div class="bg-night-800 p-5">
                    <div class="flex flex-wrap gap-2 text-[11px] text-slate-300">
                        <span class="rounded-md bg-night-950/60 px-2 py-0.5">{{ $selected->source }}</span>
                        @if ($selected->published_at)
                            <span class="rounded-md bg-night-950/60 px-2 py-0.5">online seit {{ $selected->published_at->format('d.m.Y') }}</span>
                        @endif
                    </div>
                    <h2 class="mt-3 text-lg font-semibold leading-snug text-white">{{ $selected->title }}</h2>
                    <p class="mt-1 text-sm text-slate-400">{{ $selected->company }}</p>
                </div>

                <div class="space-y-5 p-5">
                    {{-- Info grid --}}
                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-lg bg-night-950/60 p-2">
                            <p class="text-[11px] text-slate-500">Ort</p>
                            <p class="truncate text-sm font-semibold">{{ $selected->city ?? '–' }}</p>
                        </div>
                        <div class="rounded-lg bg-night-950/60 p-2">
                            <p class="text-[11px] text-slate-500">Entfernung</p>
                            <p class="text-sm font-semibold">{{ $selected->distance_km !== null ? $selected->distance_km . ' km' : '–' }}</p>
                        </div>
                        <div class="rounded-lg bg-night-950/60 p-2">
                            <p class="text-[11px] text-slate-500">Modell</p>
                            <p class="truncate text-sm font-semibold">{{ $selected->work_mode->label() }}</p>
                        </div>
                    </div>

                    {{-- Progress --}}
                    <div>
                        <p class="mb-3 text-xs font-medium text-slate-400">Verlauf</p>
                        <ol class="flex items-start">
                            @foreach (['Gefunden', 'Interessant', 'Beworben', 'Antwort'] as $index => $label)
                                <li class="flex-1">
                                    <div class="flex items-center">
                                        <span class="size-3 shrink-0 rounded-full border-2 {{ $index <= $selected->status->step() ? 'border-indigo-400 bg-indigo-400' : 'border-night-700' }}"></span>
                                        @if (! $loop->last)
                                            <span class="h-0.5 flex-1 {{ $index < $selected->status->step() ? 'bg-indigo-400' : 'bg-night-700' }}"></span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-[11px] {{ $index <= $selected->status->step() ? 'text-white' : 'text-slate-500' }}">{{ $label }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    {{-- Status buttons --}}
                    <form method="POST" action="{{ route('jobs.status', $selected) }}">
                        @csrf
                        @method('PATCH')
                        <p class="mb-2 text-xs font-medium text-slate-400">Status</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($statuses as $status)
                                <button name="status" value="{{ $status->value }}"
                                        class="rounded-lg border px-3 py-1.5 text-xs font-medium
                                               {{ $selected->status === $status ? 'border-indigo-400 bg-indigo-400/15 text-indigo-200' : 'border-night-700 text-slate-300 hover:border-slate-500' }}">
                                    {{ $status->label() }}
                                </button>
                            @endforeach
                        </div>
                    </form>

                    <a href="{{ $selected->url }}" target="_blank" rel="noopener"
                       class="block rounded-lg bg-indigo-500 hover:bg-indigo-400 px-4 py-2.5 text-center text-sm font-semibold text-white">
                        Anzeige öffnen
                    </a>
                    @php($sourceConfig = config('services.' . $selected->source, []))
                    <p class="text-center text-xs text-slate-500">
                        Gefunden über
                        <a href="{{ $sourceConfig['website'] ?? '#' }}" target="_blank" rel="noopener" class="text-indigo-300 hover:text-white">
                            {{ $sourceConfig['name'] ?? $selected->source }}
                        </a>
                    </p>
                </div>
            </aside>
        @endif
    </div>
</div>

@livewireScripts
@fluxScripts
</body>
</html>
