<?php

declare(strict_types=1);

namespace Reflex;

use Reflex\Catalog\Cases;
use Reflex\Catalog\Drills;
use Reflex\Catalog\Guides;
use Reflex\Catalog\Tracks;

/**
 * Learning retention wiring (weng/.agents/skills/learning-retention).
 * The browser owns the state (reflex_core_progress_v1 → retention). PHP ships the unit catalog so
 * every page can show Mark complete, pace, streak, forecast, review, days-ago badges and the diary.
 * Unit ids reuse the existing resource keys (guide:, drill:, case:).
 */
final class Retention
{
    /** @return array{guides: list<array<string, mixed>>, drills: list<array<string, mixed>>, cases: list<array<string, mixed>>} */
    public static function catalog(): array
    {
        $guides = [];
        foreach (['quick', 'stakeholder'] as $track) {
            foreach (Guides::forTrack($track) as $g) {
                $guides[] = ['id' => 'guide:' . $g['slug'], 'title' => (string) $g['title'], 'path' => [Tracks::LABEL[$track]]];
            }
        }
        $drills = [];
        foreach (Drills::groups() as $group) {
            $drills[] = ['id' => 'drill:' . $group['id'], 'title' => 'Drill: ' . $group['title'], 'path' => ['Drills']];
        }
        $packs = [];
        foreach (Cases::packs() as $pack) {
            $packs[$pack['id']] = (string) $pack['title'];
        }
        $cases = [];
        foreach (Cases::all() as $case) {
            $pack = $packs[$case['packId']] ?? (string) $case['packId'];
            $cases[] = ['id' => 'case:' . $case['id'], 'title' => 'Case: ' . $pack . ' · ' . $case['id'], 'path' => ['Cases', $pack]];
        }

        return ['guides' => $guides, 'drills' => $drills, 'cases' => $cases];
    }
}
