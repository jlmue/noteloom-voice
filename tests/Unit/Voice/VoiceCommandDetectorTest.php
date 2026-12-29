<?php

use App\Services\Voice\VoiceCommandDetector;

function detector(): VoiceCommandDetector
{
    return new VoiceCommandDetector(
        importantPhrases: ['important', 'wichtig', 'high priority', 'важно', 'высокий приоритет'],
        taskPhrases: ['task', 'aufgabe', 'задача', 'задачу'],
    );
}

it('marks a note as important when a keyword is spoken', function (string $transcript) {
    expect(detector()->detectCommands($transcript)->isImportant)->toBeTrue();
})->with([
    'english' => 'This is important. Call the dentist.',
    'german' => 'Das ist wichtig. Zahnarzt anrufen.',
    'phrase' => 'Call the dentist, high priority.',
    'upper case' => 'IMPORTANT: renew the passport',
    'hyphenated' => 'This one is high-priority for next week',
    'punctuation' => 'Wichtig! Angebot an Frau Schneider schicken.',
    'line break' => "Renew the domain, high\npriority",
    'russian' => 'Это важно. Позвонить стоматологу.',
    'russian upper case' => 'ВАЖНО: продлить паспорт',
    'russian phrase' => 'Продлить домен, высокий приоритет.',
]);

it('does not mark a note as important without a keyword', function (string $transcript) {
    expect(detector()->detectCommands($transcript)->isImportant)->toBeFalse();
})->with([
    'plain note' => 'Buy milk and bread.',
    'part of another english word' => 'That detail is unimportant for now.',
    'part of another german word' => 'Das ist völlig unwichtig.',
    'part of another russian word' => 'Это совсем неважно.',
    'only half of the phrase' => 'The priority is the kitchen, the ceiling is too high.',
    'empty' => '',
]);

it('turns a note into a task when the word task or Aufgabe is spoken', function (string $transcript) {
    expect(detector()->detectCommands($transcript)->isTask)->toBeTrue();
})->with([
    'english' => 'Call the dentist. Add this as a task.',
    'english without punctuation' => 'call the dentist add this as a task',
    'german' => 'Zahnarzt anrufen. Als Aufgabe hinzufügen.',
    'the word alone' => 'Task: call the dentist.',
    'the german word alone' => 'Aufgabe, Zahnarzt anrufen',
    'in the middle of a sentence' => 'A task for Monday, renew the domain.',
    'russian' => 'Задача: позвонить стоматологу.',
    'russian as a task' => 'Позвонить стоматологу, добавь это как задачу.',
]);

it('keeps a note a note without the word task or Aufgabe', function (string $transcript) {
    expect(detector()->detectCommands($transcript)->isTask)->toBeFalse();
})->with([
    'plain note' => 'Idea for the newsletter: open with the studio move.',
    'plural' => 'The tasks of last week went well.',
    'russian plural' => 'Задачи прошлой недели прошли хорошо.',
    'german plural' => 'Die Aufgaben der letzten Woche liefen gut.',
    'part of another word' => 'The multitasking idea and the Aufgabenliste.',
]);

it('finds both commands in one recording', function () {
    $commands = detector()->detectCommands('This is important. Send the offer. Add this as a task.');

    expect($commands->isImportant)->toBeTrue()
        ->and($commands->isTask)->toBeTrue();
});
