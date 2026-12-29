<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskStageEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('complete', $this->route('task'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', 'string', Rule::enum(TaskStageEnum::class)],
        ];
    }

    public function stage(): TaskStageEnum
    {
        return $this->enum('stage', TaskStageEnum::class) ?? TaskStageEnum::ToDo;
    }
}
