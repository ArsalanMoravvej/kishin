<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Data\UploadMenuProductPhotosData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

final class UploadMenuProductPhotosAction extends ParentAction
{
    public function handle(string $productSlug, UploadMenuProductPhotosData $data): MenuProduct
    {
        /** @var list<Media> $uploaded */
        $uploaded = [];

        try {
            return DB::transaction(function () use ($productSlug, $data, &$uploaded): MenuProduct {
                $product = MenuProduct::query()->where('slug', $productSlug)->lockForUpdate()->first();
                abort_if($product === null, 404, __('menu.product_missing'));

                foreach ($data->photos as $photo) {
                    $uploaded[] = $product->addMedia($photo)
                        ->usingFileName(Str::uuid().'.'.$photo->extension())
                        ->toMediaCollection(MenuProduct::PHOTO_COLLECTION);
                }

                return $product->load('media');
            });
        } catch (Throwable $exception) {
            foreach ($uploaded as $media) {
                try {
                    app(Filesystem::class)->removeAllFiles($media);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }
}
