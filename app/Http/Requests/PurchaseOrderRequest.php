<?php

namespace App\Http\Requests;

use App\Enums\PartDestinationEnum;
use App\Enums\PaymentTermsEnum;
use App\Enums\ReceiptFlowEnum;
use App\Models\CompanyWorkshop;
use App\Models\Supplier;
use App\Models\Vehicle;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // La condición de pago es la del proveedor; no se elige en la orden.
        $this->merge(['payment_terms' => (Supplier::find($this->input('supplier_id'))?->payment_terms ?? PaymentTermsEnum::Cash)->value]);
    }

    /** Cada pieza a crédito lleva placa o "Contingencia / Stock", y la placa es de la misma empresa. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $seen = [];

            foreach ((array) $this->input('lines') as $index => $line) {
                $destination = (string) ($line['destination_ref'] ?? '');
                $key = ($line['item_id'] ?? '').'|'.$destination;

                if (in_array($key, $seen, true)) {
                    $validator->errors()->add("lines.{$index}.item_id", __('The same item and destination is repeated.'));
                }

                $seen[] = $key;

                if ($destination === '' && $this->input('payment_terms') === PaymentTermsEnum::Credit->value) {
                    $validator->errors()->add("lines.{$index}.destination_ref", __('Credit purchases need a plate or "Contingency / Stock" on every line.'));
                } elseif (! in_array($destination, ['', PartDestinationEnum::Stock->value], true)
                    && ! Vehicle::whereKey($destination)->where('company_id', $this->input('company_id'))->exists()) {
                    $validator->errors()->add("lines.{$index}.destination_ref", __('That equipment does not belong to the selected company.'));
                }
            }
        }];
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
            'receipt_flow' => ['nullable', Rule::enum(ReceiptFlowEnum::class)],
            'payment_terms' => ['required', Rule::enum(PaymentTermsEnum::class)],
            'is_emergency' => ['nullable', 'boolean'],
            'lines.*.item_id' => ['required', 'exists:items,id'],
            'lines.*.destination_ref' => ['nullable', 'string', 'max:20'],
            'lines.*.ordered_quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'lines.*.estimated_cost' => ['nullable', 'decimal:0,4', 'min:0', 'max:999999999999'],
            'lines.*.purchase_unit' => ['nullable', 'string', 'max:20'],
            'lines.*.conversion_factor' => ['nullable', 'decimal:0,3', 'gt:0', 'max:999999'],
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
