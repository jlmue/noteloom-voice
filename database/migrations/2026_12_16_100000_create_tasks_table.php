<?php

use App\Contracts\EntryInterface;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('user_id')->comment('Owner of the task')->constrained()->cascadeOnDelete();
            $table->boolean('is_important')->default(false)->comment('True when the task is high priority');
            $table->date('due_date')->nullable()->comment('Day the task is due, null when it has no deadline');
            $table->timestamp('started_at')->nullable()->comment('When work on the task began; set while it is in the "In progress" column of the board');
            $table->timestamp('completed_at')->nullable()->comment('Moment the task was completed, null while it is open');
            $table->unsignedBigInteger('gitlab_issue_iid')->nullable()->comment('Number (iid) of the GitLab issue that stands for this task in the owner\'s project - null until the task is synced');
            $table->timestamps();
            $table->softDeletes()->comment('When the task was archived (a week after it was completed); null while it shows in the lists');

            $table->index(['user_id', 'completed_at', 'due_date']);
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'deleted_at']);
        });

        Schema::create('task_translations', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('task_id')->comment('The task this title and text belong to')->constrained()->cascadeOnDelete();
            $table->string('locale', 5)->comment('Language of the title and text, a key of config translatable.locales (en, de, ru)');
            $table->string('title', EntryInterface::TITLE_MAX_LENGTH)->comment('Short headline of the task in this language');
            $table->text('content')->comment('Full text of the task in this language');
            $table->timestamps();

            $table->unique(['task_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_translations');
        Schema::dropIfExists('tasks');
    }
};
