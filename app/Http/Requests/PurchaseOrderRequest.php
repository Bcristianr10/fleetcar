<?php

namespace App\Http\Requests;

use App\Models\CompanyWorkshop;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('active', true)],
            'company_id' => ['required', Rule::exists('companies', 'id')->where('active', true)],
            'workshop_id' => ['required', Rule::exists('workshops', 'id')->where('active', true), function (string $attribute, mixed $value, Closure $fail): void {
                if (! CompanyWorkshop::where(['company_id' => $this->input('company_id'), 'workshop_id' => $value])->exists()) {
                    $fail(__('The workshop does not serve the selected company.'));
                }
            }],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'distinct', 'exists:items,id'],
            'lines.*.ordered_quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'lines.*.estimated_cost' => ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'supplier_id' => __('Supplier'),
            'company_id' => __('Company'),
            'workshop_id' => __('Workshop'),
            'lines.*.item_id' => __('Item'),
            'lines.*.ordered_quantity' => __('Quantity'),
            'lines.*.estimated_cost' => __('Estimated cost'),
        ];
    }
}
