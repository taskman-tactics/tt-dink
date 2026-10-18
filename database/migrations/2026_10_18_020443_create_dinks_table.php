<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('dinks', function (Blueprint $table) {
            $table->id();
$table->string('content');
$table->json('extra');
$table->string('type');
$table->string('player_name');
$table->string('account_type');
$table->boolean('seasonal_world');
$table->string('dink_account_hash');
$table->string('clan_name')->nullable();
$table->string('group_iron_clan_name')->nullable();
$table->string('discord_user_id')->nullable();
$table->string('discord_user_name')->nullable();
$table->string('discord_user_avatar_hash')->nullable();
$table->integer('world')->nullable();
$table->integer('region_id')->nullable();
$table->timestamps();//
        });
    }

    public function down()
    {
        Schema::dropIfExists('dinks');
    }
};
