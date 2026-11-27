<?php

namespace App\Http\Backoffice\Admin\LotAndPlant\Owner;

use App\Http\Backoffice\Admin\LotAndPlant\ProductOwnerBoViewModel;
use App\Http\Controllers\Controller;
use App\Domain\Product\Actions\CreateProductOwner\CreateProductOwnerAction;
use App\Domain\Product\Actions\CreateProductOwner\CreateProductOwnerValidation;
use App\Domain\Product\Repository\ProductOwnerRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerController extends Controller
{
    public function index(ProductOwnerRepository $owners): View
    {
        return view('admin-owner::index', ['owners' => ProductOwnerBoViewModel::collection($owners->all()->loadCount('products'))]);
    }

    public function store(Request $request, CreateProductOwnerValidation $validation, CreateProductOwnerAction $action): RedirectResponse
    {
        $action->execute($validation->validate($request->all(), $request->user()));

        return back()->with('status', 'Propriétaire ajouté.');
    }
}
