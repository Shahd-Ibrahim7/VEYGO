<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PickupRequest extends FormRequest
{
    public function authorize(): bool { return true; } // the route's role middleware enforces access
    public function rules(): array
    {
        return ['at'=>'required|date_format:Y-m-d\TH:i', 'odometer'=>'nullable|integer|min:0|max:4000000', 'notes'=>'nullable|string|max:500', 'plate'=>'required|string|max:20', 'identity_checked'=>'accepted'];
    }
}
