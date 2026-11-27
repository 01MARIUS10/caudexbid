{{--
    Fiche d'un lot (lecture seule). Enchères placées (manuelles et automatiques) sans les plafonds ;
    prix actuel et enchères publiés 48 h avant la clôture. Données : PremiumProductViewModel ($product).
--}}
@php($p = $product->toArray())
<x-bo.layout :title="'Lot '.$p['numero_lot']">
    <div>
        <p class="text-xl font-semibold text-stone-900">{{ $p['nom'] }} <x-bo.status :status="$p['statut']" /></p>
        <p class="text-sm text-stone-500">{{ $p['session'] }} · propriétaire : {{ $p['proprietaire'] }} · catégorie : {{ $p['categorie'] }}@if ($p['plante']) · plante : {{ $p['plante'] }}@endif</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-bo.card title="Enchère">
            <dl class="space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Prix de départ</dt><dd class="tabular-nums">@money($p['prix_depart'])</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Pas d'enchère</dt><dd class="tabular-nums">@money($p['pas_enchere'])</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Prix de vente existant</dt><dd class="tabular-nums">@money($p['prix_vente_existant'])</dd></div>
                @if ($p['prix_publics'])
                    <div class="flex justify-between font-medium"><dt>Prix actuel</dt><dd class="tabular-nums">@money($p['prix_actuel'])</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Auteur</dt><dd>{{ $p['auteur_prix_actuel'] ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Prochaine enchère min.</dt><dd class="tabular-nums">{{ $p['prochaine_enchere_minimale'] }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Enchérisseurs</dt><dd>{{ $p['nb_encherisseurs'] }}</dd></div>
                @else
                    <p class="rounded-lg bg-stone-50 px-3 py-2 text-xs text-stone-500">Prix actuel, enchérisseurs et enchères publiés 48 h avant la clôture.</p>
                @endif
                <div class="flex justify-between"><dt class="text-stone-500">Début</dt><dd>@kst($p['debut_enchere_le'])</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Clôture prévue</dt><dd>@kst($p['cloture_prevue_le'])</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Clôture effective</dt><dd>@kst($p['cloture_effective_le'])</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Prolongations</dt><dd>{{ $p['nb_prolongations'] }} / {{ config('caudexbid.soft_close.max_extensions') }}</dd></div>
            </dl>
        </x-bo.card>

        <x-bo.card title="Achat immédiat">
            @if ($p['achat'])
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Prix</dt><dd class="tabular-nums font-medium">@money($p['achat']['prix'])</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Acheteur</dt><dd>{{ $p['achat']['acheteur'] ?? 'pas encore acheté' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">Acheté le</dt><dd>@kst($p['achat']['achete_le'])</dd></div>
                </dl>
            @else
                <p class="text-sm text-stone-500">Ce lot ne propose pas d'achat immédiat.</p>
            @endif
        </x-bo.card>

        <x-bo.card title="Adjudication">
            @if ($winner)
                <dl class="space-y-1.5 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">Adjudicataire</dt><dd><a class="link" href="{{ route('bo.premium.members.show', $winner['id']) }}">{{ $winner['identifiant'] }}</a></dd></div>
                    <div class="flex justify-between font-medium"><dt>Prix d'adjudication</dt><dd class="tabular-nums">@money($p['prix_adjudication'])</dd></div>
                    @if ($shares)
                        <div class="mt-2 border-t border-stone-100 pt-2 text-xs tracking-wide text-stone-500 uppercase">Répartition de la différence</div>
                        <div class="flex justify-between"><dt class="text-stone-500">Propriétaire (30 %)</dt><dd class="tabular-nums">@money($shares['proprietaire'])</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-500">Membre premium (30 %)</dt><dd class="tabular-nums">@money($shares['premium'])</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-500">Exploitant (40 %)</dt><dd class="tabular-nums">@money($shares['exploitant'])</dd></div>
                    @endif
                </dl>
            @else
                <p class="text-sm text-stone-500">Pas encore adjugé.</p>
            @endif
        </x-bo.card>
    </div>

    <x-bo.card title="Descriptions">
        <div class="grid gap-4 text-sm md:grid-cols-4">
            <div><p class="label">Description 1</p>{{ $p['description_1'] ?? '—' }}</div>
            <div><p class="label">Description 2</p>{{ $p['description_2'] ?? '—' }}</div>
            <div><p class="label">Description 3</p>{{ $p['description_3'] ?? '—' }}</div>
            <div><p class="label">Tailles (cm)</p>Ø {{ $p['taille_diametre'] ?? '—' }} · circ. {{ $p['taille_circonference'] ?? '—' }} · h. {{ $p['taille_hauteur'] ?? '—' }}</div>
        </div>
    </x-bo.card>

    <x-bo.card title="Photos et vidéo">
        @if (empty($p['medias']))
            <p class="text-sm text-stone-500">Aucun média.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($p['medias'] as $m)
                    <figure class="rounded-lg border border-stone-200 p-2">
                        @if ($m['type'] === 'video')
                            <video src="{{ $m['url'] }}" controls class="aspect-square w-full rounded-md bg-black object-cover"></video>
                            <figcaption class="mt-1 text-xs text-stone-500">Vidéo · {{ $m['duree_secondes'] }} s</figcaption>
                        @else
                            <img src="{{ $m['url'] }}" alt="" class="aspect-square w-full rounded-md object-cover">
                            <figcaption class="mt-1 text-xs text-stone-500">Photo {{ $m['position'] }} · {{ $m['vue'] }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        @endif
    </x-bo.card>

    <x-bo.card title="Historique des enchères" subtitle="Enchères manuelles et automatiques ; les plafonds restent confidentiels">
        @if (! $p['prix_publics'])
            <p class="text-sm text-stone-500">Publié 48 h avant la clôture.</p>
        @else
            <table class="table">
                <thead><tr><th>Date (KST)</th><th>Membre</th><th>Origine</th><th class="text-right">Montant</th><th>Prolongation</th></tr></thead>
                <tbody>
                @forelse ($bids->toArray() as $b)
                    <tr>
                        <td class="whitespace-nowrap">@kst($b['created_at'])</td>
                        <td><a class="link" href="{{ route('bo.premium.members.show', $b['membre_id']) }}">{{ $b['membre'] }}</a></td>
                        <td><x-bo.status :status="$b['origine']" /></td>
                        <td class="text-right tabular-nums">@money($b['montant'])</td>
                        <td>{{ $b['a_prolonge'] ? '+5 min' : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-stone-500">Aucune enchère.</td></tr>
                @endforelse
                </tbody>
            </table>
        @endif
    </x-bo.card>
</x-bo.layout>
