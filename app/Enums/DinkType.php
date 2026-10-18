<?php

namespace App\Enums;

enum DinkType: string {
    case Clue = 'CLUE';
    case Collection = 'COLLECTION';
    case Death = 'DEATH';
    case Level = 'LEVEL';
    case Loot = 'LOOT';
    case Pet = 'PET';
    case Quest = 'QUEST';
    case Slayer = 'SLAYER';
    case Speedrun = 'SPEEDRUN';
    case KillCount = 'KILL_COUNT';
    case CombatAchievement = 'COMBAT_ACHIEVEMENT';
    case AchievementDiary = 'ACHIEVEMENT_DIARY';
    case BarbarianAssaultGamble = 'BARBARIAN_ASSAULT_GAMBLE';
    case PlayerKill = 'PLAYER_KILL';
    case GroupStorage = 'GROUP_STORAGE';
    case GrandExchange = 'GRAND_EXCHANGE';
    case LeaguesArea = 'LEAGUES_AREA';
    case LeaguesMastery = 'LEAGUES_MASTERY';
    case LeaguesRelic = 'LEAGUES_RELIC';
    case LeaguesTask = 'LEAGUES_TASK';
    case Login = 'LOGIN';
    case Logout = 'LOGOUT';
    case ToaUnique = 'TOA_UNIQUE';
    case Trade = 'TRADE';
    case Chat = 'CHAT';
    case XpMilestone = 'XP_MILESTONE';
    case ExternalPlugin = 'EXTERNAL_PLUGIN';
    case GroupBankContents = 'GROUP_BANK_CONTENTS';
}
