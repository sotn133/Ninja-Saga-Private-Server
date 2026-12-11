<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration {
    public function up(): void
    {
        // Initial PvE test data only. Never reset an existing player's database.
        if (DB::table('characters')->exists() || DB::table('items')->exists()) {
            throw new RuntimeException('Initial game import requires an empty character and item database.');
        }
        $disk = Storage::disk('local');
        foreach (['library', 'skills', 'pet', 'mission', 'npc', 'enemy', 'talents', 'senjutsu', 'gamedata'] as $name) {
            $source = $name . '.json';
            $data = $disk->get($source);
            if (!$data || !is_array(json_decode($data, true, 512, JSON_THROW_ON_ERROR))) {
                throw new RuntimeException('Missing or invalid game data: ' . $source);
            }
            if (!$disk->put('game_data/' . $source, $data)) {
                throw new RuntimeException('Cannot stage game data: ' . $source);
            }
        }
        DB::transaction(function () {
            foreach (['GameDataSeeder', 'XPSeeder', 'EudemonGardenSeeder', 'SpecialDealsSeeder'] as $class) {
                $exit = Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\' . $class, '--force' => true]);
                echo Artisan::output();
                if ($exit !== 0) {
                    throw new RuntimeException('Game data import failed: ' . $class);
                }
            }
            foreach (['items', 'skills', 'missions', 'enemies'] as $table) {
                if (!DB::table($table)->exists()) {
                    throw new RuntimeException('Empty game data table: ' . $table);
                }
            }
        });
    }

    public function down(): void
    {
        // Do not delete game data or player progress on rollback.
    }
};
