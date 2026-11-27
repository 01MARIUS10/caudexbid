{{--
    « Écrire un message ». Seuls les destinataires autorisés sont proposés (G et M : les premium ; P et A : tous),
    le serveur vérifie de nouveau à l'envoi (SendMessageValidation). Objet : choix proposé au membre général seulement
    (message, demande de statut de membre régulier, enregistrement).
    Données : MessageFormViewModel ($form).
--}}
@php($f = $form)
<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" active="outbox" :title="__('message.compose')">
    <a href="{{ route('site.messages.inbox') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-stone-500 transition hover:text-stone-900">
        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        {{ __('message.back') }}
    </a>

    <h1 class="mb-6 font-display text-3xl leading-tight tracking-tight text-stone-900 md:mb-8 md:text-4xl">{{ __('message.compose') }}</h1>

    @if ($errors->any())
        <div role="alert" class="mb-6 max-w-3xl rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
            <p class="font-medium">{{ __('message.errors_title') }}</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($f['aucun_destinataire'])
        <p class="max-w-3xl rounded-xl bg-stone-100 px-4 py-3 text-sm text-stone-600">{{ __('message.no_recipient') }}</p>
    @else
        <form method="POST" action="{{ route('site.messages.store') }}" class="max-w-3xl space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-900/5 md:p-6">
            @csrf
            <div>
                <label for="destinataire_id" class="label">{{ __('message.recipient') }}</label>
                <select id="destinataire_id" name="destinataire_id" required class="input">
                    <option value="">{{ __('message.choose_recipient') }}</option>
                    @foreach ($f['groupes'] as $groupe)
                        <optgroup label="{{ $groupe['label'] }}">
                            @foreach ($groupe['membres'] as $membre)
                                <option value="{{ $membre['id'] }}" @selected((int) old('destinataire_id', $f['destinataire_id']) === $membre['id'])>{{ $membre['identifiant'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-stone-500">{{ $f['aide_destinataire'] }}</p>
            </div>

            @if ($f['plusieurs_types'])
                <div>
                    <label for="type" class="label">{{ __('message.type') }}</label>
                    <select id="type" name="type" class="input">
                        @foreach ($f['types'] as $type)
                            <option value="{{ $type['value'] }}" @selected(old('type', $f['type']) === $type['value'])>{{ $type['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <input type="hidden" name="type" value="{{ $f['type'] }}">
            @endif

            <div>
                <label for="memo" class="label">{{ __('message.memo') }}</label>
                <textarea id="memo" name="memo" rows="8" required maxlength="5000" class="input" placeholder="{{ __('message.memo_placeholder') }}">{{ old('memo') }}</textarea>
            </div>

            <div class="flex justify-end">
                <button class="btn px-6">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                    {{ __('message.send') }}
                </button>
            </div>
        </form>
    @endif
</x-site.member-layout>
