{{--
    Fiche d'un membre (vue premium). Coordonnées, historique des grades et demandes : filleuls et demandeurs seulement.
    Changement G <-> M proposé si le premium y a droit ($m['nouveau_grade']) ; règles vérifiées à l'enregistrement.
--}}
@php($m = $member)
<x-bo.layout :title="'Membre · '.$m['identifiant']">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-bo.grade :code="$m['grade_code']" class="size-9 text-base" />
            <div>
                <p class="text-lg font-semibold text-stone-900">
                    {{ $m['identifiant'] }}
                    @if ($m['est_filleul'])<span class="ml-1 rounded-full bg-brand-50 px-2 py-0.5 align-middle text-xs font-medium text-brand-900">Votre filleul</span>@endif
                    @if ($m['est_demandeur'])<span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 align-middle text-xs font-medium text-amber-800">Demande reçue</span>@endif
                </p>
                <p class="text-sm text-stone-500">{{ $m['grade_texte'] }} · parrain : {{ $m['parrain'] ?? 'aucun' }} · inscrit le @kst($m['created_at'])</p>
            </div>
        </div>
        <a href="{{ route('site.messages.create', ['a' => $m['id']]) }}" class="btn-secondary">Écrire un message</a>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <x-bo.card title="Grade">
            @if ($m['nouveau_grade'])
                <form method="POST" action="{{ route('bo.premium.members.grade', $m['id']) }}">
                    @csrf
                    <input type="hidden" name="grade_code" value="{{ $m['nouveau_grade'] }}">
                    <button class="btn w-full justify-center">Passer en {{ mb_strtolower($m['nouveau_grade_texte']) }} ({{ $m['nouveau_grade'] }})</button>
                </form>
                <p class="mt-2 text-xs text-stone-500">
                    @if ($m['nouveau_grade'] === 'M' && ! $m['parrain'])Vous deviendrez son parrain.@endif
                    @if ($m['nouveau_grade'] === 'G')Refusé tant qu'il a une adjudication non soldée.@endif
                </p>
            @else
                <p class="text-sm text-stone-500">
                    Vous pouvez passer en membre régulier (M) un membre général qui vous a demandé le statut, et changer
                    entre G et M le grade de vos filleuls.
                </p>
            @endif

            @if ($history !== null)
                <h3 class="mt-5 mb-2 text-xs font-medium tracking-wide text-stone-500 uppercase">Historique</h3>
                <ul class="space-y-1.5 text-sm">
                    @foreach ($history as $h)
                        <li class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2"><x-bo.grade :code="$h['grade_code']" /> {{ $h['grade_nom'] }}</span>
                            <span class="text-xs text-stone-500">@kst($h['created_at']) · {{ $h['edited_by'] ?? 'inscription' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-bo.card>

        <x-bo.card title="Coordonnées" class="lg:col-span-2">
            @if ($m['coordonnees_visibles'])
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-stone-500">Nom</dt><dd>{{ $m['nom'] ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">E-mail</dt><dd class="break-all">{{ $m['email'] }}</dd></div>
                    <div><dt class="text-stone-500">Téléphone</dt><dd>{{ $m['telephone'] ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">Nationalité</dt><dd>{{ $m['nationalite'] ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-stone-500">Adresse de livraison</dt><dd class="whitespace-pre-line">{{ $m['adresse'] ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">Pays</dt><dd>{{ $m['pays'] ?? '—' }}</dd></div>
                </dl>
            @else
                <p class="text-sm text-stone-500">Coordonnées visibles seulement pour vos filleuls et les membres qui vous ont demandé le statut.</p>
            @endif
        </x-bo.card>
    </div>

    @if ($requests)
        <x-bo.card title="Demandes de statut reçues de ce membre">
            <ul class="divide-y divide-stone-100">
                @foreach ($requests as $r)
                    <li class="py-2 text-sm">
                        <p class="text-xs text-stone-500">@kst($r['envoye_le']) · <a class="link" href="{{ route('site.messages.show', $r['id']) }}">ouvrir le message</a></p>
                        <p class="mt-0.5 whitespace-pre-line">{{ $r['memo'] }}</p>
                    </li>
                @endforeach
            </ul>
        </x-bo.card>
    @endif
</x-bo.layout>
