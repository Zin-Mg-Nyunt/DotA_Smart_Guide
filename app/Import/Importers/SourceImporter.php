<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\DataPackage;
use App\Import\ImportException;
use App\Import\ImportReport;
use Illuminate\Support\Facades\DB;

/**
 * Cited sources (S-xxx) -> sources. Read in order of precedence:
 * source-registry.md, phase-9-sources.json, then the 6.78c player-knowledge
 * sources.json (optional, the sample package has no 6.78c folder).
 */
final readonly class SourceImporter implements SharedImporter
{
    public const string REGISTRY = '05-VERIFICATION/source-registry.md';

    public const string PHASE_9 = '05-VERIFICATION/phase-9/phase-9-sources.json';

    public const string PLAYER_KNOWLEDGE = '02-HERO-KNOWLEDGE/6.78c-ai-1.4e/player-knowledge/sources.json';

    public function __construct(private BulkInserter $inserter) {}

    public function import(DataPackage $package, ImportReport $report): void
    {
        $sources = $this->fromRegistry($package);

        foreach (Records::collection($package->json(self::PHASE_9), 'sources', self::PHASE_9) as $source) {
            $code = Records::string($source['source_id'] ?? null);

            if ($code !== null) {
                $sources[$code] ??= $this->row($code, $source['title'] ?? null, $source['url'] ?? null, $source['era'] ?? null, $source['use'] ?? null, $source);
            }
        }

        if ($package->exists(self::PLAYER_KNOWLEDGE)) {
            foreach (Records::collection($package->json(self::PLAYER_KNOWLEDGE), 'sources', self::PLAYER_KNOWLEDGE) as $key => $source) {
                $code = Records::string($source['S-id'] ?? null) ?? (string) $key;
                $sources[$code] ??= $this->row($code, $source['Title / site'] ?? null, $source['URL'] ?? null, $source['Date'] ?? null, $source['Used for'] ?? null, $source);
            }
        }

        DB::table('sources')->delete();
        $report->count(ImportReport::SHARED, 'sources', $this->inserter->insert('sources', array_values($sources)));
    }

    /**
     * Rows of the markdown table whose first cell is an S-id.
     *
     * @return array<string, array<string, mixed>>
     */
    private function fromRegistry(DataPackage $package): array
    {
        $header = null;
        $sources = [];

        foreach (preg_split('/\R/', $package->text(self::REGISTRY)) ?: [] as $line) {
            if (! str_starts_with(trim($line), '|')) {
                continue;
            }

            $cells = array_map('trim', explode('|', trim(trim($line), '|')));

            if ($header === null) {
                $header = $cells;

                continue;
            }

            if (! preg_match('/^S-\d+$/', $cells[0])) {
                continue;
            }

            $record = [];
            foreach ($header as $index => $column) {
                $record[$column] = $cells[$index] ?? null;
            }

            $sources[$cells[0]] = $this->row($cells[0], $record['Source'] ?? null, $record['Reference'] ?? null, null, $record['Used for'] ?? null, $record);
        }

        if ($sources === []) {
            throw ImportException::inFile(self::REGISTRY, 'no S-xxx rows found');
        }

        return $sources;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function row(string $code, mixed $title, mixed $url, mixed $era, mixed $notes, array $data): array
    {
        $url = is_string($url) ? trim($url, ' `') : null;

        return [
            'source_code' => $code,
            'title' => is_string($title) && $title !== '' ? $title : $code,
            'url' => $url !== null && preg_match('#^https?://#', $url) ? mb_substr($url, 0, 2048) : null,
            'era' => is_string($era) ? mb_substr($era, 0, 128) : null,
            'notes' => is_string($notes) ? $notes : null,
            'data' => $data,
        ];
    }
}
