<?php

namespace Database\Seeders;

use App\Models\Note;
use Illuminate\Database\Seeder;

class NoteSeeder extends Seeder
{
    /**
     * Give the demo user a few notes, one of them important.
     */
    public function run(): void
    {
        Note::factory()->for(UserSeeder::fetchDemoUser())->createMany([
            [
                'title' => 'Ideas for the spring newsletter',
                'content' => 'Open with the studio move, then the three new client projects. Keep it under four hundred words and end with the workshop dates.',
                'created_at' => now()->subHours(2),
            ],
            [
                'title' => 'Book recommendation from Clara',
                'content' => 'The Timeless Way of Building by Christopher Alexander. She said chapter nine is the one that matters for the redesign.',
                'is_important' => true,
                'created_at' => now()->subDay(),
            ],
            [
                'title' => 'Feedback aus dem Kundentermin',
                'content' => 'Die Startseite gefällt, die Preisübersicht ist noch zu unruhig. Wunsch: weniger Farben und ein klarer Hinweis auf die Testphase.',
                'created_at' => now()->subDays(3),
            ],
        ]);
    }
}
