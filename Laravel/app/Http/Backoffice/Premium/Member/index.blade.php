{{--
    Liste de tous les membres (vue premium). Recherche sur l'identifiant seulement ; nom affiché pour les filleuls
    et demandeurs seulement. Données : PremiumMemberViewModel ($members).
--}}
<x-bo.layout title="Liste des membres">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form class="flex flex-wrap items-end gap-3">
            <x-bo.field name="q" label="Recherche" :value="request('q')" placeholder="Identifiant" />
            <x-bo.select name="grade" label="Grade" :value="request('grade')" placeholder="Tous"
                :options="['A' => 'A · administrateur', 'P' => 'P · premium', 'M' => 'M · régulier', 'G' => 'G · général']" />
            <x-bo.select name="lien" label="Membres" :value="request('lien')" placeholder="Tous"
                :options="['filleuls' => 'Mes filleuls', 'demandes' => 'Demandes de statut reçues']" />
            <button class="btn-secondary">Filtrer</button>
        </form>
        <a href="{{ route('bo.premium.members.create') }}" class="btn">Nouveau membre</a>
    </div>

    <x-bo.card>
        <table class="table">
            <thead><tr><th>Grade</th><th>Identifiant</th><th>Nom</th><th>Parrain</th><th>Lien avec vous</th><th>Inscrit le</th></tr></thead>
            <tbody>
            @forelse ($members->toArray() as $m)
                <tr>
                    <td><x-bo.grade :code="$m['grade_code']" /></td>
                    <td><a class="link" href="{{ route('bo.premium.members.show', $m['id']) }}">{{ $m['identifiant'] }}</a></td>
                    <td>{{ $m['nom'] ?? '' }}</td>
                    <td>{{ $m['parrain'] ?? '—' }}</td>
                    <td class="space-x-1 whitespace-nowrap">
                        @if ($m['est_filleul'])<span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-900">Filleul</span>@endif
                        @if ($m['est_demandeur'])<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Demande reçue</span>@endif
                    </td>
                    <td class="whitespace-nowrap">@kst($m['created_at'])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-stone-500">Aucun membre.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $members->links() }}</div>
    </x-bo.card>
</x-bo.layout>
