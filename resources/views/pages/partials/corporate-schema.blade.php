{{-- Schema صفحة عقود الشركات: Service مربوط بكيان النشاط (#business) + FAQPage من أسئلة الداشبورد. --}}
<x-schema.service
    :name="(string) site('corp_title')"
    service-type="Commercial HVAC Maintenance"
    :description="(string) site('corp_seo_description')"
    :url="url('/corporate-ac-contracts')" />
@if (! empty($faqs))
    <x-schema.faq-page :items="$faqs" />
@endif
