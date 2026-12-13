<?php

namespace App\Domain\Feedback;

use App\Domain\Recommendation\RecommendationEngine;
use App\Models\DatasetImport;
use App\Models\Feedback;
use App\Models\GameVersion;
use App\Models\User;
use Throwable;

/**
 * Stores feedback with a snapshot of what the user was looking at, so it can
 * still be understood after the next dota:import.
 */
final readonly class FeedbackService
{
    public function __construct(private RecommendationEngine $engine) {}

    /**
     * @param  array{target_type: string, target_code: string, type: string, comment: string, context?: array<string, mixed>}  $input
     */
    public function submit(User $user, GameVersion $version, string $targetName, array $input): Feedback
    {
        $feedback = new Feedback([
            'game_version_id' => $version->id,
            'target_type' => $input['target_type'],
            'target_code' => $input['target_code'],
            'type' => $input['type'],
            'comment' => $input['comment'],
            'context' => $this->context($version, $targetName, $input['context'] ?? []),
        ]);
        $feedback->user()->associate($user);
        $feedback->save();

        return $feedback;
    }

    /**
     * @param  array<string, mixed>  $sent  validated context of the request
     * @return array<string, mixed>
     */
    private function context(GameVersion $version, string $targetName, array $sent): array
    {
        $import = DatasetImport::query()
            ->where('status', DatasetImport::STATUS_SUCCEEDED)
            ->latest('id')
            ->first();

        $context = [
            'target_name' => $targetName,
            'locale' => app()->getLocale(),
            'page_url' => $sent['page_url'] ?? null,
            'dataset' => $import === null ? null : [
                'import_id' => $import->id,
                'built_at' => $import->manifest_built_at,
            ],
        ];

        if (isset($sent['simulator'])) {
            $context['simulator'] = $sent['simulator'];
        }

        if (isset($sent['lineup'])) {
            $context['lineup'] = $sent['lineup'];
            $context['result'] = $this->result($version, $sent['lineup']);
        }

        return $context;
    }

    /**
     * The result is worked out again here: the same data and lineup give the
     * same result, and nothing the browser sends has to be trusted.
     *
     * @param  array{me: string, allies?: list<string>, enemies: list<string>}  $lineup
     * @return array{threats: list<string>, build: array<string, list<string>>}|null
     */
    private function result(GameVersion $version, array $lineup): ?array
    {
        try {
            $result = $this->engine->recommend($version, $lineup['me'], $lineup['allies'] ?? [], $lineup['enemies']);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return [
            'threats' => array_column($result->threats, 'threat'),
            'build' => array_map(
                fn (array $phase): array => array_column($phase, 'item_name'),
                $result->build,
            ),
        ];
    }
}
