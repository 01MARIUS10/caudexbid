<?php

namespace App\Http\Site\Product;

use App\Domain\Product\Models\Enums\ProductStatus;
use App\Domain\Product\_ProductMedia\Models\Enums\MediaType;
use App\Domain\Product\_ProductMedia\Models\ProductMedia;
use App\Http\_Shared\ProductDetailViewModel;

/**
 * Écran web « clic sur la photo » (site.product.show) : le DTO du détail d'un lot, prêt à afficher.
 *
 * Reprend ProductDetailViewModel (mêmes règles : 48 h, SOLD, bouton « Enchérir ») et y ajoute tout ce que la vue
 * calculait : titre, médias ordonnés et étiquetés (P1…P4, V1), descriptions non vides, tailles formatées,
 * texte du temps restant, date de publication des prix, raison du bouton inactif.
 * La vue n'a plus qu'à afficher (seul le formatage des prix reste à la directive @money).
 *
 * @mixin \App\Domain\Product\Models\Product
 */
class ProductShowViewModel extends ProductDetailViewModel
{
    protected function present(): array
    {
        if ($this->isSoldState($this->resource)) {
            return [
                ...$this->soldPayload($this->resource),
                'est_vendu' => true,
                'titre' => __('member.card.lot', ['n' => $this->numero_lot]),
            ];
        }

        $seconds = max(0, (int) now()->diffInSeconds($this->cloture_effective_le, false));

        return [
            ...parent::present(),
            'est_vendu' => false,
            'titre' => $this->nom,
            'lot' => __('member.card.lot', ['n' => $this->numero_lot]),
            'medias' => $medias = $this->medias(),
            // Vignettes et flèches du plein écran : seulement s'il y a plusieurs médias.
            'plusieurs_medias' => count($medias) > 1,
            'descriptions' => array_values(array_filter(
                [$this->description_1, $this->description_2, $this->description_3],
                fn (?string $d) => filled($d),
            )),
            'tailles' => $this->tailles(),
            'est_termine' => $seconds === 0,
            'temps_restant_texte' => $this->remainingText($seconds),
            'cloture_texte' => __('member.card.closing', ['date' => $this->cloture_effective_le->copy()->tz(config('caudexbid.display_timezone'))->format('Y-m-d H:i')]),
            'prolongations_texte' => $this->nb_prolongations > 0
                ? trans_choice('product.extended', $this->nb_prolongations, ['n' => $this->nb_prolongations])
                : null,
            'sans_enchere' => $this->prix_actuel === null,
            // Avant les 48 h : message + heure (KST) à laquelle prix, enchérisseurs et achat immédiat seront publiés.
            'prix_masque_texte' => __('product.prices_hidden', ['h' => $this->priceHours()]),
            'prix_publies_texte' => __('product.prices_at', ['date' => $this->cloture_effective_le->copy()
                ->subHours($this->priceHours())
                ->tz(config('caudexbid.display_timezone'))->format('Y-m-d H:i')]),
            'enchere_bloquee' => $this->bidBlockedReason($seconds),
        ];
    }

    /**
     * Photos dans l'ordre (P1 → P4) puis la vidéo (V1).
     *
     * @return list<array{type: string, est_video: bool, url: string, label: string, alt: string, voir_texte: string}>
     */
    private function medias(): array
    {
        return $this->media
            ->sortBy(fn (ProductMedia $m) => [$m->type === MediaType::Video ? 1 : 0, $m->position])
            ->values()
            ->map(function (ProductMedia $m) {
                $label = ($m->type === MediaType::Video ? 'V' : 'P').$m->position;

                return [
                    'type' => $m->type->value,
                    'est_video' => $m->type === MediaType::Video,
                    'url' => $m->url(),
                    'label' => $label,
                    'alt' => $this->nom.' — '.$label,
                    'voir_texte' => __('product.show_media', ['m' => $label]),
                ];
            })
            ->all();
    }

    /** @return list<array{label: string, valeur: string}> tailles renseignées, en cm (« 10 cm », « 12.5 cm ») */
    private function tailles(): array
    {
        $sizes = [
            'diameter' => $this->taille_diametre,
            'circumference' => $this->taille_circonference,
            'height' => $this->taille_hauteur,
        ];

        $out = [];
        foreach ($sizes as $key => $value) {
            if ($value !== null && (float) $value > 0) {
                $out[] = [
                    'label' => __('product.size.'.$key),
                    'valeur' => rtrim(rtrim((string) $value, '0'), '.').' cm',
                ];
            }
        }

        return $out;
    }

    /** « 16d 05:16:40 », « 05:16:40 » ou « Terminée ». */
    private function remainingText(int $seconds): string
    {
        if ($seconds === 0) {
            return __('member.card.ended');
        }

        $days = intdiv($seconds, 86400);

        return ($days ? $days.'d ' : '').gmdate('H:i:s', $seconds % 86400);
    }

    /** Raison pour laquelle le bouton « Enchérir » est inactif, null s'il est cliquable. */
    private function bidBlockedReason(int $seconds): ?string
    {
        return match (true) {
            (bool) $this->viewer?->canBid() && $this->isOpenForBids() => null,
            // Membre général : bouton jamais cliquable.
            ! $this->viewer?->canBid() => __('product.bid_general'),
            ! $this->isOpenForBids() && ($seconds === 0 || $this->statut !== ProductStatus::Active) => __('product.bid_closed'),
            default => __('product.bid_not_open'),
        };
    }

    private function priceHours(): int
    {
        return (int) config('caudexbid.price_visibility_hours');
    }
}
