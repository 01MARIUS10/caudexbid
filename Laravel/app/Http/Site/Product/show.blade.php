{{--
    « Clic sur la photo » : détail d'un lot.
    - Photo 1 en grand, agrandissable (plein écran) ; vignettes P1 · P2 · P3 · P4 · V1 pour changer de média.
    - Numéro de lot + nom, descriptions 1 à 3, tailles.
    - Prix actuel, prochaine enchère minimale, nb d'enchérisseurs, achat immédiat : publiés seulement dans les
      48 h avant clôture (clés absentes du tableau sinon — ProductDetailViewModel) ; temps restant toujours affiché.
    - Bouton « Enchérir » : jamais cliquable pour un membre général (peut_encherir).
    - Lot SOLD : numéro de produit + SOLD ; montant seulement pour l'adjudicataire, son parrain et l'admin.
    Aucun calcul ici : tout est préparé par ProductShowViewModel ($product). Prix formatés par @money.
--}}
@php($p = $product)

<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" :title="$p['titre']">
    <a href="{{ route('site.home') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-stone-500 transition hover:text-stone-900">
        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        {{ __('member.nav.current_bids') }}
    </a>

    @if ($p['est_vendu'])
        <x-site.product-sold :product="$p" />
    @else
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-10 xl:gap-14">

            {{-- Médias : vue principale + vignettes + plein écran. --}}
            <x-site.product-gallery :medias="$p['medias']" :plusieurs="$p['plusieurs_medias']" :nom="$p['nom']" />

            {{-- Informations et enchère. --}}
            <section class="min-w-0 space-y-6">
                <header>
                    <p class="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold tracking-[0.2em] text-brand-700 uppercase">
                        <span class="tabular-nums">{{ $p['lot'] }}</span>
                        @if (filled($p['categorie'] ?? null))
                            <span class="text-stone-300" aria-hidden="true">·</span>
                            <span class="text-stone-500">{{ $p['categorie'] }}</span>
                        @endif
                    </p>
                    <h1 class="font-display text-3xl leading-tight tracking-tight text-stone-900 md:text-4xl">{{ $p['nom'] }}</h1>
                </header>

                @if ($p['descriptions'] || $p['tailles'])
                    <div class="space-y-3 text-[15px] leading-relaxed text-stone-700">
                        @foreach ($p['descriptions'] as $d)
                            <p>{!! nl2br(e($d)) !!}</p>
                        @endforeach
                        @if ($p['tailles'])
                            <dl class="flex flex-wrap gap-2 pt-1">
                                @foreach ($p['tailles'] as $taille)
                                    <div class="flex items-baseline gap-1.5 rounded-lg bg-white px-2.5 py-1.5 text-sm ring-1 ring-stone-200">
                                        <dt class="text-stone-500">{{ $taille['label'] }}</dt>
                                        <dd class="font-medium text-stone-900 tabular-nums">{{ $taille['valeur'] }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                @endif

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-900/5">
                    {{-- Temps restant : toujours visible. --}}
                    <div class="flex items-center justify-between gap-4 border-b border-stone-100 px-5 py-4">
                        <div>
                            <p class="text-xs font-medium tracking-wide text-stone-500 uppercase">{{ __('product.remaining') }}</p>
                            <p class="mt-1 text-2xl font-semibold text-stone-900 tabular-nums"
                               @unless ($p['est_termine']) data-countdown="{{ $p['cloture_le'] }}" data-countdown-end="{{ __('member.card.ended') }}" @endunless>{{ $p['temps_restant_texte'] }}</p>
                        </div>
                        <div class="text-right text-sm text-stone-500">
                            <p class="tabular-nums">{{ $p['cloture_texte'] }}</p>
                            @if ($p['prolongations_texte'])
                                <p class="mt-0.5 text-xs text-amber-700">{{ $p['prolongations_texte'] }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($p['prix_visible'])
                        <dl class="grid grid-cols-2 gap-px bg-stone-100">
                            <div class="bg-white px-5 py-4">
                                <dt class="text-xs font-medium tracking-wide text-stone-500 uppercase">{{ __('member.card.current_price') }}</dt>
                                <dd class="mt-1 text-2xl font-semibold text-stone-900 tabular-nums">@money($p['prix_actuel'] ?? null)</dd>
                                @if ($p['sans_enchere'])
                                    <dd class="mt-0.5 text-xs text-stone-500">{{ __('product.no_bids') }}</dd>
                                @endif
                            </div>
                            <div class="bg-white px-5 py-4">
                                <dt class="text-xs font-medium tracking-wide text-stone-500 uppercase">{{ __('product.next_min') }}</dt>
                                <dd class="mt-1 text-2xl font-semibold text-brand-700 tabular-nums">@money($p['prochaine_enchere_minimale'])</dd>
                            </div>
                            <div class="bg-white px-5 py-4">
                                <dt class="text-xs font-medium tracking-wide text-stone-500 uppercase">{{ __('member.card.bidders') }}</dt>
                                <dd class="mt-1 text-lg font-semibold text-stone-900 tabular-nums">{{ $p['nb_encherisseurs'] }}</dd>
                            </div>
                            <div class="bg-white px-5 py-4">
                                <dt class="text-xs font-medium tracking-wide text-stone-500 uppercase">{{ __('product.buy_now') }}</dt>
                                <dd class="mt-1 text-lg font-semibold text-stone-900 tabular-nums">@money($p['prix_achat_immediat'] ?? null)</dd>
                            </div>
                        </dl>
                    @else
                        {{-- Avant les 48 dernières heures : aucun prix (ni dans le HTML). --}}
                        <div class="flex items-start gap-3 bg-stone-50 px-5 py-4 text-sm text-stone-600">
                            <svg viewBox="0 0 24 24" class="mt-0.5 size-5 shrink-0 text-brand-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <p>
                                {{ $p['prix_masque_texte'] }}
                                <span class="mt-1 block font-medium text-stone-900 tabular-nums">{{ $p['prix_publies_texte'] }}</span>
                            </p>
                        </div>
                    @endif

                    {{-- Enchère. --}}
                    <div class="space-y-3 border-t border-stone-100 px-5 py-5">
                        @if ($p['est_meilleur_encherisseur'] ?? false)
                            <p class="flex items-center gap-2 rounded-lg bg-brand-50 px-3 py-2 text-sm font-medium text-brand-900 ring-1 ring-brand-100">
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                {{ __('product.top_bidder') }}
                            </p>
                        @endif
                        @isset($p['mon_plafond'])
                            <p class="text-sm text-stone-600">
                                {{ __('product.my_max') }} <strong class="text-stone-900 tabular-nums">@money($p['mon_plafond']['plafond'])</strong>
                                @unless ($p['mon_plafond']['est_actif'])
                                    <span class="ml-1 text-xs text-stone-400">({{ __('product.inactive') }})</span>
                                @endunless
                            </p>
                        @endisset

                        @if ($p['enchere_bloquee'])
                            <button type="button" disabled aria-describedby="bid-blocked"
                                    class="btn w-full cursor-not-allowed justify-center py-3 text-base">
                                {{ __('product.bid') }}
                            </button>
                            <p id="bid-blocked" class="text-center text-sm text-stone-500">{{ $p['enchere_bloquee'] }}</p>
                        @else
                            <a href="{{ route('site.product.bid', $p['id']) }}" class="btn w-full justify-center py-3 text-base">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14.5 12.5-8 8a2.12 2.12 0 1 1-3-3l8-8"/><path d="m16 16 6-6"/><path d="m8 8 6-6"/><path d="m9 7 8 8"/><path d="m21 11-8-8"/></svg>
                                {{ __('product.bid') }}
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    @endif
</x-site.member-layout>
