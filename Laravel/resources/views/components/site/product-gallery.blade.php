@props(['medias', 'plusieurs' => false, 'nom'])
{{--
    Médias d'un lot (écrans « clic sur la photo » et « clic sur Enchérir ») :
    vue principale, bouton d'agrandissement (plein écran), vignettes P1 · P2 · P3 · P4 · V1.
    $medias / $plusieurs / $nom : préparés par ProductShowViewModel (medias, plusieurs_medias, nom).
--}}
<section aria-label="{{ __('product.media') }}" {{ $attributes->merge(['class' => 'min-w-0']) }} data-gallery>
    <div class="relative aspect-square overflow-hidden rounded-2xl bg-stone-100 shadow-sm ring-1 ring-stone-900/5">
        @forelse ($medias as $i => $m)
            <div @class(['absolute inset-0', 'hidden' => $i > 0]) data-slide="{{ $i }}">
                @if ($m['est_video'])
                    <video src="{{ $m['url'] }}" controls playsinline preload="metadata" class="size-full bg-stone-950 object-contain"></video>
                @else
                    <img src="{{ $m['url'] }}" alt="{{ $m['alt'] }}" @if ($i > 0) loading="lazy" @endif decoding="async" class="size-full object-cover">
                @endif
            </div>
        @empty
            <div class="flex size-full items-center justify-center">
                <svg viewBox="0 0 24 24" class="size-14 text-stone-300" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 21c-1.6-3.6.6-7 5.5-7s7.1 3.4 5.5 7Z"/><path d="M12 14V8"/><path d="M12 10.5c-2-.6-3.4-2.3-3.6-4.5"/><path d="M12 9c1.8-.4 3.2-1.8 3.8-4"/></svg>
            </div>
        @endforelse

        @if ($medias)
            <button type="button" data-zoom
                    class="absolute top-3 right-3 flex size-10 items-center justify-center rounded-full bg-white/90 text-stone-700 shadow-sm ring-1 ring-stone-900/10 backdrop-blur transition hover:bg-white hover:text-stone-950"
                    title="{{ __('product.enlarge') }}">
                <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="m21 3-7 7"/><path d="m3 21 7-7"/><path d="M9 21H3v-6"/></svg>
                <span class="sr-only">{{ __('product.enlarge') }}</span>
            </button>
        @endif
    </div>

    @if ($plusieurs)
        <ul class="mt-3 grid grid-cols-5 gap-2 sm:gap-3">
            @foreach ($medias as $i => $m)
                <li>
                    <button type="button" data-thumb="{{ $i }}" @if ($i === 0) aria-current="true" @endif
                            class="group relative block aspect-square w-full overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-900/10 transition hover:ring-stone-400 aria-[current=true]:ring-2 aria-[current=true]:ring-brand-600">
                        @if ($m['est_video'])
                            <span class="flex size-full items-center justify-center bg-stone-800 text-white">
                                <svg viewBox="0 0 24 24" class="size-6" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l11-6.5a1 1 0 0 0 0-1.72l-11-6.5A1 1 0 0 0 8 5.5Z"/></svg>
                            </span>
                        @else
                            <img src="{{ $m['url'] }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                        @endif
                        <span class="absolute bottom-1 left-1 rounded-md bg-stone-950/60 px-1.5 py-0.5 text-[11px] leading-none font-semibold text-white">{{ $m['label'] }}</span>
                        <span class="sr-only">{{ $m['voir_texte'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</section>

{{-- Plein écran (bouton d'agrandissement). --}}
@if ($medias)
    <dialog data-lightbox aria-label="{{ $nom }}"
            class="m-0 size-full max-h-none max-w-none bg-transparent p-0 backdrop:bg-stone-950/90">
        <div class="flex size-full items-center justify-center p-4 md:p-10" data-lightbox-stage></div>
        <button type="button" data-lightbox-close
                class="fixed top-4 right-4 flex size-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20">
            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            <span class="sr-only">{{ __('product.close') }}</span>
        </button>
        @if ($plusieurs)
            <button type="button" data-lightbox-step="-1" class="fixed top-1/2 left-3 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                <span class="sr-only">{{ __('product.previous') }}</span>
            </button>
            <button type="button" data-lightbox-step="1" class="fixed top-1/2 right-3 flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                <span class="sr-only">{{ __('product.next') }}</span>
            </button>
        @endif
    </dialog>
@endif

@if ($medias)
    <script>
        (() => {
            const gallery = document.querySelector('[data-gallery]');
            if (!gallery) return;
            const slides = [...gallery.querySelectorAll('[data-slide]')];
            const thumbs = [...gallery.querySelectorAll('[data-thumb]')];
            const dialog = document.querySelector('[data-lightbox]');
            const stage = dialog?.querySelector('[data-lightbox-stage]');
            let current = 0;

            const show = (i) => {
                current = (i + slides.length) % slides.length;
                slides.forEach((s, k) => {
                    s.classList.toggle('hidden', k !== current);
                    if (k !== current) s.querySelector('video')?.pause();
                });
                thumbs.forEach((t, k) => t.setAttribute('aria-current', k === current ? 'true' : 'false'));
                if (dialog?.open) fill();
            };
            // Plein écran : copie du média affiché, en taille réelle.
            const fill = () => {
                const media = slides[current].querySelector('img, video').cloneNode();
                media.removeAttribute('loading');
                media.className = 'max-h-full max-w-full rounded-lg object-contain shadow-2xl';
                stage.replaceChildren(media);
            };

            thumbs.forEach((t) => t.addEventListener('click', () => show(+t.dataset.thumb)));
            gallery.querySelector('[data-zoom]')?.addEventListener('click', () => {
                slides[current].querySelector('video')?.pause();
                fill();
                dialog.showModal();
            });
            if (!dialog) return;
            dialog.querySelector('[data-lightbox-close]').addEventListener('click', () => dialog.close());
            dialog.querySelectorAll('[data-lightbox-step]').forEach((b) => b.addEventListener('click', () => show(current + +b.dataset.lightboxStep)));
            // Clic sur le fond (hors média et boutons) : fermeture.
            dialog.addEventListener('click', (e) => { if (e.target === dialog || e.target === stage) dialog.close(); });
            dialog.addEventListener('close', () => stage.replaceChildren());
            dialog.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowLeft') show(current - 1);
                if (e.key === 'ArrowRight') show(current + 1);
            });
        })();
    </script>
@endif
