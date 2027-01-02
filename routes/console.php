<?php

use App\Models\SocialiteUser;
use Illuminate\Support\Facades\Schedule;

// Telescope ist nur lokal registriert, auf Prod gibt es den Befehl nicht.
Schedule::command('telescope:prune')->dailyAt('03:55')->environments('local');

// Google-Identitäten ohne Benutzer, zugesagt in der Datenschutzerklärung.
Schedule::command('model:prune', ['--model' => [SocialiteUser::class]])->dailyAt('03:50');

// Zum Monatswechsel, sonst zeigen Profile ohne neues Spiel weiter „Punkte in diesem Monat“ des Vormonats.
Schedule::command('stats:recalculate')->monthlyOn(1, '04:10');
