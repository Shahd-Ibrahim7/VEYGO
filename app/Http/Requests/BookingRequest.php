<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingRequest extends FormRequest
{
    public function authorize(): bool { return true; } // routes and policy enforce access
    public function rules(): array
    {
        return ['pickup_office_id'=>['required','integer',Rule::exists('offices','id')->where('is_active',1)], 'return_office_id'=>['required','integer',Rule::exists('offices','id')->where('is_active',1)], 'from'=>'required|date_format:Y-m-d', 'to'=>'required|date_format:Y-m-d|after_or_equal:from', 'pickup_time'=>'required|date_format:H:i', 'return_time'=>'required|date_format:H:i'];
    }
}
