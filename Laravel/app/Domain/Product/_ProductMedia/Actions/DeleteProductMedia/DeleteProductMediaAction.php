<?php

namespace App\Domain\Product\_ProductMedia\Actions\DeleteProductMedia;

use App\Domain\Product\_ProductMedia\Repository\ProductMediaRepository;

final class DeleteProductMediaAction
{
    public function __construct(private readonly ProductMediaRepository $media) {}

    public function execute(DeleteProductMediaInput $input): void
    {
        $media = $this->media->find($input->mediaId);
        $media->produit->ensureEditable();

        $this->media->delete($media);
    }
}
