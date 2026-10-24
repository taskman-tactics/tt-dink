<?php

namespace App\Http\Controllers;

use App\Enums\DinkStatus;
use App\Enums\DinkType;
use App\Enums\QuoteCategory;
use App\Models\Dink;
use App\Services\ApiNinjas\QuotesClient;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Log;
use Storage;
use Throwable;

class WebhookController extends Controller {
    /**
     * @throws Throwable
     */
    public function __invoke(Request $request, QuotesClient $quotes) {
        $image = $request->file('file');
        if ($image === null) {
            $payload = $request->all();
        } else {
            $payload = json_decode($request->get('payload_json'), true);
        }

        $dink = $this->storeDink($payload, $image);
        Log::withContext(['dink' => $dink]);

        try {
            if ($this->isDeath($payload)) {
                $payload = $this->withDeathQuote($payload, $quotes);

                return $this->notify($dink, $payload, $image, 'death');
            }

            if ($this->isLoot($payload)) {
                return $this->notify($dink, $payload, $image, 'loot');
            }

            $dink->update(['status' => DinkStatus::Dropped]);
            Log::info("Dink {$dink->id} dropped due to no match");
        } catch (Throwable $e) {
            $dink->update(['status' => DinkStatus::Error]);
            Log::error("Dink {$dink->id} threw exception while filtering: {$e->getMessage()}", ['exception' => $e]);
            throw $e;
        }

        return null;
    }

    private function storeDink(array $payload, ?UploadedFile $image): Dink {
        $imagePath = $image !== null ? Storage::putFile('/', $image) : null;

        return Dink::create([
            'status' => DinkStatus::Received,
            'content' => Arr::get($payload, 'content'),
            'extra' => $payload['extra'],
            'type' => DinkType::tryFrom($payload['type']),
            'player_name' => $payload['playerName'],
            'account_type' => $payload['accountType'],
            'seasonal_world' => $payload['seasonalWorld'],
            'dink_account_hash' => $payload['dinkAccountHash'],
            'embeds' => $payload['embeds'],
            'clan_name' => Arr::get($payload, 'clanName'),
            'group_iron_clan_name' => Arr::get($payload, 'groupIronClanName'),
            'discord_user_id' => Arr::get($payload, 'discord_user.id'),
            'discord_user_name' => Arr::get($payload, 'discord_user.name'),
            'discord_user_avatar_hash' => Arr::get($payload, 'discord_user.avatarHash'),
            'world' => Arr::get($payload, 'world'),
            'region_id' => Arr::get($payload, 'regionId'),
            'image_path' => $imagePath,
        ]);
    }

    private function withDeathQuote(array $payload, QuotesClient $quotes): array {
        $quote = $quotes->randomOne(categories: [QuoteCategory::Death]);

        $quoteDescription = <<<EOF
        > {$quote->quote}
        — {$quote->author}
        EOF;
        Arr::set($payload, 'embeds.0.description', $quoteDescription);

        return $payload;
    }

    private function isOfType(array $payload, DinkType $type): bool {
        return DinkType::tryFrom($payload['type']) === $type;
    }

    private function isDeath(array $payload): bool {
        return $this->isOfType($payload, DinkType::Death);
    }

    private function isLoot(array $payload): bool {
        return $this->isOfType($payload, DinkType::Collection)
            || (
                $this->isOfType($payload, DinkType::Loot)
                && $this->getLootValue($payload) >= Config::integer('webhooks.loot.min-value')
            );
    }

    private function getLootValue(array $payload): int {
        if (! $this->isOfType($payload, DinkType::Loot)) {
            return 0;
        }

        $items = collect(Arr::get($payload, 'extra.items', []));

        return $items->sum(static fn ($item) => $item['priceEach'] * $item['quantity']);
    }

    private function notify(Dink $dink, array $payload, ?UploadedFile $image, string $webhook): ?Response {
        $url = Config::string("webhooks.{$webhook}.url");

        $notifyMethod = $this->getNotifyMethod();
        if ($notifyMethod === 'forward') {
            $response = $this->forward($url, $payload, $image);
        } else {
            $response = $this->redirect($url);
        }

        $dink->update(['status' => DinkStatus::Forwarded]);
        Log::info("Dink {$dink->id} notified on webhook {$webhook}", [
            'webhook' => $webhook,
            'url' => $url,
            'method' => $notifyMethod,
        ]);

        return $response;
    }

    private function forward(string $url, array $payload, ?UploadedFile $image): null {
        if ($image === null) {
            Http::asJson()->post($url, $payload)->throw();
        } else {
            Http::attach(
                'files',
                fopen($image->getRealPath(), 'r'),
                $image->getClientOriginalName(),
            )->post($url, [
                'payload_json' => json_encode($payload),
            ])->throw();
        }

        return null;
    }

    public function redirect(string $url): Response {
        return new Response(
            null,
            Response::HTTP_TEMPORARY_REDIRECT,
            ['Location' => $url]
        )->header('Content-Length', '0');
    }

    public function getNotifyMethod(): string {
        return Config::string('webhooks.notify_method');
    }
}
