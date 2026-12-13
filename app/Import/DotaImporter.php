<?php

namespace App\Import;

use App\Domain\Catalog\DatasetRevision;
use App\Import\Importers\AbilityImporter;
use App\Import\Importers\EngineConfigImporter;
use App\Import\Importers\HeroBuildClaimImporter;
use App\Import\Importers\HeroBuildImporter;
use App\Import\Importers\HeroImporter;
use App\Import\Importers\HeroKnowledgeImporter;
use App\Import\Importers\ItemImporter;
use App\Import\Importers\ItemUsageImporter;
use App\Import\Importers\MatchupImporter;
use App\Import\Importers\MechanicsImporter;
use App\Import\Importers\RecipeImporter;
use App\Import\Importers\SharedImporter;
use App\Import\Importers\ShopImporter;
use App\Import\Importers\SituationalRuleImporter;
use App\Import\Importers\SourceImporter;
use App\Import\Importers\VersionChangeImporter;
use App\Import\Importers\VersionImporter;
use App\Models\DatasetImport;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Runs dota:import: manifest check, shared data, then one transaction per
 * map version (delete that version's knowledge rows, insert fresh, commit).
 * A failed version leaves its previous data in place. User tables (users,
 * feedback) are never touched.
 */
final readonly class DotaImporter
{
    /** @var list<class-string<SharedImporter>> */
    private const array SHARED = [
        SourceImporter::class,
        EngineConfigImporter::class,
        VersionChangeImporter::class,
    ];

    /** @var list<class-string<VersionImporter>> in HLD 7.1 order */
    private const array PER_VERSION = [
        HeroImporter::class,
        AbilityImporter::class,
        HeroKnowledgeImporter::class,
        ItemImporter::class,
        ShopImporter::class,
        RecipeImporter::class,
        HeroBuildImporter::class,
        HeroBuildClaimImporter::class,
        SituationalRuleImporter::class,
        ItemUsageImporter::class,
        MatchupImporter::class,
        MechanicsImporter::class,
    ];

    /**
     * Version tables, children first. Rows without game_version_id
     * (hero_abilities, shop_items, recipe_components) go by cascade.
     */
    private const array VERSION_TABLES = [
        'hero_matchups',
        'item_usage',
        'situational_rules',
        'hero_build_claims',
        'hero_builds',
        'recipes',
        'shops',
        'mechanics',
        'hero_knowledge',
        'heroes',
        'abilities',
        'items',
    ];

    private const int LOCK_SECONDS = 3600;

    public function __construct(
        private Container $container,
        private ManifestVerifier $verifier,
        private IconCopier $iconCopier,
        private DatasetRevision $revision,
    ) {}

    public function run(ImportOptions $options): ImportReport
    {
        $lock = Cache::lock('dota:import', self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw new ImportException('Another dota:import is running.');
        }

        try {
            return $this->runLocked($options);
        } finally {
            $lock->release();
        }
    }

    private function runLocked(ImportOptions $options): ImportReport
    {
        $package = new DataPackage($options->path);
        $manifest = $this->verifier->verify($package);
        $versions = $this->versions($package, $options->versions);
        $report = new ImportReport;

        if ($options->dryRun) {
            DB::beginTransaction();

            try {
                $this->importAll($package, $versions, $report);
            } finally {
                DB::rollBack();
            }

            return $report;
        }

        $run = DatasetImport::create([
            'manifest_built_at' => $manifest->builtAt,
            'manifest_sha256' => $manifest->sha256,
            'files' => $manifest->fileCount(),
            'versions' => $versions,
            'status' => DatasetImport::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        try {
            $icons = $this->importAll($package, $versions, $report);
            $this->iconCopier->copy($package, $icons, (string) config('dota.icons_path'));
            $this->revision->bump();
        } catch (Throwable $e) {
            $run->update([
                'status' => DatasetImport::STATUS_FAILED,
                'counts' => $report->counts(),
                'warnings' => $report->warnings(),
                'error' => mb_substr($e->getMessage(), 0, 4000),
                'finished_at' => now(),
            ]);

            throw $e;
        }

        $run->update([
            'status' => DatasetImport::STATUS_SUCCEEDED,
            'counts' => $report->counts(),
            'warnings' => $report->warnings(),
            'finished_at' => now(),
        ]);

        return $report;
    }

    /**
     * @param  list<string>  $versions
     * @return list<string> icon files to copy
     */
    private function importAll(DataPackage $package, array $versions, ImportReport $report): array
    {
        DB::transaction(function () use ($package, $report): void {
            foreach (self::SHARED as $class) {
                $this->container->make($class)->import($package, $report);
            }
        });

        $icons = [];
        foreach ($versions as $version) {
            $icons = [...$icons, ...$this->importVersion($package, VersionLayout::for($version), $report)];
        }

        return $icons;
    }

    /**
     * @return list<string> icon files used by this version
     */
    private function importVersion(DataPackage $package, VersionLayout $layout, ImportReport $report): array
    {
        $icons = IconCatalog::load($package, $layout);

        DB::transaction(function () use ($package, $layout, $icons, $report): void {
            $gameVersionId = $this->upsertGameVersion($layout->version);

            foreach (self::VERSION_TABLES as $table) {
                DB::table($table)->where('game_version_id', $gameVersionId)->delete();
            }

            $context = new ImportContext($package, $layout, $icons, $gameVersionId, $report);

            foreach (self::PER_VERSION as $class) {
                $this->container->make($class)->import($context);
            }
        });

        $icons->useAttributeIcons();

        if ($icons->missingFiles() > 0) {
            $report->warn($layout->version, "{$icons->missingFiles()} icon files listed in the icon index are not in the package; those rows have no icon");
        }

        return $icons->usedFiles();
    }

    private function upsertGameVersion(string $code): int
    {
        /** @var array<string, array{label?: string}> $configured */
        $configured = config('dota.versions', []);
        $sort = array_search($code, array_keys($configured), true);

        DB::table('game_versions')->upsert([[
            'code' => $code,
            'label' => $configured[$code]['label'] ?? $code,
            'is_default' => $code === config('dota.default_version'),
            'sort' => $sort === false ? 99 : $sort,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['code'], ['label', 'is_default', 'sort', 'updated_at']);

        return (int) DB::table('game_versions')->where('code', $code)->value('id');
    }

    /**
     * @param  list<string>  $requested
     * @return list<string>
     */
    private function versions(DataPackage $package, array $requested): array
    {
        $present = array_values(array_filter(
            VersionLayout::knownVersions(),
            fn (string $version): bool => VersionLayout::isPresentIn($package, $version),
        ));

        if ($requested === []) {
            if ($present === []) {
                throw new ImportException('The package contains no known map version.');
            }

            return $present;
        }

        foreach ($requested as $version) {
            VersionLayout::for($version);

            if (! in_array($version, $present, true)) {
                throw new ImportException("Version {$version} is not in the package.");
            }
        }

        return array_values(array_unique($requested));
    }
}
