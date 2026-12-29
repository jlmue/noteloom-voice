<?php

use App\Enums\EntryKindEnum;
use App\Enums\RecordingFailureEnum;
use App\Enums\RecordingStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recordings', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('user_id')->comment('Who recorded it')->constrained()->cascadeOnDelete();
            $table->string('entry_type', 20)->nullable()->comment('What the recording became: "note" or "task", a name of the morph map - null until the queue has processed it');
            $table->unsignedBigInteger('entry_id')->nullable()->comment('ID of that note or task - null until processed. No foreign key, because it names a row of either table');
            $table->string('path')->comment('Audio file on the local disk; deleted once processed');
            $table->date('recorded_on')->comment('The day on the device of the user, to resolve "tomorrow"');
            $table->string('locale', 5)->default('en')->comment('Language picked in the app while recording, a key of config translatable.locales (en, de, ru)');
            $table->enum('status', array_column(RecordingStatusEnum::cases(), 'value'))->default(RecordingStatusEnum::Processing->value)->comment('Where the recording is on its way to a note or task');
            $table->enum('failure', array_column(RecordingFailureEnum::cases(), 'value'))->nullable()->comment('Why it failed, null otherwise');
            $table->enum('expected_kind', array_column(EntryKindEnum::cases(), 'value'))->nullable()->comment('What the spoken command makes the recording (note or task) - null while it is transcribed; a spoken due date can still turn a note into a task');
            $table->boolean('was_written_by_ai')->default(false)->comment('False when the entry is the raw transcript');
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recordings');
    }
};
