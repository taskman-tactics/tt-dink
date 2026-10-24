<?php

namespace App\Services\ApiNinjas;

use App\Enums\QuoteCategory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class QuotesClient {
    /**
     * Fetch random quotes from API Ninjas.
     *
     * @param  list<string|QuoteCategory>|null  $categories
     * @param  list<string|QuoteCategory>|null  $excludeCategories
     * @return Collection<int, Quote>
     */
    public function random(
        ?array $categories = null,
        ?array $excludeCategories = null,
        ?string $author = null,
        ?string $work = null,
        ?int $limit = null,
    ): Collection {
        $query = array_filter([
            'categories' => $this->categoriesToQuery($categories),
            'exclude_categories' => $this->categoriesToQuery($excludeCategories),
            'author' => $author,
            'work' => $work,
            'limit' => $limit,
        ], fn (mixed $value): bool => $value !== null);

        /** @var list<array{quote: string, author: string, work?: string, categories?: list<string>}> $payload */
        $payload = $this->client()
            ->get('/v2/randomquotes', $query)
            ->throw()
            ->json();

        return collect($payload)->map(fn (array $quote): Quote => Quote::fromArray($quote));
    }

    /**
     * Fetch a single random quote.
     *
     * @param  list<string|QuoteCategory>|null  $categories
     * @param  list<string|QuoteCategory>|null  $excludeCategories
     */
    public function randomOne(
        ?array $categories = null,
        ?array $excludeCategories = null,
        ?string $author = null,
        ?string $work = null,
    ): Quote {
        return $this->random(
            categories: $categories,
            excludeCategories: $excludeCategories,
            author: $author,
            work: $work,
            limit: 1,
        )->firstOrFail();
    }

    private function client(): PendingRequest {
        return Http::baseUrl((string) config('services.api_ninjas.base_url'))
            ->withHeaders([
                'X-Api-Key' => (string) config('services.api_ninjas.key'),
            ])
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(10)
            ->retry([100, 500, 1000], 0, function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            });
    }

    /**
     * @param  list<string|QuoteCategory>|null  $categories
     */
    private function categoriesToQuery(?array $categories): ?string {
        if ($categories === null || $categories === []) {
            return null;
        }

        return collect($categories)
            ->map(fn (string|QuoteCategory $category): string => $category instanceof QuoteCategory
                ? $category->value
                : $category)
            ->implode(',');
    }
}
