{{-- Sessions des enchères (lecture seule). Le nombre de lots ouvre la liste des lots de la session. --}}
<x-bo.layout title="Sessions des enchères">
    <x-bo.card>
        <table class="table">
            <thead><tr><th>Titre</th><th>Début (KST)</th><th>Clôture (KST)</th><th>Statut</th><th class="text-right">Lots</th></tr></thead>
            <tbody>
            @forelse ($sessions->toArray() as $s)
                <tr>
                    <td class="font-medium">{{ $s['titre'] }}</td>
                    <td>@kst($s['debut_le'])</td>
                    <td>@kst($s['cloture_le'])</td>
                    <td><x-bo.status :status="$s['statut']" /></td>
                    <td class="text-right"><a class="link" href="{{ route('bo.premium.products.index', ['session' => $s['id']]) }}">{{ $s['products_count'] }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-stone-500">Aucune session.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-bo.card>
</x-bo.layout>
