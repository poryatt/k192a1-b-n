<?php

namespace App\Support;

use App\Support\PrototypeProgress\Features;
use App\Support\PrototypeProgress\Gates;
use App\Support\PrototypeProgress\WaveFive;
use App\Support\PrototypeProgress\WaveFour;
use App\Support\PrototypeProgress\WaveOne;
use App\Support\PrototypeProgress\WaveThree;
use App\Support\PrototypeProgress\WaveTwo;
use App\Support\PrototypeProgress\WaveZero;

final class PrototypeProgress
{
    /** @var array<string, array{group: string, label: string}> */
    public const STATUSES = [
        'done' => ['group' => 'done', 'label' => 'انجام‌شده'],
        'review' => ['group' => 'active', 'label' => 'در بازبینی'],
        'ready' => ['group' => 'active', 'label' => 'آمادهٔ شروع'],
        'todo' => ['group' => 'todo', 'label' => 'شروع‌نشده'],
        'blocked' => ['group' => 'blocked', 'label' => 'مسدود'],
    ];

    /** @var array<string, string> */
    public const GROUPS = [
        'done' => 'انجام‌شده',
        'active' => 'در حال انجام',
        'todo' => 'انجام‌نشده',
        'blocked' => 'مسدود',
    ];

    /**
     * Curated status of the non-production prototype shown on /dashboard/progress.
     *
     * Keep aligned with spliter/STATUS.md and docs/handoff/CURRENT_STATE.md whenever a
     * task is started, reviewed or merged. This is repository progress, not a claim
     * that any feature is production-ready or that any gate has passed.
     *
     * @return array<string, mixed>
     */
    public static function overview(): array
    {
        $phases = array_map([self::class, 'decoratePhase'], [
            WaveZero::data(),
            WaveOne::data(),
            WaveTwo::data(),
            WaveThree::data(),
            WaveFour::data(),
            WaveFive::data(),
        ]);

        $features = array_map([self::class, 'decorateFeature'], Features::data());
        $gates = array_map([self::class, 'decorateGate'], Gates::data());

        $totals = ['done' => 0, 'active' => 0, 'todo' => 0, 'blocked' => 0];
        $taskTotal = 0;

        foreach ($phases as $phase) {
            foreach ($totals as $group => $_) {
                $totals[$group] += $phase['counts'][$group];
            }
            $taskTotal += $phase['task_total'];
        }

        $donePercent = $taskTotal > 0 ? (int) round($totals['done'] / $taskTotal * 100) : 0;

        return [
            'baseline' => '9051e6b',
            'updated' => '1405/09/24',
            'summary' => [
                ...$totals,
                'total' => $taskTotal,
                'done_percent' => $donePercent,
            ],
            'groups' => self::GROUPS,
            'statuses' => self::STATUSES,
            'phases' => $phases,
            'features' => $features,
            'gates' => $gates,
            'task_index' => self::taskIndex($phases),
            'feature_index' => self::featureIndex($features),
        ];
    }

    /**
     * @param  array<string, mixed>  $phase
     * @return array<string, mixed>
     */
    private static function decoratePhase(array $phase): array
    {
        $counts = ['done' => 0, 'active' => 0, 'todo' => 0, 'blocked' => 0];

        $phase['tasks'] = array_map(function (array $task): array {
            $status = self::STATUSES[$task['status']] ?? self::STATUSES['todo'];
            $task['group'] = $status['group'];
            $task['status_label'] = $status['label'];
            $task['subitems'] = array_map(function (array $item): array {
                $state = self::STATUSES[$item['state']] ?? self::STATUSES['todo'];
                $item['group'] = $state['group'];
                $item['state_label'] = $state['label'];

                return $item;
            }, $task['subitems']);

            return $task;
        }, $phase['tasks']);

        foreach ($phase['tasks'] as $task) {
            $counts[$task['group']]++;
        }

        $total = count($phase['tasks']);
        $phase['counts'] = $counts;
        $phase['task_total'] = $total;
        $phase['done_percent'] = $total > 0 ? (int) round($counts['done'] / $total * 100) : 0;
        $phase['status_label'] = match ($phase['status']) {
            'done' => 'انجام‌شده',
            'progress' => 'در جریان',
            'blocked' => 'مسدود',
            default => 'شروع‌نشده',
        };

        return $phase;
    }

    /**
     * @param  array<string, mixed>  $feature
     * @return array<string, mixed>
     */
    private static function decorateFeature(array $feature): array
    {
        $status = self::STATUSES[$feature['status']] ?? self::STATUSES['todo'];
        $feature['group'] = $status['group'];
        $feature['status_label'] = $status['label'];
        $feature['subitems'] = array_map(function (array $item): array {
            $state = self::STATUSES[$item['state']] ?? self::STATUSES['todo'];
            $item['group'] = $state['group'];
            $item['state_label'] = $state['label'];

            return $item;
        }, $feature['subitems']);

        return $feature;
    }

    /**
     * @param  array<string, mixed>  $gate
     * @return array<string, mixed>
     */
    private static function decorateGate(array $gate): array
    {
        $gate['status_label'] = match ($gate['status']) {
            'passed' => 'عبورکرده',
            'blocked' => 'مسدود',
            default => 'باز',
        };

        return $gate;
    }

    /**
     * @param  list<array<string, mixed>>  $phases
     * @return list<array<string, mixed>>
     */
    private static function taskIndex(array $phases): array
    {
        $index = [];

        foreach ($phases as $phase) {
            foreach ($phase['tasks'] as $task) {
                $text = implode(' ', [
                    $task['id'],
                    $task['title'],
                    $phase['id'],
                    $phase['title'],
                    $task['what'],
                    $task['why'],
                    $task['evidence'] ?? '',
                    ...array_column($task['subitems'], 'label'),
                ]);

                $index[] = [
                    'id' => $task['id'],
                    'phase' => $phase['id'],
                    'group' => $task['group'],
                    'text' => $text,
                ];
            }
        }

        return $index;
    }

    /**
     * @param  list<array<string, mixed>>  $features
     * @return list<array<string, mixed>>
     */
    private static function featureIndex(array $features): array
    {
        return array_map(function (array $feature): array {
            $text = implode(' ', [
                $feature['id'],
                $feature['title'],
                $feature['summary'],
                $feature['evidence'] ?? '',
                ...array_column($feature['subitems'], 'label'),
            ]);

            return [
                'id' => $feature['id'],
                'group' => $feature['group'],
                'text' => $text,
            ];
        }, $features);
    }
}
