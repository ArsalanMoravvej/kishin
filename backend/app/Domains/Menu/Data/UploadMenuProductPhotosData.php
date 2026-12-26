<?php

namespace App\Domains\Menu\Data;

use App\Domains\Ship\Data\ParentData;
use Illuminate\Http\UploadedFile;

final class UploadMenuProductPhotosData extends ParentData
{
    /** @param list<UploadedFile> $photos */
    public function __construct(public readonly array $photos) {}
}
