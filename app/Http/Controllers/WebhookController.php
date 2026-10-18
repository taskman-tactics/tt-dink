<?php

namespace App\Http\Controllers;

use App\Enums\DinkStatus;
use App\Enums\DinkType;
use App\Models\Dink;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Log;
use Storage;

class WebhookController extends Controller {
    public function __invoke(Request $request) {
        $image = $request->file('file');
        if ($image !== null) {
            $payload = json_decode($request->get('payload_json'), true);
        } else {
            $payload = $request->all();
        }

        $dink = $this->storeDink($payload, $image);
        Log::withContext(['dink' => $dink]);

        try {
            if ($this->isDeath($payload)) {
                return $this->forward($dink, 'death');
            }

            if ($this->isLoot($payload)) {
                return $this->forward($dink, 'loot');
            }

            $dink->update(['status' => DinkStatus::Dropped]);
            Log::info("Dink {$dink->id} dropped due to no match");
        } catch (Exception $e) {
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

    private function forward(Dink $dink, string $webhook): Response {
        $dink->update(['status' => DinkStatus::Forwarded]);
        Log::info("Dink {$dink->id} forwarded to webhook {$webhook}", ['webhook' => $webhook]);

        return new Response(
            null,
            Response::HTTP_TEMPORARY_REDIRECT,
            ['Location' => Config::string("webhooks.{$webhook}.url")]
        )->header('Content-Length', '0');
    }
}
