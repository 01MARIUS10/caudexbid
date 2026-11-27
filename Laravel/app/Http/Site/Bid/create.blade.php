{{--
    « Clic sur Enchérir » (3.jpeg) : écran d'enchère d'un lot.
    - Photo 1 en grand (agrandissable), vignettes ; numéro de lot + nom ; prix actuel.
    - Montant de l'enchère : flèches ˄ ˅ par pas d'enchère, supérieur au prix actuel ; bouton « Valider ».
    - (Pas d'enchère), prix d'achat immédiat.
    - ☐ Proxy bid → plafond.  ☐ Achat immédiat → confirmation, puis SOLD à la place du prix actuel.
    - Lot SOLD : plus rien d'autre que le numéro de produit.
    Aucun calcul ici : tout est préparé par ProductBidFormViewModel ($product). Prix formatés par @money.
--}}
@php($p = $product)

<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" :title="__('bid.title').' · '.$p['titre']">
    <a href="{{ route('site.product.show', $p['id']) }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-stone-500 transition hover:text-stone-900">
        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        {{ __('bid.back') }}
    </a>

    @if (session('success'))
        <p role="status" class="mb-6 flex items-start gap-2 rounded-xl bg-brand-50 px-4 py-3 text-sm font-medium text-brand-900 ring-1 ring-brand-100">
            <svg viewBox="0 0 24 24" class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            {{ session('success') }}
        </p>
    @endif

    @if ($p['est_vendu'])
        <x-site.product-sold :product="$p" />
    @else
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-10 xl:gap-14">

            <x-site.product-gallery :medias="$p['medias']" :plusieurs="$p['plusieurs_medias']" :nom="$p['nom']" />

            <section class="min-w-0 space-y-6">
                <header>
                    <p class="mb-2 text-xs font-semibold tracking-[0.2em] text-brand-700 uppercase tabular-nums">{{ $p['lot'] }}</p>
                    <h1 class="font-display text-3xl leading-tight tracking-tight text-stone-900 md:text-4xl">{{ $p['nom'] }}</h1>
                </header>

                @if ($errors->any())
                    <div role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
                        <p class="font-medium">{{ __('bid.errors_title') }}</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-900/5">
                    {{-- Prix actuel (publié dans les 48 h avant clôture) + temps restant. --}}
                    <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-stone-100 px-5 py-4">
                        @if ($p['prix_visible'])
                            <div>
                                <p class="text-xs font-medium tracking-wide text-stone-500 uppercase">{{ __('member.card.current_price') }}</p>
                                <p class="mt-1 text-3xl font-semibold text-stone-900 tabular-nums">@money($p['prix_actuel'] ?? null)</p>
                                @if ($p['sans_enchere'])
                                    <p class="mt-0.5 text-xs text-stone-500">{{ __('product.no_bids') }}</p>
                                @endif
                            </div>
                        @else
                            <div class="flex max-w-sm items-start gap-2.5 text-sm text-stone-600">
                                <svg viewBox="0 0 24 24" class="mt-0.5 size-5 shrink-0 text-brand-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <p>{{ $p['prix_masque_texte'] }}</p>
                            </div>
                        @endif
                        <div class="text-sm text-stone-500 sm:text-right">
                            <p class="text-xs font-medium tracking-wide uppercase">{{ __('product.remaining') }}</p>
                            <p class="mt-1 text-lg font-semibold text-stone-900 tabular-nums"
                               @unless ($p['est_termine']) data-countdown="{{ $p['cloture_le'] }}" data-countdown-end="{{ __('member.card.ended') }}" @endunless>{{ $p['temps_restant_texte'] }}</p>
                        </div>
                    </div>

                    {{-- Enchère : montant ˄ ˅ + Valider, Proxy bid + plafond. --}}
                    <form method="POST" action="{{ route('site.product.bid.store', $p['id']) }}" class="space-y-5 px-5 py-5" data-bid-form>
                        @csrf

                        @if ($p['est_meilleur_encherisseur'] ?? false)
                            <p class="flex items-start gap-2 rounded-lg bg-brand-50 px-3 py-2 text-sm text-brand-900 ring-1 ring-brand-100">
                                <svg viewBox="0 0 24 24" class="mt-0.5 size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                <span><strong class="font-semibold">{{ __('product.top_bidder') }}</strong> — {{ __('bid.top_bidder_hint') }}</span>
                            </p>
                        @endif

                        <div>
                            <label for="montant" class="label">{{ __('bid.amount') }}</label>
                            <div class="flex items-stretch gap-2">
                                <x-site.stepper id="montant" name="montant" :value="old('montant', $p['montant_initial'])"
                                                :min="$p['montant_min']" :step="$p['pas']" :readonly="! $p['montant_modifiable']" class="flex-1" />
                                <button type="submit" class="btn shrink-0 px-6 text-base">
                                    {{ $p['montant_modifiable'] ? __('bid.confirm') : __('bid.raise_limit') }}
                                </button>
                            </div>
                            <p class="mt-1.5 flex flex-wrap gap-x-3 text-sm text-stone-500 tabular-nums">
                                <span>{{ $p['pas_texte'] }}</span>
                                @if ($p['montant_min_texte'])
                                    <span>{{ $p['montant_min_texte'] }}</span>
                                @endif
                            </p>
                        </div>

                        @isset($p['prix_achat_immediat'])
                            <p class="flex items-baseline justify-between gap-3 border-t border-stone-100 pt-4 text-sm">
                                <span class="text-stone-500">{{ __('product.buy_now') }}</span>
                                <strong class="text-lg font-semibold text-stone-900 tabular-nums">@money($p['prix_achat_immediat'])</strong>
                            </p>
                        @endisset

                        <div class="space-y-3 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200/70">
                            <label class="flex cursor-pointer items-start gap-3">
                                @if ($p['proxy_force'])
                                    <input type="hidden" name="proxy" value="1">
                                @endif
                                <input type="checkbox" name="proxy" value="1" data-proxy-toggle
                                       @checked(old('proxy', $p['proxy_coche'])) @disabled($p['proxy_force'])
                                       class="mt-0.5 size-4 rounded border-stone-300 accent-brand-600">
                                <span>
                                    <span class="block text-sm font-medium text-stone-900">Proxy bid</span>
                                    <span class="block text-sm text-stone-500">{{ __('bid.proxy_hint') }}</span>
                                </span>
                            </label>
                            <div data-proxy-fields @class(['pl-7', 'hidden' => ! old('proxy', $p['proxy_coche'])])>
                                <label for="plafond" class="label">{{ __('bid.proxy_limit') }}</label>
                                <x-site.stepper id="plafond" name="plafond" :value="old('plafond', $p['plafond_initial'])"
                                                :min="$p['montant_min']" :step="$p['pas']" :disabled="! old('proxy', $p['proxy_coche'])" />
                            </div>
                        </div>
                    </form>

                    {{-- Achat immédiat : case à cocher → confirmation → SOLD. --}}
                    @if ($p['peut_acheter'])
                        <form method="POST" action="{{ route('site.product.buy', $p['id']) }}" class="border-t border-stone-100 px-5 py-4" data-buy-form>
                            @csrf
                            <input type="hidden" name="confirmation" value="1">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="checkbox" data-buy-toggle class="size-4 rounded border-stone-300 accent-brand-600">
                                <span class="text-sm font-medium text-stone-900">{{ __('bid.buy_now') }}</span>
                                <strong class="ml-auto text-sm text-stone-900 tabular-nums">@money($p['prix_achat_immediat'])</strong>
                            </label>

                            <dialog data-buy-dialog class="m-auto w-[min(28rem,calc(100%-2rem))] rounded-2xl bg-white p-0 shadow-xl backdrop:bg-stone-950/50">
                                <div class="space-y-3 px-6 pt-6 pb-2">
                                    <h2 class="font-display text-xl text-stone-900">{{ __('bid.buy_confirm_title') }}</h2>
                                    <p class="text-sm leading-relaxed text-stone-600">{{ $p['achat_confirmation_texte'] }}</p>
                                </div>
                                <div class="flex justify-end gap-2 px-6 py-4">
                                    <button type="button" class="btn-secondary" data-buy-cancel>{{ __('bid.cancel') }}</button>
                                    <button type="submit" class="btn-danger">{{ __('bid.buy_confirm_yes') }}</button>
                                </div>
                            </dialog>
                        </form>
                    @endif
                </div>
            </section>
        </div>

        <x-slot:scripts>
            <script>
                (() => {
                    // Flèches ˄ ˅ : un pas d'enchère vers le haut ou le bas (min = prochaine enchère minimale).
                    document.querySelectorAll('[data-stepper]').forEach((box) => {
                        const input = box.querySelector('input');
                        box.querySelectorAll('[data-step]').forEach((b) => b.addEventListener('click', () => {
                            if (input.readOnly) return;
                            try { +b.dataset.step > 0 ? input.stepUp() : input.stepDown(); } catch (e) { /* champ vide */ }
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                        }));
                    });

                    // Proxy bid : le plafond n'apparaît (et n'est envoyé) que si la case est cochée.
                    const toggle = document.querySelector('[data-proxy-toggle]');
                    const fields = document.querySelector('[data-proxy-fields]');
                    const sync = () => {
                        fields.classList.toggle('hidden', !toggle.checked);
                        fields.querySelectorAll('input, button').forEach((el) => { el.disabled = !toggle.checked; });
                        fields.querySelector('input').required = toggle.checked;
                    };
                    toggle?.addEventListener('change', sync);
                    if (toggle) sync();

                    // Achat immédiat : la case ouvre la confirmation ; « Annuler » la décoche.
                    const buy = document.querySelector('[data-buy-form]');
                    if (!buy) return;
                    const box = buy.querySelector('[data-buy-toggle]');
                    const dialog = buy.querySelector('[data-buy-dialog]');
                    box.addEventListener('change', () => box.checked && dialog.showModal());
                    buy.querySelector('[data-buy-cancel]').addEventListener('click', () => dialog.close());
                    dialog.addEventListener('close', () => { box.checked = false; });
                })();
            </script>
        </x-slot:scripts>
    @endif
</x-site.member-layout>
