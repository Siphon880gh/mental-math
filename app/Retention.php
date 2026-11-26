<?php

declare(strict_types=1);

namespace Reflex;

use Reflex\Catalog\Cases;
use Reflex\Catalog\Drills;
use Reflex\Catalog\Games;
use Reflex\Catalog\Guides;
use Reflex\Catalog\Scenarios;
use Reflex\Catalog\Tracks;

/**
 * Learning retention wiring (weng/.agents/skills/learning-retention).
 * The browser owns the state (reflex_core_progress_v1 → retention). PHP ships the unit catalog so
 * every page can show Mark complete, pace, streak, forecast, review, days-ago badges and the diary.
 * Unit ids reuse the existing resource keys (guide:, drill:, case:, scenario:, game:).
 */
final class Retention
{
    /**
     * Keys avoid the bare word "cases" so 404 pages never echo data/cases.json-looking JSON.
     *
     * @return array{guideUnits: list<array<string, mixed>>, drillUnits: list<array<string, mixed>>, caseUnits: list<array<string, mixed>>, scenarioUnits: list<array<string, mixed>>, gameUnits: list<array<string, mixed>>}
     */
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

        $scenarios = [];
        foreach (Scenarios::all() as $row) {
            $track = (string) ($row['track'] ?? '');
            $scenarios[] = ['id' => 'scenario:' . $row['id'], 'title' => 'Scenario: ' . (string) ($row['title'] ?? $row['id']), 'path' => ['Scenarios', Tracks::LABEL[$track] ?? $track]];
        }
        $games = [];
        foreach (Games::all() as $game) {
            $games[] = ['id' => 'game:' . $game['slug'], 'title' => 'Game: ' . $game['title'], 'path' => ['Mini-games']];
        }

        return ['guideUnits' => $guides, 'drillUnits' => $drills, 'caseUnits' => $cases, 'scenarioUnits' => $scenarios, 'gameUnits' => $games];
    }
}
