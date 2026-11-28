{{--
    Inscription d'un visiteur (/inscription) : crée un compte de grade G (RegisterAction).
    Champs : identifiant*, e-mail*, mot de passe* (+ confirmation), coordonnées (téléphone*, adresse*, nom, pays),
    nationalité*, identifiant du parrain* (membre premium).
    Mise en page : panneau de présentation (« comment ça marche ») + formulaire en trois étapes.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>caudexbid · {{ __('register.title') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500&display=swap">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-stone-50 font-sans text-stone-800 antialiased">
<div class="mx-auto flex min-h-screen max-w-[1440px] flex-col lg:flex-row">

    {{-- Panneau de présentation --}}
    <aside class="relative overflow-hidden bg-brand-900 text-brand-50 lg:sticky lg:top-0 lg:h-screen lg:w-[42%] lg:shrink-0">
        {{-- Motif végétal discret --}}
        <svg class="pointer-events-none absolute -right-24 -bottom-24 size-[28rem] text-brand-700/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6.5 21c-1.6-3.6.6-7 5.5-7s7.1 3.4 5.5 7Z"/><path d="M12 14V8"/><path d="M12 10.5c-2-.6-3.4-2.3-3.6-4.5"/><path d="M12 9c1.8-.4 3.2-1.8 3.8-4"/>
        </svg>

        <div class="relative flex h-full flex-col gap-8 px-5 py-6 md:px-10 lg:px-12 lg:py-10">
            <div class="flex items-center justify-between gap-4">
                <a href="{{ route('site.home') }}" class="group flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-900 transition group-hover:bg-white">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 21c-1.6-3.6.6-7 5.5-7s7.1 3.4 5.5 7Z"/><path d="M12 14V8"/><path d="M12 10.5c-2-.6-3.4-2.3-3.6-4.5"/><path d="M12 9c1.8-.4 3.2-1.8 3.8-4"/></svg>
                    </span>
                    <span class="font-display text-xl tracking-tight text-white">caudexbid</span>
                </a>
                <a href="{{ route('site.home') }}" class="text-sm text-brand-100/80 transition hover:text-white lg:hidden">← {{ __('register.back_home') }}</a>
            </div>

            <div class="lg:mt-auto">
                <p class="mb-3 text-xs font-semibold tracking-[0.2em] text-brand-100/70 uppercase">{{ __('register.eyebrow') }}</p>
                <h1 class="font-display text-3xl leading-tight tracking-tight text-white md:text-4xl lg:text-5xl">{{ __('register.heading') }}</h1>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-brand-100/80">{{ __('register.intro') }}</p>
            </div>

            {{-- Parcours du membre : G → M → enchères --}}
            <ol class="hidden space-y-5 md:block lg:mb-auto">
                @foreach (['step1', 'step2', 'step3'] as $i => $step)
                    <li class="flex gap-4">
                        <span @class([
                            'flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                            'bg-white text-brand-900' => $i === 0,
                            'ring-1 ring-brand-100/40 text-brand-100' => $i !== 0,
                        ])>{{ $i + 1 }}</span>
                        <div>
                            <p class="font-medium text-white">{{ __("register.how.{$step}_title") }}</p>
                            <p class="mt-0.5 text-sm leading-relaxed text-brand-100/70">{{ __("register.how.{$step}_text") }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <p class="hidden text-xs text-brand-100/60 lg:block">© {{ now()->year }} {{ config('caudexbid.exploitant.site') }}</p>
        </div>
    </aside>

    {{-- Formulaire --}}
    <main class="flex flex-1 flex-col px-5 py-8 md:px-10 md:py-12 lg:px-16">
        <div class="mb-8 hidden items-center justify-between gap-4 lg:flex">
            <a href="{{ route('site.home') }}" class="text-sm text-stone-500 transition hover:text-stone-900">← {{ __('register.back_home') }}</a>
            <p class="text-sm text-stone-500">{{ __('register.have_account') }} <a href="{{ route('site.login') }}" class="link">{{ __('home.login') }}</a></p>
        </div>

        <div class="mx-auto w-full max-w-xl">
            <h2 class="font-display text-2xl tracking-tight text-stone-900 md:text-3xl">{{ __('register.title') }}</h2>
            <p class="mt-1.5 text-sm text-stone-500">{{ __('register.required_hint') }}</p>

            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">
                    <p class="font-medium">{{ __('register.errors_title') }}</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('site.register.store') }}" class="mt-8 space-y-10" data-register>
                @csrf

                {{-- 1. Compte --}}
                <fieldset class="space-y-5">
                    <legend class="mb-5 flex items-center gap-3 text-sm font-semibold text-stone-900">
                        <span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">1</span>
                        {{ __('register.section_account') }}
                    </legend>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-bo.field name="identifiant" :label="__('profile.identifiant').' *'" required minlength="3" maxlength="50"
                                    autocomplete="username" autocapitalize="none" spellcheck="false"
                                    :hint="__('register.identifiant_hint')" autofocus />
                        <x-bo.field name="email" type="email" :label="__('profile.email').' *'" required maxlength="150" autocomplete="email" />
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach (['password' => 'register.password', 'password_confirmation' => 'register.password_confirmation'] as $field => $key)
                            <div>
                                <label for="{{ $field }}" class="label">{{ __($key) }} *</label>
                                <div class="relative">
                                    <input id="{{ $field }}" name="{{ $field }}" type="password" required minlength="8" autocomplete="new-password"
                                           class="input pr-10" @if ($field === 'password') data-password @else data-password-confirm @endif>
                                    <button type="button" data-toggle-password="{{ $field }}"
                                            class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-stone-400 transition hover:text-stone-700"
                                            aria-label="{{ __('register.show_password') }}" aria-pressed="false">
                                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                @if ($field === 'password')
                                    {{-- Indicateur de robustesse (indicatif ; la règle serveur est 8 caractères minimum). --}}
                                    <div class="mt-2 flex gap-1" aria-hidden="true">
                                        @for ($i = 0; $i < 4; $i++)
                                            <span class="h-1 flex-1 rounded-full bg-stone-200 transition-colors" data-strength-bar></span>
                                        @endfor
                                    </div>
                                    <p class="mt-1 text-xs text-stone-500" data-strength-label aria-live="polite">{{ __('register.password_hint') }}</p>
                                @else
                                    <p class="mt-1 hidden text-xs text-red-600" data-mismatch aria-live="polite">{{ __('register.password_mismatch') }}</p>
                                @endif
                                @error($field)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                {{-- 2. Coordonnées --}}
                <fieldset class="space-y-5">
                    <legend class="mb-5 flex items-center gap-3 text-sm font-semibold text-stone-900">
                        <span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">2</span>
                        {{ __('register.section_contact') }}
                    </legend>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-bo.field name="nom" :label="__('profile.nom')" maxlength="100" autocomplete="name" />
                        <x-bo.field name="telephone" type="tel" :label="__('profile.telephone').' *'" required maxlength="30" autocomplete="tel" />
                    </div>
                    <x-bo.field name="adresse" type="textarea" :label="__('profile.adresse').' *'" required maxlength="1000" autocomplete="street-address" />
                    <x-bo.field name="pays" :label="__('profile.pays')" maxlength="100" autocomplete="country-name" />

                    <div>
                        <p class="label" id="nationalite-label">{{ __('profile.nationalite') }} *</p>
                        <div class="flex flex-wrap gap-2" role="radiogroup" aria-labelledby="nationalite-label">
                            @foreach ($nationalites as $n)
                                <label class="cursor-pointer">
                                    <input type="radio" name="nationalite" value="{{ $n['value'] }}" class="peer sr-only" required
                                           @checked(old('nationalite') === $n['value'])>
                                    <span class="inline-flex items-center rounded-full border border-stone-300 bg-white px-4 py-2 text-sm text-stone-700 transition
                                                 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:font-medium peer-checked:text-brand-900
                                                 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-100 hover:border-stone-400">{{ $n['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('nationalite')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                {{-- 3. Parrainage --}}
                <fieldset>
                    <legend class="mb-5 flex items-center gap-3 text-sm font-semibold text-stone-900">
                        <span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">3</span>
                        {{ __('register.section_sponsor') }}
                    </legend>

                    <div @class([
                        'rounded-2xl bg-white p-5 shadow-sm ring-1',
                        'ring-red-300' => $errors->has('parrain_identifiant') || $errors->has('business'),
                        'ring-stone-900/5' => ! ($errors->has('parrain_identifiant') || $errors->has('business')),
                    ])>
                        <label for="parrain_identifiant" class="label">{{ __('register.sponsor') }} *</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-stone-400">
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
                            </span>
                            <input id="parrain_identifiant" name="parrain_identifiant" required maxlength="50" autocapitalize="none" spellcheck="false"
                                   class="input pl-10" value="{{ old('parrain_identifiant') }}" aria-describedby="sponsor-hint">
                        </div>
                        <p id="sponsor-hint" class="mt-2 text-xs leading-relaxed text-stone-500">{{ __('register.sponsor_hint') }}</p>
                        @error('parrain_identifiant')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        @error('business')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                <div class="space-y-4 border-t border-stone-200 pt-6">
                    <p class="text-xs leading-relaxed text-stone-500">{{ __('register.grade_notice') }}</p>
                    <button class="btn w-full justify-center py-3 text-base">
                        {{ __('register.submit') }}
                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </button>
                    <p class="text-center text-sm text-stone-500 lg:hidden">{{ __('register.have_account') }} <a href="{{ route('site.login') }}" class="link">{{ __('home.login') }}</a></p>
                </div>
            </form>

            <div class="mt-10 lg:hidden"><x-site.locale-switch /></div>
        </div>

        <div class="mx-auto mt-auto hidden w-full max-w-xl pt-12 lg:block"><x-site.locale-switch /></div>
    </main>
</div>

@php($strengthLabels = [__('register.password_hint'), ...array_values(__('register.strength'))])
<script>
(() => {
    const form = document.querySelector('[data-register]');
    if (!form) return;

    // Afficher / masquer le mot de passe.
    form.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? {{ Js::from(__('register.hide_password')) }} : {{ Js::from(__('register.show_password')) }});
        });
    });

    // Robustesse indicative + concordance de la confirmation.
    const pwd = form.querySelector('[data-password]');
    const confirm = form.querySelector('[data-password-confirm]');
    const bars = form.querySelectorAll('[data-strength-bar]');
    const label = form.querySelector('[data-strength-label]');
    const mismatch = form.querySelector('[data-mismatch]');
    const labels = {{ Js::from($strengthLabels) }};
    const colors = ['bg-red-500', 'bg-amber-500', 'bg-lime-500', 'bg-brand-600'];

    const score = (v) => {
        if (v.length < 8) return v.length ? 1 : 0;
        let s = 1;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) s++;
        return Math.min(s, 4);
    };

    const update = () => {
        const s = score(pwd.value);
        bars.forEach((bar, i) => {
            bar.classList.remove('bg-stone-200', ...colors);
            bar.classList.add(i < s ? colors[s - 1] : 'bg-stone-200');
        });
        label.textContent = labels[s];
        mismatch.classList.toggle('hidden', !confirm.value || confirm.value === pwd.value);
    };

    pwd.addEventListener('input', update);
    confirm.addEventListener('input', update);
})();
</script>
</body>
</html>
