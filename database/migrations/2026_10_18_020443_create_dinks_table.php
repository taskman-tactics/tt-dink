<?php

use App\Enums\AccountType;
use App\Enums\DinkStatus;
use App\Enums\DinkType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('dinks', function (Blueprint $table) {
            $table->id();
            $table->enum('status', DinkStatus::cases());
            $table->string('content')->nullable();
            $table->json('extra');
            $table->enum('type', DinkType::cases())->nullable();
            $table->string('player_name');
            $table->enum('account_type', AccountType::cases());
            $table->boolean('seasonal_world');
            $table->string('dink_account_hash');
            $table->json('embeds');
            $table->string('clan_name')->nullable();
            $table->string('group_iron_clan_name')->nullable();
            $table->string('discord_user_id')->nullable();
            $table->string('discord_user_name')->nullable();
            $table->string('discord_user_avatar_hash')->nullable();
            $table->integer('world')->nullable();
            $table->integer('region_id')->nullable();
            $table->string('image_path')->nullable();
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('dinks');
    }
};
