<?php

namespace App\Http\Requests\Admin;

use App\Domains\Catalog\Support\CatalogValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return CatalogValidation::productRules($this->route('product')?->id);
    }
}
