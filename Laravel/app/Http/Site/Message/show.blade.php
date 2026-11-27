{{--
    Lecture d'un message (déjà marqué lu par le controller si je suis le destinataire).
    « Répondre » seulement si j'ai le droit d'écrire à l'expéditeur (MessageViewModel::repondre_url).
--}}
@php($m = $message)
<x-site.member-layout :user="$user" :ticker="$ticker" :premiums="$premiums" :active="$active" :title="$m['type_texte'].' · '.$m['correspondant']">
    <a href="{{ route($m['recu'] ? 'site.messages.inbox' : 'site.messages.outbox') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-stone-500 transition hover:text-stone-900">
        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        {{ __($m['recu'] ? 'message.inbox' : 'message.outbox') }}
    </a>

    <article class="max-w-3xl overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-900/5">
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-5 py-4 md:px-6">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-[0.15em] text-brand-700 uppercase">{{ $m['type_texte'] }}</p>
                <p class="mt-1.5 flex items-center gap-2 text-sm">
                    <span class="text-stone-500">{{ $m['recu'] ? __('message.from') : __('message.to') }}</span>
                    <span class="font-semibold text-stone-900">{{ $m['correspondant'] }}</span>
                    @if ($m['correspondant_grade'])
                        <x-site.grade :code="$m['correspondant_grade']" />
                    @endif
                </p>
            </div>
            <div class="text-right text-xs text-stone-500 tabular-nums">
                <p>{{ __('message.sent_at', ['date' => $m['envoye_le_texte']]) }}</p>
                <p class="mt-0.5">{{ $m['lu_le_texte'] ? __('message.read_at', ['date' => $m['lu_le_texte']]) : __('message.not_read') }}</p>
            </div>
        </header>
        <div class="px-5 py-5 text-[15px] leading-relaxed whitespace-pre-line text-stone-800 md:px-6">{{ $m['memo'] }}</div>
        @if ($m['repondre_url'])
            <footer class="border-t border-stone-100 px-5 py-4 md:px-6">
                <a href="{{ $m['repondre_url'] }}" class="btn">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 17 4 12l5-5"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                    {{ __('message.reply') }}
                </a>
            </footer>
        @endif
    </article>
</x-site.member-layout>
