<?php

namespace Modules\Tracking\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Tracking\Models\TrackingSlot;

class TrackingSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth guard and permission check are applied at route level.
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:100'],
            'slot'      => ['required', 'string', 'in:'.implode(',', TrackingSlot::SLOTS)],
            'code'      => ['required', 'string'],
            'is_active' => ['boolean'],
            'sort'      => ['integer', 'min:0'],
        ];
    }
}
