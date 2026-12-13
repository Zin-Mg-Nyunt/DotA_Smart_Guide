<?php

namespace App\Domain\Recommendation;

/**
 * Engine output: threats, phase build (changed items carry reason {my,en},
 * confidence, threat and refs), dropped items and team notes.
 */
final readonly class Recommendation
{
    /**
     * @param  array{hero_id: string, name: string, role: string, group: string}  $me
     * @param  list<string>  $allies
     * @param  list<string>  $enemies
     * @param  list<array<string, mixed>>  $threats
     * @param  array<string, list<array<string, mixed>>>  $build
     * @param  list<array<string, mixed>>  $dropped
     * @param  list<array{en: string, my: string}>  $teamNotes
     */
    public function __construct(
        public string $version,
        public array $me,
        public array $allies,
        public array $enemies,
        public array $threats,
        public array $build,
        public array $dropped,
        public array $teamNotes,
        public bool $complete,
    ) {}

    /**
     * Same keys as the reference engine's output.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'me' => $this->me,
            'allies' => $this->allies,
            'enemies' => $this->enemies,
            'threats' => $this->threats,
            'build' => $this->build,
            'dropped' => $this->dropped,
            'team_notes' => $this->teamNotes,
            'complete' => $this->complete,
        ];
    }
}
