<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool { return true; } // routes and policy enforce access
    public function rules(): array
    {
        return ['amount'=>'required|numeric|decimal:0,2|min:0.01', 'method'=>'required|in:Card,Cash', 'status'=>'required|in:paid,pending'];
    }
}
