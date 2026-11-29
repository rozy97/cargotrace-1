<?php

namespace App\Http\Requests\Tracking;

use App\Models\TrackingEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(TrackingEvent::EVENT_STATUSES)],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['required_without:location_id', 'nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'occurred_at' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
        ];
    }
}
