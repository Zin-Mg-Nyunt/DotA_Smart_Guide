<?php

namespace App\Http\Requests;

use App\Domain\Catalog\VersionCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    /**
     * Guests may change their language and version too.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required_without:game_version', 'string', Rule::in(config('dota.locales'))],
            'game_version' => ['required_without:locale', 'string', Rule::in(app(VersionCatalog::class)->codes())],
        ];
    }
}
