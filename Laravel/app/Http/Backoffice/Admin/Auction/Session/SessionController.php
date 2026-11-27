<?php

namespace App\Http\Backoffice\Admin\Auction\Session;

use App\Http\Backoffice\_Shared\ProductAuctionSessionBoViewModel;
use App\Http\Controllers\Controller;
use App\Domain\Product\Actions\CreateAuctionSession\CreateAuctionSessionAction;
use App\Domain\Product\Actions\CreateAuctionSession\CreateAuctionSessionValidation;
use App\Domain\Product\Actions\UpdateAuctionSessionSchedule\UpdateAuctionSessionScheduleAction;
use App\Domain\Product\Actions\UpdateAuctionSessionSchedule\UpdateAuctionSessionScheduleValidation;
use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function index(ProductAuctionSessionRepository $sessions): View
    {
        return view('admin-session::index', ['sessions' => ProductAuctionSessionBoViewModel::collection($sessions->all())]);
    }

    public function store(Request $request, CreateAuctionSessionValidation $validation, CreateAuctionSessionAction $action): RedirectResponse
    {
        $action->execute($validation->validate($request->all(), $request->user()));

        return back()->with('status', 'Session créée.');
    }

    /** Liste des sessions, bouton « Modifier le créneau » : nouveau début et nouvelle clôture (KST), les lots en vente suivent. */
    public function updateSchedule(Request $request, int $session, UpdateAuctionSessionScheduleValidation $validation, UpdateAuctionSessionScheduleAction $action): RedirectResponse
    {
        $result = $action->execute($validation->validate(
            ['session_id' => $session, 'debut_le' => $request->input('nouveau_debut_le'), 'cloture_le' => $request->input('nouvelle_cloture_le')],
            $request->user(),
        ));
        $kst = fn ($date) => $date->copy()->tz(config('caudexbid.display_timezone'))->format('Y-m-d H:i');

        return back()->with('status', sprintf(
            'Créneau de « %s » modifié : du %s au %s KST (%d lot(s) en vente déplacé(s)).',
            $result['session']->titre, $kst($result['session']->debut_le), $kst($result['session']->cloture_le), $result['lots'],
        ));
    }
}
