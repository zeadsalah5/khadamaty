<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * فورم «اكتب تقييمك» على /reviews.
 * - error bag منفصل (review) عشان أخطاءه ماتظهرش في فورم الحجز لو الاتنين في نفس الصفحة.
 * - الحماية: honeypot (website) + throttle على الراوت + CSRF. والتقييم بيتحفظ pending دايماً.
 */
class StoreReviewRequest extends FormRequest
{
    protected $errorBag = 'review';

    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl()
    {
        return route('reviews') . '#write';
    }

    /** نفس تنضيف رقم الموبايل في فورم الحجز (أرقام عربية، مسافات، +20). */
    protected function prepareForValidation(): void
    {
        $phone = (string) $this->input('phone', '');
        $phone = strtr($phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $phone = preg_replace('/[\s\-().]/u', '', $phone);
        $phone = preg_replace('/^(\+20|0020)/', '0', $phone);
        if (preg_match('/^1[0-9]{9}$/', $phone)) {
            $phone = '0' . $phone;
        }

        $this->merge([
            'phone' => $phone === '' ? null : $phone,
            'name'  => trim((string) $this->input('name', '')),
            'body'  => trim((string) $this->input('body', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'rating'  => ['required', 'integer', 'between:1,5'],
            'body'    => ['required', 'string', 'min:10', 'max:1000'],
            'name'    => ['required', 'string', 'min:2', 'max:60'],
            'phone'   => ['nullable', 'string', 'regex:/^0?1[0-9]{9,10}$/'],
            'service' => ['nullable', 'string', 'max:80'],
            'area'    => ['nullable', 'string', 'max:80'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required'    => 'اختار عدد النجوم.',
            'rating.between'     => 'اختار من نجمة لخمس نجوم.',
            'body.required'      => 'اكتب رأيك في الخدمة.',
            'body.min'           => 'الرأي قصير أوي، اكتب سطر على الأقل عن تجربتك.',
            'body.max'           => 'الرأي طويل أوي، اختصره لـ 1000 حرف.',
            'name.required'      => 'اكتب اسمك.',
            'name.min'           => 'الاسم قصير أوي.',
            'name.max'           => 'الاسم طويل أوي.',
            'phone.regex'        => 'رقم الموبايل مش مظبوط، اكتبه بصيغة زي 01xxxxxxxxx أو سيبه فاضي.',
            'website.prohibited' => 'حصل خطأ في الإرسال، حاول تاني.',
        ];
    }
}
