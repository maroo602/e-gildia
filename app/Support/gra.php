<?php
declare(strict_types=1);

const TASK_STATUSES    = ['DO_ZROBIENIA', 'W_TRAKCIE', 'DO_WERYFIKACJI', 'ZAKONCZONE'];
const SUBTASK_STATUSES = ['DO_ZROBIENIA', 'W_TRAKCIE', 'ZAKONCZONE'];
const TASK_THEMES      = ['DEFAULT', 'BUSINESS', 'FANTASY', 'SCIFI'];
const TASK_PRIORITIES  = ['NISKI', 'SREDNI', 'WYSOKI', 'KRYTYCZNY'];
const MAX_REWARD_VALUE = 1000;
const ON_TIME_BONUS_PERCENT = 25;
const COMMENT_MAX_LENGTH = 1000;
const APP_VERSION = '3.0.0';

const SEASON_MIN_DAYS = 7;
const SEASON_MAX_DAYS = 90;
const SEASON_DEFAULT_DAYS = 30;
const SEASON_PRIZES = [1 => 150, 2 => 100, 3 => 50];
const SEASON_MVP_GOLD = 100;
const RANKING_MIN_MEMBERS = 2;

const PASSWORD_MIN_LENGTH = 8;
const AUTH_WINDOW_SECONDS = 600;
const LLM_WINDOW_SECONDS = 600;
const LLM_MAX_PER_USER = 20;
const LLM_MAX_PER_IP = 60;
const LLM_DESCRIPTIONS_MAX = 3;
const LOGIN_MAX_FAILS = 5;
const LOGIN_MAX_FAILS_IP = 30;
const CODE_MAX_FAILS_IP = 10;
const RESET_CODE_MINUTES = 30;
const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

const NOTIFICATIONS_LIMIT = 30;
const DEADLINE_REMINDER_DAYS = 2;
const REFRESH_SECONDS = 30;
const SEASON_HISTORY_LIMIT = 12;

const FANTASY_CLASSES = ['Rycerz Kodu (Backend)', 'Mag Frontendu (UI)', 'Łowca Bugów (QA)', 'Paladyn Danych (DB)'];
const SCIFI_CLASSES   = ['Pilot Serwera (Backend)', 'Inżynier Interfejsów (UI)', 'Łowca Błędów (QA)', 'Architekt Stacji (DB)'];

const ACHIEVEMENTS = [
    ['id' => 'pierwsza_misja', 'nazwa' => 'Pierwsza krew',        'opis' => 'Ukończ swoją pierwszą misję.',                 'metryka' => 'ukonczone',  'prog' => 1],
    ['id' => 'weteran',        'nazwa' => 'Weteran wypraw',       'opis' => 'Ukończ 10 misji.',                             'metryka' => 'ukonczone',  'prog' => 10],
    ['id' => 'legenda',        'nazwa' => 'Żywa legenda',         'opis' => 'Ukończ 25 misji.',                             'metryka' => 'ukonczone',  'prog' => 25],
    ['id' => 'punktualny',     'nazwa' => 'Zawsze na czas',       'opis' => 'Oddaj 5 misji przed upływem terminu.',         'metryka' => 'terminowe',  'prog' => 5],
    ['id' => 'gadula',         'nazwa' => 'Głos gildii',          'opis' => 'Napisz 10 komentarzy pod zadaniami.',          'metryka' => 'komentarze', 'prog' => 10],
    ['id' => 'passa',          'nazwa' => 'Płomień wytrwałości',  'opis' => 'Ukończ misje w 5 kolejnych dniach.',           'metryka' => 'passa',      'prog' => 5],
    ['id' => 'poziom5',        'nazwa' => 'Zaprawiony w boju',    'opis' => 'Osiągnij 5. poziom (400 XP).',                 'metryka' => 'xp',         'prog' => 400],
];
