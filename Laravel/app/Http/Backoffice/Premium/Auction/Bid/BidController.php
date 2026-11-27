<?php

namespace App\Http\Backoffice\Premium\Auction\Bid;

use App\_Shared\Support\MemberDirectory;
use App\Domain\Product\_ProductBid\Repository\ProductBidRepository;
use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\Domain\User\_UserAuth\Repository\UserAuthRepository;
use App\Http\Backoffice\_Shared\ProductAuctionSessionBoViewModel;
use App\Http\Backoffice\_Shared\ProductBidBoViewModel;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Journal des enchères (manuelles et automatiques), filtrable par session et par membre.
 * Seulement les lots dont les prix sont publiés (48 h avant la clôture) ; jamais les plafonds.
 */
class BidController extends Controller
{
    public function index(Request $request, ProductBidRepository $bids, ProductAuctionSessionRepository $sessions, UserAuthRepository $users, ListMembersAction $listMembers): View
    {
        $page = $bids->search($request->integer('session') ?: null, $request->integer('membre') ?: null, pricesPublishedAt: now(), produitId: $request->integer('lot') ?: null);
        $directory = MemberDirectory::forColumns($listMembers, $page, 'membre_id');

        return view('premium-bid::index', [
            'bids' => ProductBidBoViewModel::collection($page, fn ($b) => new ProductBidBoViewModel($b, $directory)),
            'sessions' => ProductAuctionSessionBoViewModel::collection($sessions->all()),
            'lots' => $bids->lotOptions($request->integer('session') ?: null, now()),
            'members' => $users->options(),
        ]);
    }
}
