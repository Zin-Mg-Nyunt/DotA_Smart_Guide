<?php

namespace App\Domain\Admin;

use App\Models\Feedback;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Numbers of the admin stats page (HLD 4.7).
 */
final class AdminStats
{
    /**
     * @return array{users: array<string, int>, newUsers: array<string, list<array{label: string, count: int}>>, feedback: array<string, int>}
     */
    public function collect(): array
    {
        $total = User::query()->count();
        $verified = User::query()->whereNotNull('email_verified_at')->count();
        $google = User::query()->whereNotNull('google_id')->count();
        $byStatus = Feedback::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'users' => [
                'total' => $total,
                'verified' => $verified,
                'unverified' => $total - $verified,
                'google' => $google,
                'email' => $total - $google,
            ],
            'newUsers' => $this->newUsers(),
            'feedback' => array_combine(
                Feedback::STATUSES,
                array_map(fn (string $status): int => (int) ($byStatus[$status] ?? 0), Feedback::STATUSES),
            ),
        ];
    }

    /**
     * Sign-ups of the last 14 days, 8 weeks and 6 months, oldest first,
     * including the empty periods.
     *
     * @return array<string, list<array{label: string, count: int}>>
     */
    private function newUsers(): array
    {
        $today = CarbonImmutable::today();
        $periods = [
            'day' => [14, $today, 'subDays', 'Y-m-d'],
            'week' => [8, $today->startOfWeek(), 'subWeeks', 'Y-m-d'],
            'month' => [6, $today->startOfMonth(), 'subMonths', 'Y-m'],
        ];

        $dates = User::query()
            ->where('created_at', '>=', $today->startOfMonth()->subMonths(5))
            ->pluck('created_at')
            ->map(fn (mixed $date): CarbonImmutable => CarbonImmutable::parse($date));

        $result = [];

        foreach ($periods as $name => [$count, $current, $back, $format]) {
            $counts = $dates->countBy(fn (CarbonImmutable $date): string => match ($name) {
                'week' => $date->startOfWeek()->format($format),
                default => $date->format($format),
            });

            $result[$name] = array_map(
                function (int $ago) use ($current, $back, $format, $counts): array {
                    $label = $current->{$back}($ago)->format($format);

                    return ['label' => $label, 'count' => (int) $counts->get($label, 0)];
                },
                range($count - 1, 0),
            );
        }

        return $result;
    }
}
