<?php

namespace App\Http\Requests\Tasks;

class UpdateTaskRequest extends StoreTaskRequest
{
    /**
     * Only the owner may change a task.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }
}
