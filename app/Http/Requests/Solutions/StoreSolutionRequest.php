<?php

namespace App\Http\Requests\Solutions;

use App\Enums\SolutionStatusEnum;
use App\Http\Requests\Entries\EntryRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class StoreSolutionRequest extends EntryRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * A search costs the user money and time, so it only starts when it can succeed.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $message = $this->reasonNotToSearch();

            if ($message !== null) {
                $validator->errors()->add('solution', $message);
            }
        }];
    }

    private function reasonNotToSearch(): ?string
    {
        $solutions = $this->entry()->solutions();

        return match (true) {
            ! $this->user()->canUseClaude() => (string) __('Add your Claude API key in the settings first.'),
            $solutions->clone()->where('status', SolutionStatusEnum::Searching)->exists() => (string) __('Claude is already searching for this entry.'),
            // One search per entry: after it, the user goes on in the chat of that solution.
            $solutions->exists() => (string) __('This entry has a solution. Continue in its chat, or delete it to search again.'),
            default => null,
        };
    }
}
