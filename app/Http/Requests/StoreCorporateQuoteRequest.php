<?php

namespace App\Http\Requests;

use App\Support\CorporateContracts;
use Illuminate\Validation\Validator;

/**
 * طلب عرض سعر عقد شركة (/corporate-ac-contracts#quote).
 * بيورث تنضيف رقم الموبايل من فورم الحجز العادي، وبيرجّع للفورم (#quote) لو فيه خطأ.
 */
class StoreCorporateQuoteRequest extends StoreBookingRequest
{
    protected $errorBag = 'corporate';

    protected function getRedirectUrl()
    {
        return strtok((string) url()->previous(), '#') . '#quote';
    }

    public function rules(): array
    {
        $max = CorporateContracts::MAX_UNITS_PER_TYPE;

        return [
            'company'        => ['required', 'string', 'min:2', 'max:120'],
            'name'           => ['required', 'string', 'min:3', 'max:80'],
            'contact_role'   => ['nullable', 'string', 'max:80'],
            'phone'          => ['required', 'string', 'regex:/^0?1[0-9]{9,10}$/'],
            'area'           => ['required', 'string', 'max:80'],
            'units'          => ['required', 'array'],
            'units.split'    => ['nullable', 'integer', 'min:0', 'max:' . $max],
            'units.cassette' => ['nullable', 'integer', 'min:0', 'max:' . $max],
            'units.ducted'   => ['nullable', 'integer', 'min:0', 'max:' . $max],
            'frequency'      => ['nullable', 'integer', 'min:0', 'max:50'],
            'sla'            => ['nullable', 'integer', 'min:0', 'max:50'],
            'notes'          => ['nullable', 'string', 'max:1000'],
            'source_url'     => ['nullable', 'string', 'max:2048'],
            'website'        => ['prohibited'],
        ];
    }

    /** مجموع الأجهزة لازم يبقى 1 على الأقل، ومايقلّش عن الحد الأدنى للعقد لو متحدد. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                $total = $this->totalUnits();
                $min = CorporateContracts::minUnits();
                if ($total < 1) {
                    $validator->errors()->add('units', 'اكتب عدد الأجهزة (نوع واحد على الأقل).');
                } elseif ($min !== null && $total < $min) {
                    $validator->errors()->add('units', 'عقود الشركات بتبدأ من ' . $min . ' أجهزة. لعدد أقل، احجز فني من صفحة طلب الخدمة.');
                }
            },
        ];
    }

    public function totalUnits(): int
    {
        return collect((array) $this->input('units', []))
            ->only(array_keys(CorporateContracts::UNIT_TYPES))
            ->sum(fn ($n) => max(0, (int) $n));
    }

    public function messages(): array
    {
        return parent::messages() + [
            'company.required' => 'من فضلك اكتب اسم الشركة.',
            'company.min'      => 'اسم الشركة قصير أوي.',
            'company.max'      => 'اسم الشركة طويل أوي.',
            'contact_role.max' => 'الوظيفة طويلة أوي.',
            'area.max'         => 'المنطقة طويلة أوي.',
            'units.*.integer'  => 'عدد الأجهزة لازم يكون رقم.',
            'units.*.min'      => 'عدد الأجهزة مينفعش يبقى بالسالب.',
            'units.*.max'      => 'عدد الأجهزة كبير أوي، تواصل معانا مباشرة.',
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'company'      => 'اسم الشركة',
            'name'         => 'اسم المسؤول',
            'contact_role' => 'الوظيفة',
        ];
    }
}
