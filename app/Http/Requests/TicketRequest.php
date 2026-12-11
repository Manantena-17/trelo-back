<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access rights are checked in the Policy
    }

    public function rules(): array
    {
        return [
            'title'          => ['required', 'string', 'min:2', 'max:150'],
            'description'    => ['required', 'string', 'max:3000'],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'in_review', 'done'])],
            'estimated_date' => ['required', 'date'],
            'assignee_ids'   => ['sometimes', 'array'],
            'assignee_ids.*' => ['string'],
        ];
    }
}
