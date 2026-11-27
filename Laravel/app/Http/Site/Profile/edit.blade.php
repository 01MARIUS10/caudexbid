{{--
    « Modification des informations personnelles » (ouverte en cliquant sur la carte du membre dans le menu).
    Compte en lecture seule (identifiant, e-mail, grade, parrain) puis champs modifiables (UpdateProfilAction).
    Données : ProfileViewModel ($profile).
--}}
@php($p = $profile)
<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" active="profile" :title="__('member.nav.profile')">
    <h1 class="mb-6 font-display text-3xl leading-tight tracking-tight text-stone-900 md:mb-8 md:text-4xl">{{ __('member.nav.profile') }}</h1>

    @if (session('success'))
        <p role="status" class="mb-6 max-w-3xl rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900 ring-1 ring-emerald-200">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 max-w-3xl rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
            <p class="font-medium">{{ __('profile.errors_title') }}</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-3xl space-y-6">
        {{-- Compte : non modifiable ici (le grade et le parrain changent via « Changement de grade »). --}}
        <section aria-labelledby="account" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-900/5 md:p-6">
            <h2 id="account" class="mb-4 text-sm font-semibold text-stone-900">{{ __('profile.account') }}</h2>
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-stone-500">{{ __('profile.identifiant') }}</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">{{ $p['identifiant'] }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('profile.email') }}</dt>
                    <dd class="mt-0.5 font-medium break-all text-stone-900">{{ $p['email'] }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('profile.grade') }}</dt>
                    <dd class="mt-0.5 flex items-center gap-1.5 font-medium text-stone-900"><x-site.grade :code="$p['grade']" /> {{ $p['grade_texte'] }}</dd>
                </div>
                <div>
                    <dt class="text-stone-500">{{ __('profile.sponsor') }}</dt>
                    <dd class="mt-0.5 font-medium text-stone-900">{{ $p['parrain'] ?? __('profile.no_sponsor') }}</dd>
                </div>
            </dl>
            <p class="mt-4 text-xs text-stone-500">{{ __('profile.account_hint') }}</p>
        </section>

        <form method="POST" action="{{ route('site.profile.update') }}" aria-labelledby="personal"
              class="space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-900/5 md:p-6">
            @csrf
            @method('PUT')
            <h2 id="personal" class="text-sm font-semibold text-stone-900">{{ __('profile.personal') }}</h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="nom" class="label">{{ __('profile.nom') }}</label>
                    <input id="nom" name="nom" maxlength="100" autocomplete="name" class="input" value="{{ old('nom', $p['nom']) }}">
                </div>
                <div>
                    <label for="telephone" class="label">{{ __('profile.telephone') }}</label>
                    <input id="telephone" name="telephone" type="tel" required maxlength="30" autocomplete="tel" class="input" value="{{ old('telephone', $p['telephone']) }}">
                </div>
            </div>

            <div>
                <label for="adresse" class="label">{{ __('profile.adresse') }}</label>
                <textarea id="adresse" name="adresse" rows="3" required maxlength="1000" autocomplete="street-address" class="input">{{ old('adresse', $p['adresse']) }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="pays" class="label">{{ __('profile.pays') }}</label>
                    <input id="pays" name="pays" maxlength="100" autocomplete="country-name" class="input" value="{{ old('pays', $p['pays']) }}">
                </div>
                <div>
                    <label for="nationalite" class="label">{{ __('profile.nationalite') }}</label>
                    <select id="nationalite" name="nationalite" required class="input">
                        @foreach ($p['nationalites'] as $n)
                            <option value="{{ $n['value'] }}" @selected(old('nationalite', $p['nationalite']) === $n['value'])>{{ $n['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex justify-end">
                <button class="btn px-6">{{ __('profile.save') }}</button>
            </div>
        </form>
    </div>
</x-site.member-layout>
