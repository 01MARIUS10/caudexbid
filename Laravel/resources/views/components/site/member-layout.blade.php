@props(['user', 'ticker', 'premiums', 'title', 'active' => 'current_bids'])
{{--
    Gabarit des écrans membre : colonne de gauche (membre, menu, langue), bandeau défilant,
    contenu ($slot), pied de page avec la liste des membres premium (« Envoyer un message »).
    Données : App\Http\Site\_Shared\MemberShell::data(). Slot nommé « scripts » : scripts propres à l'écran.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>caudexbid · {{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500&display=swap">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased">
    @php
        // Menu membre (cahier des charges, « après connexion »). '#' = écran pas encore codé.
        // « Modification des informations personnelles » : la carte du membre (identifiant + grade) au-dessus du menu.
        $menu = [
            ['key' => 'current_bids', 'href' => route('site.home'),
             'icon' => '<path d="m14.5 12.5-8 8a2.12 2.12 0 1 1-3-3l8-8"/><path d="m16 16 6-6"/><path d="m8 8 6-6"/><path d="m9 7 8 8"/><path d="m21 11-8-8"/>'],
            ['key' => 'unsettled', 'href' => '#',
             'icon' => '<path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
            ['key' => 'inbox', 'href' => route('site.messages.inbox'), 'badge' => $user['unread'],
             'icon' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>'],
            ['key' => 'outbox', 'href' => route('site.messages.outbox'),
             'icon' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>'],
        ];
        // Changement de grade (G <-> M) : dans le back office premium (Membres), plus dans ce menu.
    @endphp

    <div class="mx-auto flex min-h-screen max-w-[1440px] flex-col md:flex-row">

        {{-- Colonne de gauche : membre (identifiant + grade), menu, langue. --}}
        <aside class="z-10 shrink-0 border-b border-stone-200 bg-white md:sticky md:top-0 md:h-screen md:w-64 md:overflow-y-auto md:border-r md:border-b-0">
            <div class="flex h-full flex-col gap-4 px-5 py-4 md:gap-8 md:px-5 md:py-9">
                <div class="flex items-center justify-between gap-4 md:px-2">
                    <x-site.brand />
                    <form method="POST" action="{{ route('site.logout') }}" class="md:hidden">
                        @csrf
                        <button class="rounded-lg px-2.5 py-1.5 text-sm text-stone-500 hover:bg-stone-100 hover:text-stone-900">{{ __('home.logout') }}</button>
                    </form>
                </div>

                {{-- Carte du membre : ouvre « Modification des informations personnelles ». --}}
                @php($onProfile = $active === 'profile')
                <a href="{{ route('site.profile.edit') }}" title="{{ __('profile.open') }}" @if ($onProfile) aria-current="page" @endif
                   @class([
                       'group flex items-center gap-3 rounded-xl px-3 py-2.5 ring-1 transition',
                       'bg-brand-50 ring-brand-100' => $onProfile,
                       'bg-stone-50 ring-stone-200/70 hover:bg-white hover:ring-brand-600/40' => ! $onProfile,
                   ])>
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-900 uppercase">{{ mb_substr($user['identifiant'], 0, 1) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1.5">
                            <span class="truncate font-semibold text-stone-900">{{ $user['identifiant'] }}</span>
                            <x-site.grade :code="$user['grade']" />
                        </span>
                        <span class="block text-xs text-stone-500">{{ __('member.grades.'.$user['grade']) }}</span>
                    </span>
                    {{-- Crayon : indique que la carte mène à la modification du profil. --}}
                    <svg viewBox="0 0 24 24" @class(['size-4 shrink-0 transition', 'text-brand-700' => $onProfile, 'text-stone-400 group-hover:text-brand-700' => ! $onProfile]) fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    <span class="sr-only">{{ __('profile.open') }}</span>
                </a>

                <nav aria-label="{{ __('home.account') }}" class="-mx-5 overflow-x-auto px-5 md:mx-0 md:overflow-visible md:px-0">
                    <ul class="flex gap-1.5 md:flex-col md:gap-0.5">
                        @foreach ($menu as $item)
                            @php($isActive = $item['key'] === $active)
                            <li class="shrink-0">
                                <a href="{{ $item['href'] }}" @if ($isActive) aria-current="page" @endif
                                   @class([
                                       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm leading-snug whitespace-nowrap transition md:whitespace-normal',
                                       'bg-brand-50 font-semibold text-brand-900 ring-1 ring-brand-100' => $isActive,
                                       'text-stone-600 hover:bg-stone-100 hover:text-stone-900' => ! $isActive,
                                   ])>
                                    <svg viewBox="0 0 24 24" class="size-4 shrink-0 opacity-80" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                                    <span class="flex-1">{{ __('member.nav.'.$item['key']) }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="rounded-full bg-brand-600 px-1.5 py-0.5 text-[11px] leading-none font-semibold text-white tabular-nums">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <div class="hidden space-y-1 md:mt-auto md:block">
                    @if ($user['backoffice_url'])
                        <a href="{{ $user['backoffice_url'] }}" class="btn-secondary w-full justify-center">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                            {{ __('home.backoffice') }}
                        </a>
                    @endif
                    <form method="POST" action="{{ route('site.logout') }}">
                        @csrf
                        <button class="flex w-full items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm text-stone-500 transition hover:bg-stone-100 hover:text-stone-900">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                            {{ __('home.logout') }}
                        </button>
                    </form>
                </div>

                <x-site.locale-switch class="hidden md:block" />
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <x-site.ticker :ticker="$ticker" />

            <main class="flex-1 px-5 py-8 md:px-10 md:py-10">
                {{ $slot }}
            </main>

            <x-site.footer>
                {{-- Envoyer un message (demande de membre régulier, inscription…) : liste des membres premium. --}}
                <section aria-labelledby="premium-list">
                    <h2 id="premium-list" class="flex items-center gap-2 text-sm font-medium text-stone-900">
                        <svg viewBox="0 0 24 24" class="size-4 text-brand-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        {{ __('member.send_message') }}
                    </h2>
                    <p class="mt-1 text-sm text-stone-500">{{ __('member.send_message_hint') }}</p>
                    @if ($premiums->isEmpty())
                        <p class="mt-3 text-sm text-stone-400">{{ __('member.no_premium') }}</p>
                    @else
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($premiums as $premium)
                                <li>
                                    {{-- Écrire à ce premium (membre général : demande de statut présélectionnée). --}}
                                    <a href="{{ $premium['url'] }}"
                                       class="flex items-center gap-1.5 rounded-full border border-stone-200 bg-white py-1 pr-3 pl-1.5 text-sm text-stone-700 transition hover:border-brand-600 hover:text-brand-900">
                                        <x-site.grade code="P" />
                                        {{ $premium['identifiant'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </x-site.footer>

            {{-- Mobile : back office, langue (la colonne de gauche est réduite). --}}
            <div class="space-y-3 border-t border-stone-200 bg-white px-5 py-5 md:hidden">
                @if ($user['backoffice_url'])
                    <a href="{{ $user['backoffice_url'] }}" class="btn-secondary w-full justify-center">{{ __('home.backoffice') }}</a>
                @endif
                <x-site.locale-switch />
            </div>
        </div>
    </div>

    <x-site.countdown />
    {{ $scripts ?? '' }}
</body>
</html>
