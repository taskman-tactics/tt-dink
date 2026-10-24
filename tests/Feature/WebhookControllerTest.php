<?php

use App\Enums\DinkStatus;
use App\Enums\DinkType;
use App\Models\Dink;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;

uses(LazilyRefreshDatabase::class);

it('forwards death webhooks with a death quote while storing the original description', function () {
    Http::preventStrayRequests();

    Http::fake([
        'api.api-ninjas.com/v2/randomquotes*' => Http::response([
            [
                'quote' => 'Death is nothing to us.',
                'author' => 'Epicurus',
                'work' => '',
                'categories' => ['death'],
            ],
        ]),
        'https://discord.example/webhook' => Http::response(['ok' => true]),
    ]);

    config([
        'webhooks.notify_method' => 'forward',
        'webhooks.death.url' => 'https://discord.example/webhook',
        'services.api_ninjas.key' => 'test-key',
        'services.api_ninjas.base_url' => 'https://api.api-ninjas.com',
    ]);

    $originalDescription = 'You have died.';
    $payload = deathWebhookPayload($originalDescription);

    $this->postJson(route('webhook'), $payload)->assertSuccessful();

    $dink = Dink::query()->sole();

    expect($dink->type)->toBe(DinkType::Death->value)
        ->and($dink->status)->toBe(DinkStatus::Forwarded)
        ->and($dink->embeds[0]['description'])->toBe($originalDescription);

    Http::assertSent(function (Request $request): bool {
        if ($request->url() !== 'https://discord.example/webhook') {
            return false;
        }

        $body = $request->data();

        return ($body['embeds'][0]['description'] ?? null) === 'Death is nothing to us.';
    });

    Http::assertSent(function (Request $request): bool {
        if (! str_contains($request->url(), '/v2/randomquotes')) {
            return false;
        }

        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return ($query['categories'] ?? null) === 'death';
    });
});

it('does not replace embeds description when forwarding loot webhooks', function () {
    Http::preventStrayRequests();

    Http::fake([
        'https://discord.example/loot' => Http::response(['ok' => true]),
    ]);

    config([
        'webhooks.notify_method' => 'forward',
        'webhooks.loot.url' => 'https://discord.example/loot',
        'webhooks.loot.min-value' => 1,
    ]);

    $description = 'Nice drop.';
    $payload = lootWebhookPayload($description);

    $this->postJson(route('webhook'), $payload)->assertSuccessful();

    Http::assertSent(function (Request $request) use ($description): bool {
        return $request->url() === 'https://discord.example/loot'
            && ($request->data()['embeds'][0]['description'] ?? null) === $description;
    });

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api-ninjas.com'));
});

it('forwards the same json body the previous guzzle client would have sent', function () {
    $url = 'https://discord.example/loot';
    $payload = lootWebhookPayload('Nice drop.');

    $guzzleRequest = captureGuzzleRequest('POST', $url, ['json' => $payload]);

    Http::preventStrayRequests();
    Http::fake([
        $url => Http::response(['ok' => true]),
    ]);

    config([
        'webhooks.notify_method' => 'forward',
        'webhooks.loot.url' => $url,
        'webhooks.loot.min-value' => 1,
    ]);

    $this->postJson(route('webhook'), $payload)->assertSuccessful();

    Http::assertSent(function (Request $request) use ($url, $guzzleRequest): bool {
        return $request->url() === $url
            && $request->body() === (string) $guzzleRequest->getBody()
            && $request->hasHeader('Content-Type', 'application/json');
    });
});

it('forwards the same multipart body the previous guzzle client would have sent', function () {
    $url = 'https://discord.example/loot';
    $payload = lootWebhookPayload('Nice drop.');
    $image = UploadedFile::fake()->image('screenshot.png', 2, 2);
    $imageContents = file_get_contents($image->getRealPath());

    $guzzleRequest = captureGuzzleRequest('POST', $url, [
        'multipart' => [
            [
                'name' => 'payload_json',
                'contents' => json_encode($payload),
            ],
            [
                'name' => 'files',
                'contents' => $imageContents,
                'filename' => $image->getClientOriginalName(),
            ],
        ],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        $url => Http::response(['ok' => true]),
    ]);

    config([
        'webhooks.notify_method' => 'forward',
        'webhooks.loot.url' => $url,
        'webhooks.loot.min-value' => 1,
    ]);

    $this->post(route('webhook'), [
        'payload_json' => json_encode($payload),
        'file' => $image,
    ])->assertSuccessful();

    Http::assertSent(function (Request $request) use ($url, $guzzleRequest): bool {
        if ($request->url() !== $url) {
            return false;
        }

        return multipartBodiesMatch(
            (string) $guzzleRequest->getBody(),
            $guzzleRequest->getHeaderLine('Content-Type'),
            $request->body(),
            $request->header('Content-Type')[0] ?? '',
        );
    });
});

/**
 * @return array<string, mixed>
 */
function deathWebhookPayload(string $description): array {
    return [
        'type' => DinkType::Death->value,
        'content' => null,
        'extra' => [],
        'playerName' => 'Tester',
        'accountType' => 'NORMAL',
        'seasonalWorld' => false,
        'dinkAccountHash' => 'hash-death',
        'embeds' => [
            ['description' => $description],
        ],
    ];
}

/**
 * @return array<string, mixed>
 */
function lootWebhookPayload(string $description): array {
    return [
        'type' => DinkType::Loot->value,
        'content' => null,
        'extra' => [
            'items' => [
                ['priceEach' => 10, 'quantity' => 1],
            ],
        ],
        'playerName' => 'Tester',
        'accountType' => 'NORMAL',
        'seasonalWorld' => false,
        'dinkAccountHash' => 'hash-loot',
        'embeds' => [
            ['description' => $description],
        ],
    ];
}

/**
 * @param  array<string, mixed>  $options
 */
function captureGuzzleRequest(string $method, string $url, array $options): RequestInterface {
    $history = [];
    $handlerStack = HandlerStack::create(new MockHandler([new Response(200)]));
    $handlerStack->push(Middleware::history($history));

    (new Client(['handler' => $handlerStack]))->request($method, $url, $options);

    return $history[0]['request'];
}

function multipartBodiesMatch(
    string $guzzleBody,
    string $guzzleContentType,
    string $laravelBody,
    string $laravelContentType,
): bool {
    preg_match('/boundary=(.+)$/', $guzzleContentType, $guzzleBoundary);
    preg_match('/boundary=(.+)$/', $laravelContentType, $laravelBoundary);

    if ($guzzleBoundary === [] || $laravelBoundary === []) {
        return false;
    }

    $normalizedGuzzle = str_replace($guzzleBoundary[1], 'BOUNDARY', $guzzleBody);
    $normalizedLaravel = str_replace($laravelBoundary[1], 'BOUNDARY', $laravelBody);

    return $normalizedGuzzle === $normalizedLaravel;
}
