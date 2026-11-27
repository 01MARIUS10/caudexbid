{{-- Historique des enchères (lecture seule) : lots dont les prix sont publiés (48 h avant la clôture), sans plafonds. --}}
<x-bo.layout title="Historique des enchères">
    <form class="flex flex-wrap items-end gap-3">
        <x-bo.select name="session" label="Session" :value="request('session')" placeholder="Toutes"
            :options="collect($sessions->toArray())->mapWithKeys(fn ($s) => [$s['id'] => $s['titre']])" />
        {{-- Lots ayant des enchères (de la session choisie) : choisir la session puis filtrer recharge la liste. --}}
        <x-bo.select name="lot" label="Lot" :value="request('lot')" placeholder="Tous" :options="$lots" />
        <x-bo.select name="membre" label="Membre" :value="request('membre')" placeholder="Tous" :options="$members" />
        <button class="btn-secondary">Filtrer</button>
    </form>
    <x-bo.card subtitle="Les enchères d'un lot apparaissent 48 h avant sa clôture ; les plafonds des enchères automatiques restent confidentiels.">
        <table class="table">
            <thead><tr><th>Date (KST)</th><th>Lot</th><th>Plante</th><th>Membre</th><th>Origine</th><th class="text-right">Montant</th><th>Prolongation</th></tr></thead>
            <tbody>
            @forelse ($bids->toArray() as $b)
                <tr>
                    <td class="whitespace-nowrap">@kst($b['created_at'])</td>
                    <td><a class="link" href="{{ route('bo.premium.products.show', $b['produit_id']) }}">{{ $b['numero_lot'] }}</a></td>
                    <td>{{ $b['plante'] }}</td>
                    <td><a class="link" href="{{ route('bo.premium.members.show', $b['membre_id']) }}">{{ $b['membre'] }}</a></td>
                    <td><x-bo.status :status="$b['origine']" /></td>
                    <td class="text-right tabular-nums">@money($b['montant'])</td>
                    <td>{{ $b['a_prolonge'] ? '+5 min' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-stone-500">Aucune enchère publiée.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $bids->links() }}</div>
    </x-bo.card>
</x-bo.layout>
