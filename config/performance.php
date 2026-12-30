<?php

/**
 * ArtisanPack UI Performance configuration.
 *
 * Defines all settings for the Performance package including feature toggles,
 * image optimization, JavaScript/CSS optimization, resource hints, speculative
 * loading, HTML minification, caching, database optimization, monitoring,
 * alerts, dashboard, routes, and media library integration.
 *
 * All features are opt-in (disabled by default). Enable only what you need.
 *
 *
 * @author     Jacob Martella <me@jacobmartella.com>
 *
 * @since      1.0.0
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Feature Toggles
    |--------------------------------------------------------------------------
    |
    | Every feature in the Performance package is opt-in. Toggle on only the
    | features you intend to use. Each toggle has a matching environment
    | variable so toggles can be flipped per-environment without code changes.
    |
    */

    'features' => [
        'image_optimization' => env('PERF_IMAGE_OPTIMIZATION', false),
        'lazy_loading' => env('PERF_LAZY_LOADING', false),
        'script_optimization' => env('PERF_SCRIPT_OPTIMIZATION', false),
        'critical_css' => env('PERF_CRITICAL_CSS', false),
        'resource_hints' => env('PERF_RESOURCE_HINTS', false),
        'speculative_loading' => env('PERF_SPECULATIVE_LOADING', false),
        'html_minification' => env('PERF_HTML_MINIFICATION', false),
        'early_hints' => env('PERF_EARLY_HINTS', false),
        'page_cache' => env('PERF_PAGE_CACHE', false),
        'fragment_cache' => env('PERF_FRAGMENT_CACHE', false),
        'cache_warming' => env('PERF_CACHE_WARMING', false),
        'query_optimization' => env('PERF_QUERY_OPTIMIZATION', false),
        'monitoring' => env('PERF_MONITORING', false),
        'alerts' => env('PERF_ALERTS', false),
        'dashboard' => env('PERF_DASHBOARD', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Optimization
    |--------------------------------------------------------------------------
    |
    | Configure the image optimization pipeline including driver selection
    | (gd, imagick, cloudinary), format conversion targets, responsive image
    | sizes, lazy-loading behavior, fetchpriority handling, and dominant
    | color extraction.
    |
    */

    'images' => [
        'driver' => env('PERF_IMAGE_DRIVER', 'gd'),
        'queue' => env('PERF_IMAGE_QUEUE', 'default'),
        'formats' => [
            'webp' => ['enabled' => true, 'quality' => 80],
            'avif' => ['enabled' => true, 'quality' => 70],
        ],
        'sizes' => [320, 640, 768, 1024, 1280, 1920],
        'lazy_loading' => [
            'enabled' => true,
            'placeholder' => 'dominant_color',
            'threshold' => '200px',
        ],
        'fetchpriority' => [
            'auto_detect_lcp' => true,
        ],
        'dominant_color' => [
            'enabled' => true,
            'algorithm' => 'average',
            'cache_store' => null,
            'cache_ttl' => 0,
        ],
        'jobs' => [
            'tries' => 3,
            'backoff' => 30,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | JavaScript Optimization
    |--------------------------------------------------------------------------
    |
    | Defines the default script loading strategy and lists of scripts that
    | receive prioritized or deferred handling. Conditional loading strategies
    | allow scripts to load based on user interaction, viewport visibility,
    | or browser idle time.
    |
    */

    'javascript' => [
        'default_strategy' => 'defer',
        'priority_scripts' => [],
        'deferred_scripts' => [],
        'conditional_loading' => [
            'enabled' => true,
            'strategies' => ['interaction', 'visible', 'idle'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | CSS Optimization
    |--------------------------------------------------------------------------
    |
    | Configure critical CSS extraction (viewport size, caching) and whether
    | non-critical stylesheets should be loaded asynchronously.
    |
    */

    'css' => [
        'critical' => [
            'enabled' => true,
            'width' => 1300,
            'height' => 900,
            'cache' => true,
            'selectors' => [],
            'sources' => [],
        ],
        'async_loading' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Resource Hints
    |--------------------------------------------------------------------------
    |
    | Define preconnect, dns-prefetch, and preload origins/resources injected
    | into the document head. When `auto_generate` is true the package will
    | also detect candidate hints from rendered HTML.
    |
    */

    'resource_hints' => [
        'auto_generate' => true,
        'preconnect' => [],
        'dns_prefetch' => [],
        'preload' => [],
        'prefetch' => [],
        'exclude_routes' => ['admin/*', 'api/*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Speculative Loading
    |--------------------------------------------------------------------------
    |
    | Configure the Speculation Rules API integration. Eagerness controls how
    | aggressively the browser prefetches/prerenders candidate URLs.
    |
    */

    'speculative_loading' => [
        'enabled' => true,
        'prefetch' => [
            'eagerness' => 'moderate',
            'exclude_patterns' => ['/logout', '/admin/*', '*.pdf'],
        ],
        'prerender' => [
            'eagerness' => 'conservative',
            'limit' => 2,
            'include_patterns' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | HTML Minification
    |--------------------------------------------------------------------------
    |
    | Configure how the response body is minified before being sent to the
    | client. Routes and HTML elements listed in `exclude_*` are skipped to
    | preserve formatting where whitespace is significant.
    |
    */

    'html_minification' => [
        'enabled' => false,
        'remove_comments' => true,
        'remove_whitespace' => true,
        'preserve_line_breaks' => false,
        'exclude_routes' => ['admin/*', 'api/*'],
        'exclude_elements' => ['pre', 'code', 'textarea', 'script'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Early Hints (HTTP 103)
    |--------------------------------------------------------------------------
    |
    | Configure HTTP 103 Early Hints emission. When `auto_detect` is true the
    | package will attempt to derive hints from registered preloads and
    | critical scripts/styles in addition to `manual_hints`.
    |
    */

    'early_hints' => [
        'enabled' => false,
        'auto_detect' => true,
        'manual_hints' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page Caching
    |--------------------------------------------------------------------------
    |
    | Configure full-page caching. Use `exclude_routes` and `exclude_when` to
    | prevent caching of authenticated views or routes with flashed session
    | data. `vary_by` lists headers that should produce distinct cache keys.
    |
    */

    'page_cache' => [
        'enabled' => false,
        'driver' => env('PERF_PAGE_CACHE_DRIVER', 'file'),
        'ttl' => 3600,
        'exclude_routes' => ['admin/*', 'user/*'],
        'exclude_when' => ['authenticated', 'has_flash'],
        'vary_by' => ['Accept-Encoding'],
        'cache_query_strings' => false,
        // While `cache_query_strings` is off, requests with a query string
        // skip the cache. These parameters are the exception: they never
        // change the page, so such a request may be served the stored copy
        // of the plain address. It never stores one itself.
        'ignore_query_params' => [
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_term',
            'utm_content',
            'utm_id',
            'gclid',
            'gbraid',
            'wbraid',
            'dclid',
            'fbclid',
            'msclkid',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fragment Caching
    |--------------------------------------------------------------------------
    |
    | Configure fragment caching for expensive view partials. Fragments are
    | keyed independently and can be invalidated by tag.
    |
    */

    'fragment_cache' => [
        'enabled' => false,
        'driver' => env('PERF_FRAGMENT_CACHE_DRIVER', 'file'),
        'default_ttl' => 3600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Warming
    |--------------------------------------------------------------------------
    |
    | Configure background cache warming. The warmer issues HTTP requests to
    | the listed routes/URLs with optional inter-request delay to avoid
    | overloading the origin. Each request is bounded by `timeout` and
    | `connect_timeout` (seconds).
    |
    | Warming triggered from the admin dashboard is dispatched to the queue
    | on `connection` / `queue` so the app never requests itself inside a
    | web request. A `sync` or `deferred` connection is refused for that
    | reason, since both run the job in the same PHP worker — run
    | `php artisan perf:warm-cache` instead when no worker is available.
    |
    | The queued job's timeout is sized to the URL list (URLs x (`timeout` +
    | `delay_ms`) + 30s). Keep the queue connection's `retry_after` above
    | that for long lists so a pass isn't handed to a second worker.
    |
    */

    'cache_warming' => [
        'enabled' => false,
        'routes' => [],
        'urls' => [],
        'concurrent_requests' => 5,
        'delay_ms' => 100,
        'timeout' => 10,
        'connect_timeout' => 5,
        'connection' => env('PERF_CACHE_WARMING_CONNECTION'),
        'queue' => env('PERF_CACHE_WARMING_QUEUE', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Optimization
    |--------------------------------------------------------------------------
    |
    | Configure N+1 detection, slow query logging, and query result caching.
    | Slow queries above `threshold_ms` are optionally persisted to the
    | `performance_slow_queries` table with a retention window.
    |
    */

    'database' => [
        'n1_detection' => [
            'enabled' => false,
            'threshold' => 5,
            'log_channel' => 'performance',
            'notify' => false,
        ],
        'slow_query_logging' => [
            'enabled' => false,
            'threshold_ms' => 100,
            'log_channel' => 'performance',
            'store_in_database' => false,
            'retention_days' => 30,
        ],
        'query_cache' => [
            'enabled' => false,
            'driver' => env('PERF_QUERY_CACHE_DRIVER', 'redis'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance Monitoring
    |--------------------------------------------------------------------------
    |
    | Configure real user monitoring (RUM) collection. `sample_rate` controls
    | the percentage of users for whom metrics are recorded. Aggregated
    | metrics are stored according to `aggregation_interval` and pruned per
    | `retention_days`.
    |
    */

    'monitoring' => [
        'enabled' => true,
        'collect_web_vitals' => true,
        'endpoint' => env('PERF_MONITORING_ENDPOINT', '/api/performance/metrics'),
        'sample_rate' => 100,
        'store_raw_metrics' => false,
        'aggregation_interval' => 'hourly',
        'retention_days' => 90,
    ],

    /*
    |--------------------------------------------------------------------------
    | Alerting
    |--------------------------------------------------------------------------
    |
    | Configure alert dispatch for performance threshold breaches. Thresholds
    | are evaluated against aggregated metrics and dispatched through the
    | configured notification channels to the listed recipients.
    |
    */

    'alerts' => [
        'enabled' => false,
        'channels' => ['mail'],
        'thresholds' => [
            'LCP' => 4000,
            'FID' => 300,
            'CLS' => 0.25,
            'slow_queries' => 10,
        ],
        'recipients' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    |
    | Configure the performance dashboard UI. The dashboard is gated by an
    | ability name so applications can wire authorization through their own
    | policies.
    |
    */

    'dashboard' => [
        'enabled' => true,
        'route_prefix' => 'admin/performance',
        'middleware' => ['web', 'auth'],
        'gate' => 'view-performance-dashboard',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Configure the JSON API exposed by the dashboard. The API is consumed by
    | the bundled Livewire components and may be consumed externally for
    | custom dashboards.
    |
    */

    'routes' => [
        'enabled' => true,
        'api_prefix' => 'api/performance',
        // Middleware for the stateless public endpoints (metrics ingest).
        'api_middleware' => ['api'],
        // Middleware for the admin JSON API endpoints. Needs session
        // support because the recommendations panel persists dismissals
        // to the session. Applies to /admin/* under the api_prefix.
        'admin_middleware' => [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ],
        // Middleware for the AI JSON API endpoints under /ai/*. These
        // dispatch to paid LLM providers, so the default gates them behind
        // Sanctum + the `performance.ai.use` Gate. Hosts using a different
        // guard (e.g. web-session) can override — the Gate check still runs.
        'ai_middleware' => ['api', 'auth:sanctum'],
        'api_throttle' => env('PERF_API_THROTTLE', '60,1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Media Library Integration
    |--------------------------------------------------------------------------
    |
    | When the artisanpack-ui/media-library package is installed, the
    | Performance package can automatically optimize uploaded images and
    | generate modern format variants.
    |
    */

    'media_library_integration' => [
        'enabled' => true,
        'optimize_on_upload' => true,
        'generate_formats_on_upload' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | UI Customization
    |--------------------------------------------------------------------------
    |
    | Override the layout, tab visibility, chart appearance, and theme
    | used by the dashboard. Publish the templates via
    | `php artisan vendor:publish --tag=performance-views` to customize
    | markup; publish the base stylesheet via
    | `php artisan vendor:publish --tag=performance-css` to override
    | the CSS custom properties.
    |
    */

    'ui' => [
        'layout' => 'performance::dashboard.layouts.app',
        'theme' => 'default',
        'tabs' => [
            'overview' => true,
            'pages' => true,
            'images' => true,
            'cache' => true,
            'queries' => true,
            'recommendations' => true,
        ],
        'chart' => [
            'library_url' => 'https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js',
            'colors' => [
                'good' => '#22c55e',
                'needs_improvement' => '#f59e0b',
                'poor' => '#ef4444',
            ],
            'legend' => true,
            'animation' => true,
        ],
        'recommendations' => [
            'max_per_type' => 5,
            'show_dismissed_counter' => true,
            // Minimum sample_count per metric cohort before it becomes a
            // recommendation. Filters out low-traffic noise. Set to 1 on
            // staging or low-traffic environments where every poor sample
            // matters.
            'min_samples' => 10,
        ],
    ],

];
