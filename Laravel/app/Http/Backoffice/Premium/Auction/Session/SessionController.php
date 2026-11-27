<?php

namespace App\Http\Backoffice\Premium\Auction\Session;

use App\Domain\Product\Repository\ProductAuctionSessionRepository;
use App\Http\Backoffice\_Shared\ProductAuctionSessionBoViewModel;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/** Sessions des enchères, en lecture seule (création et clôture : back office administrateur). */
class SessionController extends Controller
{
    public function index(ProductAuctionSessionRepository $sessions): View
    {
        return view('premium-session::index', ['sessions' => ProductAuctionSessionBoViewModel::collection($sessions->all())]);
    }
}
