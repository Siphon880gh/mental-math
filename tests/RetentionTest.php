<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Reflex\App;
use Reflex\Http\Request;
use Reflex\Retention;

final class RetentionTest extends TestCase
{
    public function testCatalogReusesResourceKeysAndHasCategories(): void
    {
        $cat = Retention::catalog();
        $this->assertNotEmpty($cat['guideUnits']);
        $this->assertStringStartsWith('guide:', $cat['guideUnits'][0]['id']);
        $this->assertStringStartsWith('drill:', $cat['drillUnits'][0]['id']);
        $this->assertStringStartsWith('case:', $cat['caseUnits'][0]['id']);
        $this->assertSame('Cases', $cat['caseUnits'][0]['path'][0]);
        $ids = array_column(array_merge($cat['guideUnits'], $cat['drillUnits'], $cat['caseUnits']), 'id');
        $this->assertSame(count($ids), count(array_unique($ids)), 'every unit id is unique');
    }

    public function testEveryPageShipsCatalogCoreAndDiaryNav(): void
    {
        $html = App::handle(Request::get('/track-a', []))->body;
        $this->assertSame(1, substr_count($html, 'id="rt-catalog"'));
        $this->assertStringContainsString('js/retention-core.js', $html);
        $this->assertStringContainsString('%2Fdiary', $html);
    }

    public function testDiaryRoute(): void
    {
        $res = App::handle(Request::get('/diary', []));
        $this->assertStringContainsString('id="rt-diary"', $res->body);
        $this->assertStringContainsString('aria-current="page"', $res->body);
    }
}
