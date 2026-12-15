<?php
// SPDX-License-Identifier: BSD-3-Clause
// Copyright (c) 2026 WebTigers. Tiger™ and WebTigers™ are trademarks of WebTigers.

declare(strict_types=1);

namespace ComingSoon\Tests\Unit;

use Comingsoon_Plugin_Home;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Which guest paths get through the holding page. A request for a specific machine file — the agent and
 * crawler surface — must be answered by the site, never by the holding page (TIGER-576).
 */
#[CoversClass(Comingsoon_Plugin_Home::class)]
final class PassListTest extends TestCase
{
    private function allowed(string $path): bool
    {
        $m = new ReflectionMethod(Comingsoon_Plugin_Home::class, '_isAllowed');
        return (bool) $m->invoke(new Comingsoon_Plugin_Home(), trim($path, '/'));
    }

    /** @return array<string,array{string}> */
    public static function machinePaths(): array
    {
        return [
            'api-catalog'  => ['/.well-known/api-catalog'],
            'security.txt' => ['/.well-known/security.txt'],
            'acme'         => ['/.well-known/acme-challenge/abc123'],
            'robots'       => ['/robots.txt'],
            'llms'         => ['/llms.txt'],
            'sitemap'      => ['/sitemap.xml'],
            'api guide'    => ['/api/guide'],
            'api openapi'  => ['/api/openapi'],
            'api doc'      => ['/api/docs/AGENTS.md'],
            'login'        => ['/login'],
        ];
    }

    #[Test]
    #[DataProvider('machinePaths')]
    public function a_machine_file_is_never_walled(string $path): void
    {
        $this->assertTrue($this->allowed($path), $path . ' must reach the site, not the holding page');
    }

    /** @return array<string,array{string}> */
    public static function pagePaths(): array
    {
        return [
            'home'      => ['/'],
            'a page'    => ['/about'],
            'blog post' => ['/blog/hello-world'],
            'lookalike' => ['/well-known'],
        ];
    }

    #[Test]
    #[DataProvider('pagePaths')]
    public function a_page_view_is_walled(string $path): void
    {
        $this->assertFalse($this->allowed($path), $path . ' is a page view — the holding page answers it');
    }
}
