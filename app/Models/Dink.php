<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\DinkStatus;
use Illuminate\Database\Eloquent\Model;

class Dink extends Model {
    protected function casts(): array {
        return [
            'status' => DinkStatus::class,
            'extra' => 'array',
            'account_type' => AccountType::class,
            'embeds' => 'array',
            'seasonal_world' => 'boolean',
        ];
    }
}
