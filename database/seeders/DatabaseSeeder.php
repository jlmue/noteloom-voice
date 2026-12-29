<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the demo accounts first: notes and tasks belong to them. Model events stay on: they store the titles and texts.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            NoteSeeder::class,
            TaskSeeder::class,
        ]);
    }
}
