<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['name'=>['required','string','max:100'], 'email'=>['required','email','max:255','unique:customers,email'], 'phone'=>['required','string','max:30'], 'country'=>['required','string','max:100'], 'license_number'=>['required','string','max:30','unique:customers,license_number'], 'password'=>['required','min:8','confirmed']];
    }
}
