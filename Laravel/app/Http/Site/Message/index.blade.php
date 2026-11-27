{{--
    « Messages reçus » / « Messages envoyés » ($box = inbox | outbox).
    Chaque ligne : correspondant + grade, objet (sauf message ordinaire), aperçu, date ; non lu en gras avec un point.
    Données : MessageViewModel ($messages, collection paginée). Aucun calcul ici.
--}}
<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" :active="$box" :title="__('message.'.$box)">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-3 md:mb-8">
        <h1 class="font-display text-3xl leading-tight tracking-tight text-stone-900 md:text-4xl">{{ __('message.'.$box) }}</h1>
        <a href="{{ route('site.messages.create') }}" class="btn">
            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            {{ __('message.compose') }}
        </a>
    </header>

    @if (session('success'))
        <p role="status" class="mb-6 flex items-center gap-2 rounded-xl bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900 ring-1 ring-brand-100">
            <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            {{ session('success') }}
        </p>
    @endif

    {{-- Onglets reçus / envoyés. --}}
    <nav class="mb-4 flex gap-1 border-b border-stone-200" aria-label="{{ __('message.inbox') }} / {{ __('message.outbox') }}">
        @foreach (['inbox' => route('site.messages.inbox'), 'outbox' => route('site.messages.outbox')] as $key => $href)
            <a href="{{ $href }}" @if ($box === $key) aria-current="page" @endif
               @class([
                   '-mb-px border-b-2 px-3 py-2 text-sm transition',
                   'border-brand-600 font-semibold text-brand-900' => $box === $key,
                   'border-transparent text-stone-500 hover:text-stone-900' => $box !== $key,
               ])>{{ __('message.'.$key) }}</a>
        @endforeach
    </nav>

    @if ($messages->count())
        <ul class="divide-y divide-stone-100 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-900/5">
            @foreach ($messages->toArray() as $m)
                <li>
                    <a href="{{ $m['url'] }}" class="flex gap-3 px-4 py-3.5 transition hover:bg-stone-50 md:px-5">
                        <span class="mt-1.5 flex size-2 shrink-0 rounded-full {{ $m['non_lu'] ? 'bg-brand-600' : 'bg-transparent' }}" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-xs text-stone-400">{{ $m['recu'] ? __('message.from') : __('message.to') }}</span>
                                <span @class(['truncate text-sm text-stone-900', 'font-semibold' => $m['non_lu']])>{{ $m['correspondant'] }}</span>
                                @if ($m['correspondant_grade'])
                                    <x-site.grade :code="$m['correspondant_grade']" />
                                @endif
                                @if ($m['type'] !== 'general')
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 ring-1 ring-amber-200">{{ $m['type_texte'] }}</span>
                                @endif
                                @if ($m['non_lu'])
                                    <span class="sr-only">{{ __('message.unread') }}</span>
                                @endif
                            </span>
                            <span @class(['mt-0.5 block truncate text-sm', 'text-stone-900' => $m['non_lu'], 'text-stone-500' => ! $m['non_lu']])>{{ $m['apercu'] }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-stone-400 tabular-nums">{{ $m['envoye_le_texte'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $messages->links() }}</div>
    @else
        <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-stone-300 bg-white/60 px-6 py-16 text-center">
            <svg viewBox="0 0 24 24" class="size-10 text-stone-300" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
            <p class="text-sm text-stone-500">{{ __('message.empty_'.$box) }}</p>
        </div>
    @endif
</x-site.member-layout>
