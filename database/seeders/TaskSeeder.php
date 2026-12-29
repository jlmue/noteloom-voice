<?php

namespace Database\Seeders;

use App\Enums\SolutionStatusEnum;
use App\Models\Task;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    private const string TASK_WITH_SOLUTION = 'Call the dentist about the invoice';

    /**
     * Give each demo account its own tasks, so the timeline shows a lane per user.
     */
    public function run(): void
    {
        foreach ($this->tasksByEmail() as $email => $tasks) {
            Task::factory()->for(UserSeeder::fetchUser($email))->createMany($tasks);
        }

        $this->seedSolution();
    }

    /**
     * The tasks of each demo account: the superadmin's in every state the app can show, the manager's and the team member's from their daily work.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function tasksByEmail(): array
    {
        return [
            UserSeeder::DEMO_EMAIL => [
                ['title' => 'Send the offer to Ms Schneider', 'content' => 'Offer for the new project, including the two optional workshop days. She needs it before her board meeting.', 'is_important' => true, 'due_date' => now()->addDay(), 'created_at' => now()->subHours(5)],
                ['title' => 'Renew the domain', 'content' => 'The company domain runs out at the end of the month. Renew it for two years and check that auto-renewal is on.', 'is_important' => true, 'due_date' => now()->addDays(5), 'created_at' => now()->subDays(2)],
                ['title' => self::TASK_WITH_SOLUTION, 'content' => 'The invoice lists a treatment twice. Ask for a corrected copy.', 'due_date' => now()->subDay(), 'created_at' => now()->subDays(4)],
                ['title' => 'Prepare the slides for Thursday', 'content' => 'Ten slides at most. Start with the numbers from last quarter, then the roadmap.', 'due_date' => now()->addDays(3), 'created_at' => now()->subDays(1)->subHours(3)],
                ['title' => 'Pick up the parcel', 'content' => 'It is at the parcel shop next to the bakery. Bring the ID card.', 'created_at' => now()->subDays(5)],
                ['title' => 'Book the train tickets to Hamburg', 'content' => 'Two seats, quiet coach, back on Sunday evening.', 'due_date' => now()->subDays(2), 'completed_at' => now(), 'created_at' => now()->subDays(6)],
            ],
            UserSeeder::MANAGER_EMAIL => [
                ['title' => 'Approve the holiday schedule', 'content' => 'Two people asked for the same week in August. Talk to both before signing off the plan.', 'is_important' => true, 'due_date' => now()->addDays(2), 'created_at' => now()->subDays(3)],
                ['title' => 'Review the quarterly budget', 'content' => 'Compare the software costs with last quarter and mark every licence nobody used.', 'due_date' => now()->addDays(8), 'started_at' => now()->subDay(), 'created_at' => now()->subDays(4)],
                ['title' => 'One-on-one with Tom', 'content' => 'Ask how the shop relaunch is going and whether he needs help with the product photos.', 'due_date' => now()->addDays(15), 'created_at' => now()->subDays(2)],
                ['title' => 'Send the team update', 'content' => 'Short summary of the month: two projects delivered, one new client, hiring paused until spring.', 'due_date' => now()->subDays(3), 'completed_at' => now(), 'created_at' => now()->subWeek()],
            ],
            UserSeeder::TEAM_MEMBER_EMAIL => [
                ['title' => 'Fix the contact form on the shop', 'content' => 'Messages with an umlaut in the name arrive empty. Check the encoding of the mail template.', 'is_important' => true, 'due_date' => now(), 'started_at' => now()->subHours(3), 'created_at' => now()->subDay()],
                ['title' => 'Update the product photos', 'content' => 'Twelve new photos from the studio. Crop them to a square and compress them before the upload.', 'due_date' => now()->addDays(6), 'created_at' => now()->subDays(2)],
                ['title' => 'Prepare the shop relaunch checklist', 'content' => 'Redirects, payment test, legal pages, newsletter announcement.', 'due_date' => now()->addDays(20), 'created_at' => now()->subDays(5)],
            ],
        ];
    }

    /**
     * An example of what a web search by Claude leaves behind. The address is a placeholder.
     */
    private function seedSolution(): void
    {
        Task::query()->whereTranslation('title', self::TASK_WITH_SOLUTION)->firstOrFail()->solutions()->create([
            'status' => SolutionStatusEnum::Found,
            'content' => "1. Call the practice and name the invoice number and the treatment that is listed twice.\n"
                ."2. Ask for a corrected invoice in writing and for the first one to be cancelled.\n"
                ."3. Pay only once the corrected invoice has arrived. The payment deadline starts with it.\n\n"
                .'If the practice refuses, your health insurer can check the invoice for you, see https://example.org/dental-invoice.',
            'sources' => [['title' => 'Example source: checking a dental invoice', 'url' => 'https://example.org/dental-invoice']],
        ]);
    }
}
