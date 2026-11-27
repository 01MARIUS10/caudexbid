<?php

namespace App\Http\Api\ProductOwner;

use App\Http\Controllers\Controller;
use App\Domain\Product\Actions\CreateProductOwner\CreateProductOwnerAction;
use App\Domain\Product\Actions\CreateProductOwner\CreateProductOwnerValidation;
use App\Http\Api\ProductOwner\ProductOwnerViewModel;
use App\Domain\Product\Repository\ProductOwnerRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\_Shared\ViewModels\ViewModelCollection;

class ProductOwnerController extends Controller
{
    public function index(ProductOwnerRepository $owners): ViewModelCollection
    {
        return ProductOwnerViewModel::collection($owners->all());
    }

    public function store(Request $request, CreateProductOwnerValidation $validation, CreateProductOwnerAction $action): ProductOwnerViewModel
    {
        $owner = $action->execute($validation->validate($request->all(), $request->user()));

        return (new ProductOwnerViewModel($owner))->created();
    }
}
