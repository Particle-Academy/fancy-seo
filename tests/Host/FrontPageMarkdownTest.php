<?php

use FancySeo\FancySeo;

/*
| `/.md` is the front page's Markdown: the renderer is asked for `/`, as it is
| for every other page, and a null answer is a 404 like any other.
*/

it('serves the front page Markdown at /.md', function () {
    app(FancySeo::class)->markdownUsing(fn (string $path) => $path === '/' ? "# home\n" : null);

    $res = $this->get('/.md');

    $res->assertOk();
    expect($res->headers->get('Content-Type'))->toContain('text/markdown');
    $res->assertContent("# home\n");
});

it('404s /.md when the front page has no Markdown', function () {
    app(FancySeo::class)->markdownUsing(fn (string $path) => null);

    $this->get('/.md')->assertNotFound();
});

it('serves /.md under route:cache too', function () {
    app(FancySeo::class)->markdownUsing(fn (string $path) => $path === '/' ? "# home\n" : null);
    $router = app('router');
    $router->setCompiledRoutes($router->getRoutes()->compile());

    $this->get('/.md')->assertOk()->assertContent("# home\n");
});
