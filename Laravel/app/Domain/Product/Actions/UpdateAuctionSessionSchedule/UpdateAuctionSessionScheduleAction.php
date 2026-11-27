<?php

namespace App\Domain\Product\Actions\UpdateAuctionSessionSchedule;

use App\Domain\Product\Models\Enums\AuctionSessionStatus;
use App\Domain\Product\Models\ProductAuctionSession;
use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use App\Domain\Product\Repository\ProductRepository;
use App\_Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Change le créneau (début et clôture) d'une session programmée ou ouverte.
 *
 * - Début : modifiable tant que la session n'a pas commencé. Un début mis à maintenant ou dans le passé
 *   ouvre la session tout de suite. Une fois la session commencée, le début reste celui d'origine.
 * - Clôture : dans le futur et après le début.
 *
 * Les lots recopient les dates de leur session à la création : ceux encore en vente (brouillon ou actif)
 * suivent le nouveau créneau. Les prolongations « soft close » déjà obtenues (écart entre clôture effective
 * et prévue) sont conservées. Les lots vendus, adjugés ou invendus ne bougent pas.
 */
final class UpdateAuctionSessionScheduleAction
{
    public function __construct(
        private readonly ProductAuctionSessionRepository $sessions,
        private readonly ProductRepository $products,
    ) {}

    /** @return array{session: ProductAuctionSession, lots: int} lots dont les dates ont été déplacées */
    public function execute(UpdateAuctionSessionScheduleInput $input): array
    {
        return DB::transaction(function () use ($input) {
            $session = $this->sessions->findForUpdate($input->sessionId)
                ?? throw new BusinessRuleException('Session introuvable.', 404);

            if (! in_array($session->statut, [AuctionSessionStatus::Scheduled, AuctionSessionStatus::Open], true)) {
                throw new BusinessRuleException('Seul le créneau d\'une session programmée ou ouverte peut être modifié.');
            }

            $started = ! $session->debut_le->isFuture();
            $debutChange = ! $input->debutLe->equalTo($session->debut_le);
            if ($started && $debutChange) {
                throw new BusinessRuleException('La session a déjà commencé : son début ne peut plus être modifié.');
            }
            if (! $input->clotureLe->isFuture()) {
                throw new BusinessRuleException('La clôture doit être dans le futur.');
            }
            if (! $input->clotureLe->greaterThan($input->debutLe)) {
                throw new BusinessRuleException('La clôture doit être après le début.');
            }

            $this->sessions->update($session, [
                'debut_le' => $input->debutLe,
                'cloture_le' => $input->clotureLe,
                'statut' => $input->debutLe->isFuture() ? AuctionSessionStatus::Scheduled : AuctionSessionStatus::Open,
            ]);

            $lots = 0;
            foreach ($this->products->openForSession($session->id) as $product) {
                // Prolongations soft close déjà accordées : conservées.
                $extension = (int) $product->cloture_prevue_le->diffInSeconds($product->cloture_effective_le, false);
                $this->products->update($product, [
                    'debut_enchere_le' => $input->debutLe,
                    'cloture_prevue_le' => $input->clotureLe,
                    'cloture_effective_le' => $input->clotureLe->addSeconds(max(0, $extension)),
                ]);
                $lots++;
            }

            return ['session' => $session->refresh(), 'lots' => $lots];
        });
    }
}
