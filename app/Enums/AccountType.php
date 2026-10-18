<?php

namespace App\Enums;

enum AccountType: string {
    case Normal = 'NORMAL';
    case Ironman = 'IRONMAN';
    case HardcoreIronman = 'HARDCORE_IRONMAN';
    case UltimateIronman = 'ULTIMATE_IRONMAN';
    case GroupIronman = 'GROUP_IRONMAN';
    case HardcoreGroupIronman = 'HARDCORE_GROUP_IRONMAN';
    case UnrankedGroupIronman = 'UNRANKED_GROUP_IRONMAN';
}
