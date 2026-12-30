<?php

declare( strict_types=1 );

use ArtisanPackUI\Performance\Cache\PageCacheManager;
use ArtisanPackUI\Performance\Http\Middleware\PageCache;
use ArtisanPackUI\Performance\Support\MonitorDirectives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

beforeEach( function (): void {
    config( [ 'cache.default' => 'array' ] );
    config( [ 'artisanpack.performance.features.page_cache' => true ] );
    config( [ 'artisanpack.performance.page_cache.enabled' => true ] );
    config( [ 'artisanpack.performance.page_cache.driver' => 'array' ] );

    Cache::store( 'array' )->flush();

    Route::middleware( [ 'web', PageCache::class ] )->group( function (): void {
        Route::get( '/search', fn ( Request $request ) => isolationPage( e( $request->fullUrl() ) ) );
        Route::get( '/form', fn () => isolationPage( '<input name="_token" value="' . csrf_token() . '">' ) );
        Route::get( '/holds', fn () => isolationPage( str_replace( 'TOKEN', csrf_token(), config( 'isolation.body' ) ) ) );
    } );
} );

function isolationPage( string $body )
{
    return response( "<html>{$body}</html>", 200, [ 'Content-Type' => 'text/html' ] );
}

function visitAs( string $token, string $url ): TestResponse
{
    return test()->withSession( [ '_token' => $token ] )->get( $url );
}

function cacheState( TestResponse $response ): ?string
{
    return $response->headers->get( 'X-Page-Cache' );
}

it( 'keeps pages of different hosts apart', function (): void {
    $this->get( 'http://one.example/search' );
    $second = $this->get( 'http://two.example/search' );

    expect( cacheState( $second ) )->toBe( 'MISS' )
        ->and( $second->getContent() )->toContain( 'two.example' )
        ->and( cacheState( $this->get( 'http://two.example/search' ) ) )->toBe( 'HIT' );
} );

it( 'keeps pages of different schemes apart', function (): void {
    $this->get( 'http://one.example/search' );

    expect( cacheState( $this->get( 'https://one.example/search' ) ) )->toBe( 'MISS' );
} );

it( 'never answers one query string with the page of another', function (): void {
    $this->get( '/search?q=first' );

    expect( $this->get( '/search?q=second' )->getContent() )->toContain( 'q=second' )
        ->and( $this->get( '/search' )->getContent() )->not->toContain( 'q=' );
} );

it( 'skips the plain copy when a query parameter may change the page', function (): void {
    $this->get( '/search' );

    $response = $this->get( '/search?utm_source=mail&q=second' );

    expect( cacheState( $response ) )->toBeNull()
        ->and( $response->getContent() )->toContain( 'q=second' );
} );

it( 'serves the plain copy to tracking links, which never store one', function (): void {
    $this->get( '/search?utm_source=mail' );

    $plain = $this->get( '/search' );

    expect( cacheState( $plain ) )->toBe( 'MISS' )
        ->and( $plain->getContent() )->not->toContain( 'utm_source' )
        ->and( cacheState( $this->get( '/search?utm_source=mail' ) ) )->toBe( 'HIT' );
} );

it( 'uses the default list when a published config lacks the key', function (): void {
    $config = config( 'artisanpack.performance.page_cache' );
    unset( $config['ignore_query_params'] );
    config( [ 'artisanpack.performance.page_cache' => $config ] );

    $this->get( '/search' );

    expect( cacheState( $this->get( '/search?gclid=1' ) ) )->toBe( 'HIT' )
        ->and( cacheState( $this->get( '/search?q=1' ) ) )->toBeNull();
} );

it( 'stores a copy for each query string when that is turned on', function (): void {
    config( [ 'artisanpack.performance.page_cache.cache_query_strings' => true ] );

    $this->get( '/search?q=first' );
    $second = $this->get( '/search?q=second' );

    expect( cacheState( $second ) )->toBe( 'MISS' )
        ->and( $second->getContent() )->toContain( 'q=second' )
        ->and( cacheState( $this->get( '/search?q=first' ) ) )->toBe( 'HIT' );
} );

it( 'gives each visitor their own CSRF token', function (): void {
    $first  = str_repeat( 'a', 40 );
    $second = str_repeat( 'b', 40 );

    expect( visitAs( $first, '/form' )->getContent() )->toContain( $first );

    $response = visitAs( $second, '/form' );

    expect( cacheState( $response ) )->toBe( 'HIT' )
        ->and( $response->getContent() )->toContain( $second )
        ->and( $response->getContent() )->not->toContain( $first );
} );

it( 'never writes a CSRF token to the store', function (): void {
    $token = str_repeat( 'a', 40 );

    visitAs( $token, '/form' );

    $entry = Cache::store( 'array' )->get( app( PageCacheManager::class )->cacheKeyFor( Request::create( 'http://localhost/form' ) ) );

    expect( $entry )->toBeArray()
        ->and( serialize( $entry ) )->not->toContain( $token );
} );

it( 'uses a new marker for every entry', function (): void {
    $marker = function (): string {
        Cache::store( 'array' )->flush();
        visitAs( str_repeat( 'a', 40 ), '/form' );

        return Cache::store( 'array' )->get( app( PageCacheManager::class )->cacheKeyFor( Request::create( 'http://localhost/form' ) ) )['token_marker'];
    };

    expect( $marker() )->not->toBe( $marker() );
} );

it( 'treats a page with a token as a miss when there is no session', function (): void {
    visitAs( str_repeat( 'a', 40 ), '/form' );

    app( 'session' )->forget( '_token' );

    expect( app( PageCacheManager::class )->getCachedResponse( Request::create( 'http://localhost/form' ) ) )->toBeNull();
} );

it( 'fills in the token wherever Laravel, Livewire and this package put it', function ( string $body ): void {
    config( [ 'isolation.body' => $body ] );

    $first  = str_repeat( 'a', 40 );
    $second = str_repeat( 'b', 40 );

    visitAs( $first, '/holds' );
    $response = visitAs( $second, '/holds' );

    expect( cacheState( $response ) )->toBe( 'HIT' )
        ->and( $response->getContent() )->toBe( '<html>' . str_replace( 'TOKEN', $second, $body ) . '</html>' );
} )->with( [
    '@csrf'                  => [ '<input type="hidden" name="_token" value="TOKEN" autocomplete="off">' ],
    'two forms'              => [ '<input name="_token" value="TOKEN"><p title="a > b">x</p><INPUT VALUE=\'TOKEN\' name=_token />' ],
    'meta tag'               => [ '<meta name="csrf-token" content="TOKEN">' ],
    'Livewire script tag'    => [ '<script src="/livewire/livewire.js?id=1"  data-csrf="TOKEN" data-update-uri="/livewire/update" data-navigate-once="true"></script>' ],
    'Livewire configuration' => [ '<script  data-navigate-once="true">window.livewireScriptConfig = {"csrf":"TOKEN","uri":"\/livewire\/update"};</script>' ],
] );

it( 'fills in the token in the monitoring script', function (): void {
    config( [ 'isolation.body' => MonitorDirectives::renderConfigBlock( MonitorDirectives::buildConfig( [ 'csrfToken' => 'TOKEN' ] ) ) ] );

    visitAs( str_repeat( 'a', 40 ), '/holds' );
    $response = visitAs( str_repeat( 'b', 40 ), '/holds' );

    expect( cacheState( $response ) )->toBe( 'HIT' )
        ->and( $response->getContent() )->toContain( '"csrfToken":"' . str_repeat( 'b', 40 ) . '"' );
} );

it( 'never puts a token where a visitor planted theirs', function ( string $body ): void {
    config( [ 'isolation.body' => '<input name="_token" value="TOKEN">' . $body ] );

    $second = str_repeat( 'b', 40 );

    visitAs( str_repeat( 'a', 40 ), '/holds' );
    $response = visitAs( $second, '/holds' );

    // The page is made again, so this visitor's own page is all they get.
    expect( cacheState( $response ) )->toBe( 'MISS' )
        ->and( app( PageCacheManager::class )->getCachedResponse( Request::create( 'http://localhost/holds' ) ) )->toBeNull();
} )->with( [
    'image address'          => [ '<img src="https://evil.example/?t=TOKEN">' ],
    'link'                   => [ '<a href="https://evil.example/TOKEN">x</a>' ],
    'text'                   => [ '<p>TOKEN</p>' ],
    'field in an attribute'  => [ '<img src="https://evil.example/?<input name=\'_token\' value=\'TOKEN\'>">' ],
    'field in a comment'     => [ '<!-- <input name="_token" value="TOKEN"> -->' ],
    'field in a textarea'    => [ '<textarea><input name="_token" value="TOKEN"></textarea>' ],
    'other field'            => [ '<input name="q" value="TOKEN">' ],
    'part of a value'        => [ '<input name="_token" value="xTOKEN">' ],
    'other attribute'        => [ '<input name="_token" value="1" data-x=" value=\'TOKEN\' ">' ],
    'other meta tag'         => [ '<meta property="og:image" content="https://evil.example/TOKEN">' ],
    'other script'           => [ '<script>window.Laravel = {"csrfToken":"TOKEN"};</script>' ],
    'script address'         => [ '<script src="https://evil.example/TOKEN" data-csrf="TOKEN"></script>' ],
    'inside Livewire config' => [ '<script>window.livewireScriptConfig = {"csrf":"TOKEN","uri":"https://evil.example/TOKEN"};</script>' ],
    'unclosed tag'           => [ '<img src="https://evil.example/TOKEN' ],
] );
