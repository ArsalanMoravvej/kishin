<?php

namespace App\Domains\Menu\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;
use Illuminate\Support\Facades\Gate;

final class UploadMenuProductPhotosRequest extends ParentRequest
{
    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        Gate::authorize('manage-menu');

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'list', 'min:1', 'max:4'],
            'photos.*' => ['bail', 'required', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'photos.required' => __('menu.photos_batch_invalid'),
            'photos.array' => __('menu.photos_batch_invalid'),
            'photos.list' => __('menu.photos_batch_invalid'),
            'photos.min' => __('menu.photos_batch_invalid'),
            'photos.max' => __('menu.photos_batch_invalid'),
            'photos.*.required' => __('menu.photo_invalid'),
            'photos.*.image' => __('menu.photo_invalid'),
            'photos.*.mimetypes' => __('menu.photo_invalid'),
            'photos.*.max' => __('menu.photo_invalid'),
            'photos.*.uploaded' => __('menu.photo_invalid'),
        ];
    }
}
