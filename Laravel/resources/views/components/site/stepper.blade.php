@props(['id', 'name', 'value' => null, 'min' => null, 'step' => 1, 'readonly' => false, 'disabled' => false])
{{--
    Champ montant avec flèches ˄ ˅ (écran d'enchère) : chaque flèche ajoute / retire un pas ($step) ;
    le navigateur aligne la valeur sur min + k × pas. Le script de la page gère les clics ([data-stepper] / [data-step]).
--}}
<div {{ $attributes->merge(['class' => 'relative flex items-stretch']) }} data-stepper>
    <input type="number" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" inputmode="decimal"
           step="{{ $step }}" @if ($min !== null) min="{{ $min }}" @endif
           @readonly($readonly) @disabled($disabled)
           class="input h-12 pr-16 text-lg font-semibold tabular-nums [appearance:textfield] read-only:bg-stone-50 read-only:text-stone-500 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
    <span class="pointer-events-none absolute inset-y-0 right-11 flex items-center text-stone-400">$</span>
    <div class="absolute inset-y-1 right-1 flex w-9 flex-col overflow-hidden rounded-md ring-1 ring-stone-200">
        <button type="button" data-step="1" @disabled($readonly || $disabled)
                class="flex flex-1 items-center justify-center bg-white text-stone-600 transition hover:bg-brand-50 hover:text-brand-900 disabled:opacity-40 disabled:hover:bg-white">
            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
            <span class="sr-only">{{ __('bid.increase') }}</span>
        </button>
        <button type="button" data-step="-1" @disabled($readonly || $disabled)
                class="flex flex-1 items-center justify-center border-t border-stone-200 bg-white text-stone-600 transition hover:bg-brand-50 hover:text-brand-900 disabled:opacity-40 disabled:hover:bg-white">
            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            <span class="sr-only">{{ __('bid.decrease') }}</span>
        </button>
    </div>
</div>
