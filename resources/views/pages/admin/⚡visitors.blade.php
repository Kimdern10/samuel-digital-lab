<?php

use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Visitors')] class extends Component {
    #[Url]
    public int $days = 7;

    /**
     * Show today, 7 days or 30 days.
     */
    public function show(int $days): void
    {
        $this->days = $days;
    }

    /**
     * The first day being shown.
     */
    private function since(): string
    {
        $days = in_array($this->days, [1, 7, 30], true) ? $this->days : 7;

        return CarbonImmutable::parse(Visit::today())->subDays($days - 1)->toDateString();
    }

    /**
     * The numbers at the top. A person is counted once per day.
     *
     * @return array{online: int, today: int, visitors: int, pages: int}
     */
    #[Computed]
    public function stats(): array
    {
        return [
            'online' => Visit::query()->where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor'),
            'today' => Visit::query()->where('visited_on', Visit::today())->distinct()->count('visitor'),
            'visitors' => Visit::query()->where('visited_on', '>=', $this->since())->distinct()->count('visitor'),
            'pages' => Visit::query()->where('visited_on', '>=', $this->since())->count(),
        ];
    }

    /**
     * Visitors for each day, including days with nobody.
     *
     * @return Collection<string, int>
     */
    #[Computed]
    public function daily(): Collection
    {
        $counts = Visit::query()
            ->where('visited_on', '>=', $this->since())
            ->selectRaw('visited_on, count(distinct visitor) as total')
            ->groupBy('visited_on')
            ->pluck('total', 'visited_on')
            ->mapWithKeys(fn ($total, $day): array => [substr((string) $day, 0, 10) => (int) $total]);

        $days = collect();

        for ($day = CarbonImmutable::parse($this->since()); $day->toDateString() <= Visit::today(); $day = $day->addDay()) {
            $days[$day->toDateString()] = $counts[$day->toDateString()] ?? 0;
        }

        return $days;
    }

    /**
     * The most common values of one column: pages, sources or devices.
     *
     * @return Collection<string, int>
     */
    private function top(string $column): Collection
    {
        return Visit::query()
            ->where('visited_on', '>=', $this->since())
            ->whereNotNull($column)
            ->selectRaw("{$column} as label, count(distinct visitor) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'label')
            ->map(fn ($total): int => (int) $total);
    }

    /**
     * The lists under the chart.
     *
     * @return array<string, Collection<string, int>>
     */
    #[Computed]
    public function lists(): array
    {
        return [
            'Pages they opened' => $this->top('path')->mapWithKeys(fn (int $total, string $path): array => [$this->pageName($path) => $total]),
            'Where they came from' => $this->top('source'),
            'Device' => $this->top('device'),
        ];
    }

    /**
     * The latest people, newest first, each with the pages they opened.
     *
     * @return Collection<int, array{key: string, device: string, browser: string, source: string|null, last: CarbonImmutable, online: bool, pages: list<string>}>
     */
    #[Computed]
    public function latest(): Collection
    {
        $keys = Visit::query()
            ->where('visited_on', '>=', $this->since())
            ->selectRaw('visitor, max(id) as last_id')
            ->groupBy('visitor')
            ->orderByDesc('last_id')
            ->limit(30)
            ->pluck('visitor');

        $visits = Visit::query()->whereIn('visitor', $keys)->orderBy('id')->get()->groupBy('visitor');

        return $keys->map(function (string $key) use ($visits): array {
            $rows = $visits[$key];
            $last = CarbonImmutable::parse($rows->last()->created_at)->setTimezone(Visit::TIMEZONE);

            return [
                'key' => $key,
                'device' => $rows->last()->device,
                'browser' => $rows->last()->browser,
                'source' => $rows->pluck('source')->filter()->first(),
                'last' => $last,
                'online' => $last->greaterThan(now()->subMinutes(5)),
                'pages' => $rows->pluck('path')->map(fn (string $path): string => $this->pageName($path))->unique()->values()->all(),
            ];
        });
    }

    /**
     * A page address in plain words.
     */
    private function pageName(string $path): string
    {
        return match ($path) {
            '/' => __('Home page'),
            '/work' => __('Our work'),
            '/blog' => __('Blog'),
            '/about' => __('About me'),
            '/book-a-call' => __('Book a call'),
            '/privacy' => __('Privacy policy'),
            default => $path,
        };
    }
}; ?>

<div class="flex flex-col gap-6" wire:poll.30s>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Visitors') }}</flux:heading>
            <flux:text class="mt-1">{{ __('People who open your website. Each person is counted once a day. Your own visits are not counted while you are logged in.') }}</flux:text>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ([1 => __('Today'), 7 => __('7 days'), 30 => __('30 days')] as $value => $label)
                <flux:button size="sm" :variant="$days === $value ? 'primary' : 'outline'" wire:click="show({{ $value }})" wire:key="days-{{ $value }}-{{ $days === $value ? 'on' : 'off' }}">{{ $label }}</flux:button>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            __('On the site now') => $this->stats['online'],
            __('Visitors today') => $this->stats['today'],
            __('Visitors in this period') => $this->stats['visitors'],
            __('Pages opened in this period') => $this->stats['pages'],
        ] as $label => $number)
            <flux:card wire:key="stat-{{ $loop->index }}">
                <flux:text>{{ $label }}</flux:text>
                <flux:heading size="xl" class="mt-2 font-mono">{{ number_format($number) }}</flux:heading>
            </flux:card>
        @endforeach
    </div>

    @if ($this->latest->isEmpty())
        <flux:callout icon="users">{{ __('Nobody yet in this period. Open your website in a private window to test it, then come back here.') }}</flux:callout>
    @else
        @if ($this->daily->count() > 1)
            @php($most = max(1, $this->daily->max()))
            <flux:card>
                <flux:heading size="lg" level="2">{{ __('Visitors each day') }}</flux:heading>
                <div class="mt-4" style="display: flex; align-items: flex-end; gap: 3px; height: 140px;">
                    @foreach ($this->daily as $day => $total)
                        @php($date = \Carbon\CarbonImmutable::parse($day)->format('D j M'))
                        <div wire:key="day-{{ $day }}" title="{{ $date }}: {{ $total }}" style="flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center;">
                            @if ($this->daily->count() <= 7)
                                <span class="text-sm text-zinc-500">{{ $total }}</span>
                            @endif
                            <div class="bg-[#0b7a4b]" style="width: 100%; max-width: 48px; border-radius: 4px 4px 0 0; height: {{ $total === 0 ? 2 : max(4, round($total / $most * 110)) }}px; {{ $total === 0 ? 'opacity: .25;' : '' }}"></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-1 flex items-center justify-between text-sm text-zinc-500">
                    <span>{{ \Carbon\CarbonImmutable::parse($this->daily->keys()->first())->format('D j M') }}</span>
                    <span>{{ __('Today') }}</span>
                </div>
            </flux:card>
        @endif

        <div class="grid gap-4" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
            @foreach ($this->lists as $title => $rows)
                <flux:card wire:key="list-{{ $loop->index }}">
                    <flux:heading size="lg" level="2">{{ __($title) }}</flux:heading>
                    <ul class="mt-2 grid gap-1">
                        @forelse ($rows as $label => $total)
                            <li class="flex items-center justify-between gap-4 text-sm">
                                <span class="min-w-0 truncate" title="{{ $label }}">{{ $label }}</span>
                                <span class="font-mono">{{ number_format($total) }}</span>
                            </li>
                        @empty
                            <li class="text-sm text-zinc-500">{{ __('Everyone came directly so far.') }}</li>
                        @endforelse
                    </ul>
                </flux:card>
            @endforeach
        </div>

        <div>
            <flux:heading size="lg" level="2" class="mb-3">{{ __('Latest visitors') }}</flux:heading>
            <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                @foreach ($this->latest as $person)
                    <div wire:key="person-{{ $person['key'] }}" class="flex items-center justify-between gap-4 p-3">
                        <div class="min-w-0">
                            <div class="font-medium">{{ $person['device'] }} · {{ $person['browser'] }} <span class="text-zinc-500">· {{ $person['source'] ? __('from :site', ['site' => $person['source']]) : __('came directly') }}</span></div>
                            <div class="text-sm text-zinc-500">{{ implode(' → ', $person['pages']) }}</div>
                        </div>
                        <div class="flex-none text-sm text-zinc-500">
                            @if ($person['online'])
                                <flux:badge size="sm" color="green">{{ __('Online now') }}</flux:badge>
                            @else
                                {{ $person['last']->isSameDay(now(\App\Models\Visit::TIMEZONE)) ? $person['last']->format('g:i A') : $person['last']->format('j M, g:i A') }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
