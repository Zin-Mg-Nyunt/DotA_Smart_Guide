<?php

namespace App\Http\Requests;

use App\Domain\Catalog\HeroQuery;
use App\Domain\Catalog\VersionCatalog;
use App\Domain\Recommendation\LineupRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RecommendMatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('use-match-mode');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(VersionCatalog $versions, HeroQuery $heroes): array
    {
        $version = $versions->find((string) $this->attributes->get('game_version'));

        return LineupRules::rules($version ? array_column($heroes->list($version), 'code') : []);
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [LineupRules::rejectDuplicates(...)];
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['allies' => []]);
    }
}
