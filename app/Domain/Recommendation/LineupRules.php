<?php

namespace App\Domain\Recommendation;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation of a match lineup, shared by the form post and the shareable URL:
 * my hero, up to 4 allies, 1-5 enemies, no hero twice.
 */
final class LineupRules
{
    /**
     * @param  list<string>  $heroCodes  heroes of the current version
     * @return array<string, list<mixed>>
     */
    public static function rules(array $heroCodes): array
    {
        $hero = ['required', 'string', Rule::in($heroCodes)];

        return [
            'me' => $hero,
            'allies' => ['present', 'array', 'list', 'max:4'],
            'allies.*' => $hero,
            'enemies' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'enemies.*' => $hero,
        ];
    }

    public static function rejectDuplicates(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $data = $validator->getData();
        $all = [$data['me'], ...$data['allies'], ...$data['enemies']];

        if (count($all) !== count(array_unique($all))) {
            $validator->errors()->add('me', 'A hero can be picked only once.');
        }
    }
}
