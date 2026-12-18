<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnRequest extends FormRequest
{
    public function authorize(): bool { return true; } // the route's role middleware enforces access
    public function rules(): array
    {
        return ['at'=>'required|date_format:Y-m-d\TH:i', 'odometer'=>'nullable|integer|min:0|max:4000000', 'notes'=>'nullable|string|max:500', 'return_office_id'=>['nullable','integer',Rule::exists('offices','id')->where('is_active',1)], 'condition'=>'required|in:Excellent,Good,Fair,Damaged', 'out_of_service'=>'nullable|boolean'];
    }
}
