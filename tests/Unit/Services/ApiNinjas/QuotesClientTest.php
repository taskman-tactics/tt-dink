<?php

use App\Enums\QuoteCategory;
use App\Services\ApiNinjas\Quote;
use App\Services\ApiNinjas\QuotesClient;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

it('returns mapped quotes from the randomquotes endpoint', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.api-ninjas.com/v2/randomquotes*' => Http::response([
            [
                'quote' => 'Always remember, success leaves clues.',
                'author' => 'John Patrick Hickey',
                'work' => 'On The Journey To Achievement',
                'categories' => ['wisdom', 'inspirational'],
            ],
        ]),
    ]);

    config([
        'services.api_ninjas.key' => 'test-key',
        'services.api_ninjas.base_url' => 'https://api.api-ninjas.com',
    ]);

    $quotes = app(QuotesClient::class)->random(
        categories: [QuoteCategory::Wisdom, 'success'],
        excludeCategories: [QuoteCategory::Love],
        author: 'Einstein',
        work: 'War',
        limit: 1,
    );

    expect($quotes)->toHaveCount(1)
        ->and($quotes->first())->toBeInstanceOf(Quote::class)
        ->and($quotes->first()->quote)->toBe('Always remember, success leaves clues.')
        ->and($quotes->first()->author)->toBe('John Patrick Hickey')
        ->and($quotes->first()->work)->toBe('On The Journey To Achievement')
        ->and($quotes->first()->categories)->toBe(['wisdom', 'inspirational']);

    Http::assertSent(function (Request $request): bool {
        return $request->hasHeader('X-Api-Key', 'test-key')
            && $request->url() === 'https://api.api-ninjas.com/v2/randomquotes?categories=wisdom%2Csuccess&exclude_categories=love&author=Einstein&work=War&limit=1';
    });
});

it('returns a single random quote', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.api-ninjas.com/v2/randomquotes*' => Http::response([
            [
                'quote' => 'Goals want to realize themselves.',
                'author' => 'Zoltan Andrejkovics',
                'work' => 'The Invisible Game',
                'categories' => ['inspirational'],
            ],
        ]),
    ]);

    config([
        'services.api_ninjas.key' => 'test-key',
        'services.api_ninjas.base_url' => 'https://api.api-ninjas.com',
    ]);

    $quote = app(QuotesClient::class)->randomOne(categories: [QuoteCategory::Inspirational]);

    expect($quote->quote)->toBe('Goals want to realize themselves.')
        ->and($quote->author)->toBe('Zoltan Andrejkovics');

    Http::assertSent(function (Request $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return ($query['limit'] ?? null) === '1'
            && ($query['categories'] ?? null) === 'inspirational';
    });
});

it('throws when the api responds with an error status', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.api-ninjas.com/v2/randomquotes*' => Http::response(['error' => 'Invalid API Key.'], 400),
    ]);

    config([
        'services.api_ninjas.key' => 'bad-key',
        'services.api_ninjas.base_url' => 'https://api.api-ninjas.com',
    ]);

    app(QuotesClient::class)->random();
})->throws(RequestException::class);
