<?php

namespace App\Services\ApiNinjas;

readonly class Quote {
    /**
     * @param  list<string>  $categories
     */
    public function __construct(
        public string $quote,
        public string $author,
        public string $work,
        public array $categories,
    ) {}

    /**
     * @param  array{quote: string, author: string, work?: string, categories?: list<string>}  $data
     */
    public static function fromArray(array $data): self {
        return new self(
            quote: $data['quote'],
            author: $data['author'],
            work: $data['work'] ?? '',
            categories: $data['categories'] ?? [],
        );
    }
}
