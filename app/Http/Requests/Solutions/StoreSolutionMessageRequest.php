<?php

namespace App\Http\Requests\Solutions;

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Models\Solution;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSolutionMessageRequest extends FormRequest
{
    /**
     * Every question sends the whole chat to Claude again, so a chat that
     * never ends would cost more with each message.
     */
    public const int MAX_QUESTIONS_PER_SOLUTION = 20;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->solution()->solvable);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    /**
     * A reply costs the user money and time, so it only starts when it can succeed.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $message = $this->reasonNotToAsk();

            if ($message !== null) {
                $validator->errors()->add('content', $message);
            }
        }];
    }

    public function solution(): Solution
    {
        $solution = $this->route('solution');
        abort_unless($solution instanceof Solution, 404);

        return $solution;
    }

    private function reasonNotToAsk(): ?string
    {
        $solution = $this->solution();
        $messages = $solution->messages();

        return match (true) {
            ! $this->user()->canUseClaude() => (string) __('Add your Claude API key in the settings first.'),
            $solution->status !== SolutionStatusEnum::Found => (string) __('You can ask once Claude has found a solution.'),
            $messages->clone()->where('status', SolutionStatusEnum::Searching)->exists() => (string) __('Claude is still answering your last message.'),
            $messages->where('role', SolutionMessageRoleEnum::User)->count() >= self::MAX_QUESTIONS_PER_SOLUTION => (string) __('This chat is full. Delete the solution to start a new one.'),
            default => null,
        };
    }
}
