<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCorporateQuoteRequest;
use App\Models\Booking;
use App\Support\BookingNotifier;
use App\Support\CorporateContracts;

/**
 * استلام طلب عرض سعر عقد شركة — بيتسجل في جدول الحجوزات (kind = corporate)
 * بنفس الإشعار. التقدير بيتحسب هنا من الأسعار الحالية (مش من أرقام المتصفح).
 */
class CorporateQuoteController extends Controller
{
    public function store(StoreCorporateQuoteRequest $request)
    {
        $data = $request->validated();
        $counts = (array) ($data['units'] ?? []);

        $estimate = CorporateContracts::estimate(
            $counts,
            isset($data['frequency']) ? (int) $data['frequency'] : null,
            isset($data['sla']) ? (int) $data['sla'] : null,
        );

        // لو الحاسبة مش جاهزة (مفيش أسعار) بنسجّل عدد الأجهزة لكل نوع والدورية المختارة بس.
        if ($estimate === null) {
            $freq = CorporateContracts::frequencies()[(int) ($data['frequency'] ?? -1)] ?? null;
            $estimate = array_filter([
                'units' => collect(CorporateContracts::UNIT_TYPES)
                    ->map(fn ($label, $key) => ['type' => $label, 'count' => (int) ($counts[$key] ?? 0)])
                    ->filter(fn ($u) => $u['count'] > 0)
                    ->values()->all(),
                'frequency' => $freq['label'] ?? null,
                'visits'    => $freq['visits'] ?? null,
            ]);
        }

        $booking = Booking::create([
            'kind'          => Booking::KIND_CORPORATE,
            'company'       => $data['company'],
            'contact_role'  => $data['contact_role'] ?? null,
            'name'          => $data['name'],
            'phone'         => $data['phone'],
            'area'          => $data['area'],
            'service'       => (string) (site('corp_booking_service') ?: 'عقد صيانة شركات'),
            'devices_count' => $request->totalUnits(),
            'notes'         => $data['notes'] ?? null,
            'source_url'    => $data['source_url'] ?? null,
            'estimate'      => $estimate,
            'ip'            => $request->ip(),
        ]);

        BookingNotifier::notify($booking);

        return redirect()
            ->to(strtok((string) url()->previous(), '#') . '#quote')
            ->with('corporate_success', 'وصلنا طلبك. هنتواصل معاك قريب نرتّب المعاينة ونبعتلك العرض.');
    }
}
