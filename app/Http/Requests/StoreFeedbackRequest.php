<?php

namespace App\Http\Requests;

use App\Domain\Catalog\HeroQuery;
use App\Domain\Catalog\VersionCatalog;
use App\Domain\Feedback\FeedbackTargets;
use App\Domain\Recommendation\LineupRules;
use App\Models\Feedback;
use App\Models\GameVersion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFeedbackRequest extends FormRequest
{
    private ?string $targetName = null;

    public function authorize(): bool
    {
        return Gate::allows('create', Feedback::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(HeroQuery $heroes, VersionCatalog $versions): array
    {
        $version = $versions->find((string) $this->input('game_version'));
        $lineup = LineupRules::rules($version ? array_column($heroes->list($version), 'code') : []);
        $isMatch = in_array($this->input('target_type'), ['match_item', 'match_threat'], true);

        return [
            'game_version' => ['required', 'string', Rule::in($versions->codes())],
            'target_type' => ['required', 'string', Rule::in(Feedback::TARGET_TYPES)],
            'target_code' => ['required', 'string', 'max:64'],
            'type' => ['required', 'string', Rule::in(Feedback::TYPES)],
            'comment' => ['required', 'string', 'max:1000'],
            'context' => ['sometimes', 'array:page_url,lineup,simulator'],
            'context.page_url' => ['sometimes', 'string', 'max:2000', 'starts_with:/'],
            'context.simulator' => ['sometimes', 'array:level,items'],
            'context.simulator.level' => ['required_with:context.simulator', 'integer', 'between:1,25'],
            'context.simulator.items' => ['present_with:context.simulator', 'array', 'list', 'max:6'],
            'context.simulator.items.*' => ['string', 'max:16'],
            // The lineup of a Match mode result.
            'context.lineup' => [Rule::requiredIf($isMatch), 'array:me,allies,enemies'],
            'context.lineup.me' => ['required_with:context.lineup', ...array_slice($lineup['me'], 1)],
            'context.lineup.allies' => ['sometimes', 'array', 'list', 'max:4'],
            'context.lineup.allies.*' => $lineup['allies.*'],
            'context.lineup.enemies' => ['required_with:context.lineup', ...array_slice($lineup['enemies'], 1)],
            'context.lineup.enemies.*' => $lineup['enemies.*'],
        ];
    }

    /** @return list<callable> */
    public function after(VersionCatalog $versions, FeedbackTargets $targets): array
    {
        return [function (Validator $validator) use ($versions, $targets): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->targetName = $targets->name(
                $this->gameVersion($versions),
                $this->string('target_type')->toString(),
                $this->string('target_code')->toString(),
            );

            if ($this->targetName === null) {
                $validator->errors()->add('target_code', __('This target is not in the data.'));
            }
        }];
    }

    public function gameVersion(VersionCatalog $versions): GameVersion
    {
        $version = $versions->find($this->string('game_version')->toString());
        abort_if($version === null, 404);

        return $version;
    }

    public function targetName(): string
    {
        return (string) $this->targetName;
    }
}
