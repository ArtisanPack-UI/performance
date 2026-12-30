<?php

declare( strict_types=1 );

use ArtisanPackUI\Performance\Cache\PageCacheManager;
use ArtisanPackUI\Performance\Http\Middleware\PageCache;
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
