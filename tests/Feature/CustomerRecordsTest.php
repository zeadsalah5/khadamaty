<?php

namespace Tests\Feature;

use App\Filament\Resources\CustomerRecordResource\Pages\CreateCustomerRecord;
use App\Filament\Resources\CustomerRecordResource\Pages\ListCustomerRecords;
use App\Models\CustomerRecord;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** سجل العملاء: لوحة /staff لمسجّل العملاء بس، والأدمن بيشوف كل حاجة من /admin. */
class CustomerRecordsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_recorder_only_reaches_the_staff_panel(): void
    {
        $recorder = $this->user('recorder');

        $this->actingAs($recorder)->get('/staff')->assertRedirect();
        $this->actingAs($recorder)->get('/staff/customer-records')->assertOk()->assertSee('سجل العملاء');
        $this->actingAs($recorder)->get('/staff/customer-records/create')->assertOk();

        // مفيش دخول لأي حاجة في /admin.
        $this->actingAs($recorder)->get('/admin')->assertForbidden();
        $this->actingAs($recorder)->get('/admin/services')->assertForbidden();
        $this->actingAs($recorder)->get('/admin/users')->assertForbidden();
        $this->actingAs($recorder)->get('/admin/customer-records')->assertForbidden();
    }

    public function test_editor_cannot_see_customer_records_and_admin_can(): void
    {
        $this->actingAs($this->user('editor'))->get('/staff/customer-records')->assertForbidden();
        $this->actingAs($this->user('editor'))->get('/admin/customer-records')->assertForbidden();

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/customer-records')->assertOk();
        $this->actingAs($admin)->get('/staff/customer-records')->assertOk();
    }

    public function test_recorder_creates_a_record_and_sees_only_their_own(): void
    {
        $recorder = $this->user('recorder');
        $other = $this->user('recorder');
        CustomerRecord::query()->create(['name' => 'عميل تاني', 'phone' => '01000000000', 'address' => 'x',
            'visit_date' => now(), 'created_by' => $other->id]);

        $this->actingAs($recorder);
        Filament::setCurrentPanel(Filament::getPanel('staff'));

        Livewire::test(CreateCustomerRecord::class)
            ->fillForm([
                'name' => 'أحمد', 'phone' => '+20 101 234 5678', 'address' => 'المعادي، شارع 9',
                'visit_date' => now()->toDateString(), 'devices_count' => 2, 'amount' => 800,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $rec = CustomerRecord::query()->where('name', 'أحمد')->firstOrFail();
        $this->assertSame('01012345678', $rec->phone);
        $this->assertSame($recorder->id, $rec->created_by);
        $this->assertNull($rec->service); // الخدمة اختيارية

        Livewire::test(ListCustomerRecords::class)
            ->assertCanSeeTableRecords([$rec])
            ->assertCanNotSeeTableRecords(CustomerRecord::query()->where('name', 'عميل تاني')->get());

        // مايقدرش يفتح سجل غيره.
        $theirs = CustomerRecord::query()->where('name', 'عميل تاني')->first();
        $this->get('/staff/customer-records/' . $theirs->id . '/edit')->assertNotFound();
    }

    public function test_required_fields(): void
    {
        $this->actingAs($this->user('recorder'));
        Filament::setCurrentPanel(Filament::getPanel('staff'));

        Livewire::test(CreateCustomerRecord::class)
            ->fillForm(['name' => '', 'phone' => '', 'address' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'phone' => 'required', 'address' => 'required']);
    }
}
