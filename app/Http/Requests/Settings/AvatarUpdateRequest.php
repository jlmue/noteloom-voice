<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class AvatarUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:1900',
                Rule::dimensions()->minWidth(64)->minHeight(64)->maxWidth(6000)->maxHeight(6000),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'avatar.mimes' => __('Please choose a JPG, PNG or WebP picture.'),
            'avatar.mimetypes' => __('Please choose a JPG, PNG or WebP picture.'),
            'avatar.max' => __('The picture may be at most 1.9 MB.'),
            'avatar.uploaded' => __('The picture may be at most 1.9 MB.'),
            'avatar.dimensions' => __('The picture must be at least 64 pixels wide and high.'),
        ];
    }

    public function picture(): UploadedFile
    {
        return $this->file('avatar');
    }
}
