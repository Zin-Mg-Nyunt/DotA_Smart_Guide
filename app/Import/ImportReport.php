<?php

namespace App\Import;

/**
 * Row counts and warnings of one import run, grouped by scope (a version code
 * or "shared").
 */
final class ImportReport
{
    public const string SHARED = 'shared';

    private const int MAX_WARNINGS = 500;

    /** @var array<string, array<string, int>> */
    private array $counts = [];

    /** @var list<string> */
    private array $warnings = [];

    private int $warningCount = 0;

    public function count(string $scope, string $table, int $rows): void
    {
        $this->counts[$scope][$table] = ($this->counts[$scope][$table] ?? 0) + $rows;
    }

    public function warn(string $scope, string $message): void
    {
        $this->warningCount++;

        if (count($this->warnings) < self::MAX_WARNINGS) {
            $this->warnings[] = "[{$scope}] {$message}";
        }
    }

    /** @return array<string, array<string, int>> */
    public function counts(): array
    {
        return $this->counts;
    }

    /** @return list<string> */
    public function warnings(): array
    {
        return $this->warnings;
    }

    public function warningCount(): int
    {
        return $this->warningCount;
    }
}
