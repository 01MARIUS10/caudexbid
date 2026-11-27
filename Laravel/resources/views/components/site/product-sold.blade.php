@props(['product'])
{{--
    Lot SOLD : plus aucune information sauf le numéro de produit, mention SOLD en rouge.
    Le montant n'est présent (clé « montant ») que pour l'adjudicataire, son parrain et l'administrateur.
--}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-3 rounded-2xl bg-white px-6 py-20 text-center shadow-sm ring-1 ring-stone-900/5']) }}>
    <p class="text-sm font-medium text-stone-500 tabular-nums">{{ $product['titre'] }}</p>
    <p class="text-5xl font-extrabold tracking-[0.15em] text-red-600">SOLD</p>
    @isset($product['montant'])
        <p class="text-sm text-stone-600">{{ __('member.card.awarded') }} <strong class="text-stone-900 tabular-nums">@money($product['montant'])</strong></p>
    @endisset
</div>
