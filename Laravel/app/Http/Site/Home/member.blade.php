<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" :title="__('member.nav.current_bids')">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-3 md:mb-8">
        <div>
            @if ($session)
                <p class="mb-1.5 text-xs font-semibold tracking-[0.2em] text-brand-700 uppercase">{{ $session }}</p>
            @endif
            <h1 class="font-display text-3xl leading-tight tracking-tight text-stone-900 md:text-4xl">{{ __('member.nav.current_bids') }}</h1>
        </div>
        @if ($products)
            <p class="text-sm text-stone-500">{{ trans_choice('member.lots', count($products), ['n' => count($products)]) }}</p>
        @endif
    </header>

    {{-- Bienvenue après l'inscription (AuthController::register). --}}
    @if (session('registered'))
        <div role="status" class="mb-6 flex items-start gap-3 rounded-xl bg-emerald-50 px-4 py-3.5 text-sm text-emerald-900 ring-1 ring-emerald-200">
            <svg viewBox="0 0 24 24" class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
            <div>
                <p class="font-medium">{{ session('registered') }}</p>
                <p class="mt-0.5 text-emerald-800/80">{{ __('register.welcome_hint') }}</p>
            </div>
        </div>
    @endif

    @if (session('status'))
        <p role="status" class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">{{ session('status') }}</p>
    @elseif (! $detail_visible && $products)
        {{-- Membre général : la fiche des lots est réservée aux membres réguliers et premium. --}}
        <p class="mb-6 flex items-start gap-2.5 rounded-xl bg-brand-50/70 px-4 py-3 text-sm text-brand-900 ring-1 ring-brand-100">
            <svg viewBox="0 0 24 24" class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            {{ __('member.detail_reserved') }}
        </p>
    @endif

    {{-- Photo 1 et résumé de chaque lot ; un clic ouvre l'écran de détail (sauf pour le membre général). --}}
    @if ($products)
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 xl:grid-cols-4">
            {{-- $bubble : rang parmi les cartes à cactus (hors SOLD), pour le petit mot de la bulle. --}}
            @php($bubble = 0)
            @foreach ($products as $product)
                <li class="flex"><x-site.product-card :product="$product" :index="$bubble" :link="$detail_visible" class="w-full" /></li>
                @php($bubble += ($product['etat'] ?? null) === 'SOLD' ? 0 : 1)
            @endforeach
        </ul>
    @else
        <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-stone-300 bg-white/60 px-6 py-16 text-center">
            <svg viewBox="0 0 24 24" class="size-10 text-stone-300" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 21c-1.6-3.6.6-7 5.5-7s7.1 3.4 5.5 7Z"/><path d="M12 14V8"/><path d="M12 10.5c-2-.6-3.4-2.3-3.6-4.5"/><path d="M12 9c1.8-.4 3.2-1.8 3.8-4"/></svg>
            <p class="text-sm text-stone-500">{{ __('member.empty') }}</p>
        </div>
    @endif
</x-site.member-layout>
