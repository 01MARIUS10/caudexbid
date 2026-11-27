<?php

namespace App\Http\Api\ProductMedia;

use App\Http\Controllers\Controller;
use App\Domain\Product\_ProductMedia\Actions\AddProductMedia\AddProductMediaAction;
use App\Domain\Product\_ProductMedia\Actions\AddProductMedia\AddProductMediaValidation;
use App\Domain\Product\_ProductMedia\Actions\DeleteProductMedia\DeleteProductMediaAction;
use App\Domain\Product\_ProductMedia\Actions\DeleteProductMedia\DeleteProductMediaValidation;
use App\Http\_Shared\ProductMediaViewModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductMediaController extends Controller
{
    public function store(Request $request, int $product, AddProductMediaValidation $validation, AddProductMediaAction $action): ProductMediaViewModel
    {
        $input = $validation->validate(['produit_id' => $product] + $request->all(), $request->user());

        return (new ProductMediaViewModel($action->execute($input)))->created();
    }

    public function destroy(Request $request, int $media, DeleteProductMediaValidation $validation, DeleteProductMediaAction $action): Response
    {
        $action->execute($validation->validate(['media_id' => $media], $request->user()));

        return response()->noContent();
    }
}
