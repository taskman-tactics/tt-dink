<?php

namespace App\Enums;

enum DinkStatus: string {
    case Received = 'received';
    case Forwarded = 'forwarded';
    case Dropped = 'dropped';
    case Error = 'error';
}
