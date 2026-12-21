<?php

use FancySeo\FancySeo;
use FancySeo\SitemapBuilder;

// Every member of a sitemap <url> is text from a provider, and a provider's
// values can come from a database. Each is escaped where it is printed, or a
// lastmod like `</lastmod><loc>…` writes its own elements into the document.

it('escapes lastmod, changefreq and priority in /sitemap.xml', function () {
    app(FancySeo::class)->sitemap(function ($map): void {
        $map->add('/', '<p>', 'a&b', '</lastmod><loc>https://evil.example/</loc><lastmod>');
    });

    $body = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($body)
        ->toContain('<lastmod>&lt;/lastmod&gt;&lt;loc&gt;https://evil.example/&lt;/loc&gt;&lt;lastmod&gt;</lastmod>')
        ->toContain('<changefreq>a&amp;b</changefreq><priority>&lt;p&gt;</priority>')
        ->not->toContain('<loc>https://evil.example/</loc>');

    // And the document is well-formed: exactly one <url>, one <loc>.
    $xml = simplexml_load_string($body);
    expect($xml)->not->toBeFalse()
        ->and(count($xml->url))->toBe(1)
        ->and((string) $xml->url[0]->loc)->toBe('https://example.test/');
});

it('escapes lastmod, changefreq and priority in SitemapBuilder::toXml()', function () {
    $xml = (new SitemapBuilder('https://example.test'))
        ->add('/', '<p>', 'a&b', '</lastmod><loc>x')
        ->toXml();

    expect($xml)
        ->toContain('<lastmod>&lt;/lastmod&gt;&lt;loc&gt;x</lastmod>')
        ->toContain('<changefreq>a&amp;b</changefreq><priority>&lt;p&gt;</priority>')
        ->and(simplexml_load_string($xml))->not->toBeFalse();
});

it('prints ordinary sitemap values unchanged', function () {
    $xml = (new SitemapBuilder('https://example.test'))
        ->add('/a', '0.8', 'daily', '2026-12-21')
        ->toXml();

    expect($xml)->toContain('  <url><loc>https://example.test/a</loc><lastmod>2026-12-21</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>'."\n");
});
