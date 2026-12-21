<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Site defaults
    |--------------------------------------------------------------------------
    | The baseline applied to every page. Per-route resolvers + a controller's
    | `FancySeo::for([...])` override these. `url` falls back to config('app.url').
    */
    'site_name' => env('FANCY_SEO_SITE_NAME', config('app.name', 'Laravel')),
    'url' => env('FANCY_SEO_URL', config('app.url')),
    'title' => null,            // default <title>; null → site_name
    'description' => null,      // default meta description
    'image' => null,           // default og/twitter image (absolute or root-relative)
    'image_alt' => null,        // og:image:alt / twitter:image:alt (accessible card text)
    'image_width' => null,      // og:image:width (px) — set when the default card has fixed dims
    'image_height' => null,     // og:image:height (px)
    'image_type' => null,       // og:image:type MIME (e.g. image/png) — helps scrapers trust the card
    'locale' => 'en_US',
    'type' => 'website',        // default og:type
    'twitter_site' => null,     // @handle for twitter:site
    'theme_color' => null,      // <meta name="theme-color">

    /*
    |--------------------------------------------------------------------------
    | Indexing
    |--------------------------------------------------------------------------
    | `robots` is the default <meta name="robots"> for indexable pages.
    | `noindex_routes` are route-name patterns ('admin.*') always set noindex.
    */
    'robots' => 'index, follow, max-image-preview:large',
    'noindex_robots' => 'noindex, nofollow',
    'noindex_routes' => [],

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    | Optional nonce applied to the inline JSON-LD <script> tags so a strict
    | `script-src 'nonce-…'` CSP doesn't drop your structured data. Leave null
    | when you don't run a CSP. For a per-request nonce, pass it to the head
    | component instead: <x-fancy-seo::head :nonce="$cspNonce" />.
    */
    'csp_nonce' => null,

    /*
    |--------------------------------------------------------------------------
    | llms.txt link
    |--------------------------------------------------------------------------
    | Whether every page's head links to /llms.txt. null (the default) links
    | only when a route serves it: yours, or fancy-seo's once FancySeo::llms()
    | has a builder. Set true when the file is served outside Laravel (e.g.
    | public/llms.txt), false to never link.
    */
    'llms_link' => null,

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    | Auto-register the discovery routes (sitemap.xml, robots.txt, llms.txt,
    | llms-full.txt, .well-known/security.txt, humans.txt). Disable any you
    | serve yourself. `markdown` enables the per-page `{path}.md` route.
    */
    'routes' => [
        'enabled' => true,
        'sitemap' => true,
        'robots' => true,
        'llms' => true,
        'security' => true,
        'humans' => true,
        'markdown' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | robots.txt
    |--------------------------------------------------------------------------
    | Paths every user-agent (incl. the welcomed AI bots) must not crawl, and
    | the AI/LLM crawler user-agents explicitly allowed (we WANT to be ingested).
    */
    'robots_txt' => [
        'disallow' => ['/admin', '/login', '/logout'],
        'ai_bots' => [
            'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-Web',
            'anthropic-ai', 'PerplexityBot', 'Google-Extended', 'Applebot-Extended',
            'CCBot', 'Amazonbot', 'Meta-ExternalAgent', 'cohere-ai',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | well-known
    |--------------------------------------------------------------------------
    */
    'security_txt' => [
        'contact' => env('FANCY_SEO_SECURITY_CONTACT'),   // e.g. mailto:security@example.com
        'languages' => 'en',
    ],
];
