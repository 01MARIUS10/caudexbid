<?php

namespace App\Http\Backoffice\Admin\Auction\Bid;

use App\Http\Backoffice\_Shared\ProductAuctionSessionBoViewModel;
use App\Http\Backoffice\_Shared\ProductBidBoViewModel;
use App\Http\Controllers\Controller;
use App\Domain\Product\_ProductBid\Repository\ProductBidRepository;
use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use App\Domain\User\_UserAuth\Repository\UserAuthRepository;
use App\Domain\User\_UserAuth\Actions\ListMembers\ListMembersAction;
use App\_Shared\Support\MemberDirectory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Journal de toutes les enchères (manuelles et automatiques).
 */
class BidController extends Controller
{
    public function index(Request $request, ProductBidRepository $bids, ProductAuctionSessionRepository $sessions, UserAuthRepository $users, ListMembersAction $listMembers): View
    {
        $page = $bids->search($request->integer('session') ?: null, $request->integer('membre') ?: null, produitId: $request->integer('lot') ?: null);
        $directory = MemberDirectory::forColumns($listMembers, $page, 'membre_id');

        return view('admin-bid::index', [
            'bids' => ProductBidBoViewModel::collection($page, fn ($b) => new ProductBidBoViewModel($b, $directory)),
            'sessions' => ProductAuctionSessionBoViewModel::collection($sessions->all()),
            'lots' => $bids->lotOptions($request->integer('session') ?: null),
            'members' => $users->options(),
        ]);
    }
}
