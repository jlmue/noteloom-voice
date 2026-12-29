<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->foreignId('task_id')->comment('The task this calendar event was created for')->constrained()->cascadeOnDelete();
            $table->foreignId('calendar_connection_id')->comment('The calendar the event lives in')->constrained()->cascadeOnDelete();
            $table->string('external_id', 1024)->comment('The event\'s ID at the provider, or its file name on a CalDAV server - needed to update and delete it');
            $table->timestamps();

            $table->unique(['task_id', 'calendar_connection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
