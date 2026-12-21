<?php

use FancySeo\FancySeo;
use FancySeo\JsonLd;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

it('renders the full server-side head block', function () {
    app(FancySeo::class)->for([
        'title' => 'react-fancy — Example',
        'description' => 'Tailwind v4 React primitives',
        'image' => '/og/react-fancy.png',
        'twitterSite' => '@particleacademy',
        'jsonLd' => [JsonLd::softwareSourceCode('react-fancy', 'https://example.test/p', 'https://github.com/x/react-fancy', ['programmingLanguage' => 'TypeScript'])],
    ]);
    $data = app(FancySeo::class)->forRequest(Request::create('https://example.test/packages/react-fancy'));

    $html = $this->blade('<x-fancy-seo::head :seo="$seo" />', ['seo' => $data]);

    $html->assertSee('<title inertia>react-fancy — Example</title>', false);
    $html->assertSee('name="description" content="Tailwind v4 React primitives"', false);
    $html->assertSee('rel="canonical" href="https://example.test/packages/react-fancy"', false);
    $html->assertSee('property="og:title" content="react-fancy — Example"', false);
    $html->assertSee('property="og:image" content="https://example.test/og/react-fancy.png"', false);
    $html->assertSee('name="twitter:card" content="summary_large_image"', false);
    $html->assertSee('name="twitter:site" content="@particleacademy"', false);
    $html->assertSee('name="robots" content="index, follow, max-image-preview:large"', false);
    $html->assertSee('application/ld+json', false);
    $html->assertSee('SoftwareSourceCode', false);
});

it('renders og/twitter image alt + dimensions and a CSP nonce', function () {
    app(FancySeo::class)->for([
        'title' => 'Card page',
        'image' => '/og/card.png',
        'imageAlt' => 'A Fancy UI social card',
        'imageWidth' => 1200,
        'imageHeight' => 630,
        'imageType' => 'image/png',
        'jsonLd' => [JsonLd::website('Example', 'https://example.test/')],
    ]);
    $data = app(FancySeo::class)->forRequest(Request::create('https://example.test/card'));

    $html = $this->blade('<x-fancy-seo::head :seo="$seo" nonce="abc123" />', ['seo' => $data]);

    $html->assertSee('property="og:image:alt" content="A Fancy UI social card"', false);
    $html->assertSee('property="og:image:width" content="1200"', false);
    $html->assertSee('property="og:image:height" content="630"', false);
    $html->assertSee('property="og:image:type" content="image/png"', false);
    $html->assertSee('name="twitter:image:alt" content="A Fancy UI social card"', false);
    $html->assertSee('application/ld+json" nonce="abc123"', false);
});

it('leaves out a JSON-LD node that has no JSON form, and keeps the rest', function () {
    app(FancySeo::class)->for([
        'title' => 'Mixed nodes',
        'jsonLd' => [
            ['@context' => 'https://schema.org', '@type' => 'Inf', 'n' => INF],
            JsonLd::website('Example', 'https://example.test/'),
            ['@context' => 'https://schema.org', '@type' => 'Bytes', 'name' => "\xFF"],
        ],
    ]);
    $data = app(FancySeo::class)->forRequest(Request::create('https://example.test/mixed'));

    $html = (string) $this->blade('<x-fancy-seo::head :seo="$seo" />', ['seo' => $data]);

    // No empty script tag for the two that cannot be encoded; the good one stays.
    expect($html)->not->toMatch('#<script type="application/ld\+json"[^>]*></script>#')
        ->and(substr_count($html, 'application/ld+json'))->toBe(1)
        ->and($html)->toContain('"@type":"WebSite"');
});

function headHtml(): string
{
    $data = app(FancySeo::class)->forRequest(Request::create('https://example.test/'));

    return Blade::render('<x-fancy-seo::head :seo="$seo" />', ['seo' => $data], deleteCachedView: true);
}

function llmsLink(): string
{
    return '<link rel="alternate" type="text/markdown" title="llms.txt" href="https://example.test/llms.txt">';
}

it('does not link to /llms.txt when nothing serves it', function () {
    // The package route is on by default, but with no llms() builder it 404s.
    expect(headHtml())->not->toContain('llms.txt');
});

it('links to /llms.txt once a builder is registered', function () {
    app(FancySeo::class)->llms(fn () => "# Example\n");

    expect(headHtml())->toContain(llmsLink());
});

it('does not link to the package route when it is switched off', function () {
    app(FancySeo::class)->llms(fn () => "# Example\n");
    app('router')->setRoutes(new RouteCollection);

    expect(headHtml())->not->toContain('llms.txt');
});

it('links to a /llms.txt the host routes itself', function () {
    app('router')->setRoutes(new RouteCollection);
    Route::get('llms.txt', fn () => "# host\n");

    expect(headHtml())->toContain(llmsLink());
});

it('follows the llms_link setting when it is set', function () {
    config()->set('fancy-seo.llms_link', true); // served elsewhere, e.g. public/llms.txt
    expect(headHtml())->toContain(llmsLink());

    config()->set('fancy-seo.llms_link', false);
    app(FancySeo::class)->llms(fn () => "# Example\n");
    expect(headHtml())->not->toContain('llms.txt');
});

it('renders noindex robots for a noindex page', function () {
    app(FancySeo::class)->for(['noindex' => true, 'title' => 'Admin']);
    $data = app(FancySeo::class)->forRequest(Request::create('https://example.test/admin'));

    $html = $this->blade('<x-fancy-seo::head :seo="$seo" />', ['seo' => $data]);

    $html->assertSee('name="robots" content="noindex, nofollow"', false);
});
