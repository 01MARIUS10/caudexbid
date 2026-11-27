<x-bo.layout title="Sessions des enchères">
    <div class="grid gap-5 lg:grid-cols-3">
        <x-bo.card title="Liste des sessions" class="lg:col-span-2">
            <table class="table">
                <thead><tr><th>Titre</th><th>Début (KST)</th><th>Clôture (KST)</th><th>Statut</th><th class="text-right">Lots</th><th class="text-right"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @forelse ($sessions->toArray() as $s)
                    <tr>
                        <td class="font-medium">{{ $s['titre'] }}</td>
                        <td>@kst($s['debut_le'])</td>
                        <td>
                            @kst($s['cloture_le'])
                            @if ($s['creneau_invalide'])
                                <span class="mt-0.5 block text-xs font-medium text-red-600">Avant le début : aucune enchère possible</span>
                            @endif
                        </td>
                        <td><x-bo.status :status="$s['statut']" /></td>
                        <td class="text-right"><a class="link" href="{{ route('bo.products.index', ['session' => $s['id']]) }}">{{ $s['products_count'] }}</a></td>
                        <td class="text-right">
                            @if ($s['creneau_modifiable'])
                                <button type="button" class="btn-secondary px-2.5 py-1 text-xs whitespace-nowrap" data-edit-schedule="{{ $s['id'] }}">
                                    <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                                    Modifier le créneau
                                </button>

                                {{-- Modification du créneau (début et clôture) ; les lots en vente de la session suivent. --}}
                                @php($mine = old('session_edit') == $s['id'])
                                <dialog id="schedule-{{ $s['id'] }}" class="m-auto w-[min(30rem,calc(100%-2rem))] rounded-xl bg-white p-0 text-left shadow-xl backdrop:bg-stone-950/40">
                                    <form method="POST" action="{{ route('bo.sessions.schedule', $s['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="session_edit" value="{{ $s['id'] }}">
                                        <header class="border-b border-stone-100 px-5 py-4">
                                            <h2 class="text-sm font-semibold text-stone-900">Modifier le créneau</h2>
                                            <p class="text-xs text-stone-500">{{ $s['titre'] }}</p>
                                        </header>
                                        <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                                            <div>
                                                <label for="nouveau_debut_le-{{ $s['id'] }}" class="label">Début (heure KST) *</label>
                                                @if ($s['debut_modifiable'])
                                                    <input id="nouveau_debut_le-{{ $s['id'] }}" name="nouveau_debut_le" type="datetime-local" required class="input"
                                                           value="{{ $mine ? old('nouveau_debut_le') : $s['debut_le_saisie'] }}">
                                                @else
                                                    {{-- Session commencée : le début ne bouge plus (envoyé tel quel). --}}
                                                    <input type="hidden" name="nouveau_debut_le" value="{{ $s['debut_le_saisie'] }}">
                                                    <input id="nouveau_debut_le-{{ $s['id'] }}" type="datetime-local" disabled class="input bg-stone-50 text-stone-500" value="{{ $s['debut_le_saisie'] }}">
                                                @endif
                                            </div>
                                            <div>
                                                <label for="nouvelle_cloture_le-{{ $s['id'] }}" class="label">Clôture (heure KST) *</label>
                                                <input id="nouvelle_cloture_le-{{ $s['id'] }}" name="nouvelle_cloture_le" type="datetime-local" required class="input"
                                                       value="{{ $mine ? old('nouvelle_cloture_le') : $s['cloture_le_saisie'] }}">
                                            </div>
                                            <p class="text-xs text-stone-500 sm:col-span-2">
                                                @if ($s['debut_modifiable'])
                                                    Un début mis à maintenant (ou avant) ouvre la session tout de suite.
                                                @else
                                                    La session a commencé : seule la clôture peut encore changer.
                                                @endif
                                                Clôture dans le futur, après le début · durée conseillée {{ config('caudexbid.auction_min_days') }} à {{ config('caudexbid.auction_max_days') }} jours, clôture le dimanche 20h-22h KST.
                                            </p>
                                            @if ($s['lots_en_vente'])
                                                <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200 sm:col-span-2">
                                                    Les {{ $s['lots_en_vente'] }} lot(s) encore en vente prendront ce créneau
                                                    (les prolongations soft close déjà obtenues sont conservées).
                                                </p>
                                            @endif
                                        </div>
                                        <footer class="flex justify-end gap-2 border-t border-stone-100 px-5 py-3">
                                            <button type="button" class="btn-secondary" data-close-dialog>Annuler</button>
                                            <button class="btn">Enregistrer</button>
                                        </footer>
                                    </form>
                                </dialog>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-stone-500">Aucune session.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-bo.card>

        <x-bo.card title="Nouvelle session" subtitle="Durée 3 à 5 jours · clôture conseillée le dimanche 20h-22h KST">
            <form method="POST" action="{{ route('bo.sessions.store') }}" class="space-y-4">
                @csrf
                <x-bo.field name="titre" label="Titre" placeholder="Session décembre 2026" />
                <x-bo.field name="debut_le" label="Début (heure KST) *" type="datetime-local" required />
                <x-bo.field name="cloture_le" label="Clôture (heure KST) *" type="datetime-local" required />
                <button class="btn">Créer la session</button>
            </form>
        </x-bo.card>
    </div>

    <script>
        (() => {
            document.querySelectorAll('[data-edit-schedule]').forEach((b) => b.addEventListener('click', () => {
                document.getElementById('schedule-' + b.dataset.editSchedule).showModal();
            }));
            document.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => b.closest('dialog').close()));
            // Après une erreur : la fenêtre de la session concernée se rouvre avec les dates saisies.
            @if (old('session_edit'))
                document.getElementById('schedule-{{ (int) old('session_edit') }}')?.showModal();
            @endif
        })();
    </script>
</x-bo.layout>
