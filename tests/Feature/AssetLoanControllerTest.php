<?php

namespace Tests\Feature;

use App\Enums\LoanConditionEnum;
use App\Enums\OperationalStatusEnum;
use App\Enums\RolesEnum;
use App\Models\AssetLoan;
use App\Models\LoanChecklistItem;
use App\Models\LoanType;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetLoanControllerTest extends TestCase
{
    /** PNG de 1x1 píxel. */
    private const string SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.uploads_disk'));
    }

    /** Archivo real en disco: el falso de Laravel guarda un recurso que no se puede serializar al log de auditoría. */
    private function realImage(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        imagepng(imagecreatetruecolor(10, 10), $path);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function payload(Vehicle $vehicle, LoanType $type, array $overrides = []): array
    {
        return [
            'vehicle_id' => $vehicle->id,
            'loan_type_id' => $type->id,
            'departure_condition' => LoanConditionEnum::Good->value,
            'borrower_name' => 'ACME Ltd',
            'borrower_phone' => '3001112233',
            'receiving_company' => 'ACME',
            'out_at' => now()->subHours(8)->format('Y-m-d H:i'),
            'expected_return_on' => now()->addWeek()->toDateString(),
            'location' => 'Yard 2',
            'departure_photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'departure_signature' => self::SIGNATURE,
            'checklist' => LoanChecklistItem::where('active', true)->pluck('id')->mapWithKeys(fn (int $id): array => [$id => ['condition' => LoanConditionEnum::Good->value]])->all(),
            ...$overrides,
        ];
    }

    public function test_loan_is_created_with_photos_signature_and_audit_log(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.store'), $this->payload($vehicle, LoanType::factory()->create()))
            ->assertSessionHasNoErrors()->assertRedirect();

        $loan = AssetLoan::sole();
        $this->assertSame(2, $loan->photos()->count());
        $this->assertNotNull($loan->departure_signature_url);
        Storage::disk(config('filesystems.uploads_disk'))->assertExists($loan->departure_signature_url);
        $this->assertDatabaseHas('activity_logs', ['entity_id' => $loan->id]);
    }

    public function test_at_least_two_photos_and_a_signature_are_required(): void
    {
        $vehicle = Vehicle::factory()->create();
        $type = LoanType::factory()->create();

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.store'), $this->payload($vehicle, $type, ['departure_photos' => [UploadedFile::fake()->image('a.jpg')]]))
            ->assertSessionHasErrors('departure_photos');
        $this->post(route('asset-loans.store'), $this->payload($vehicle, $type, ['departure_signature' => null]))->assertSessionHasErrors('departure_signature');
        $this->assertSame(0, AssetLoan::count());
    }

    public function test_a_vehicle_cannot_have_two_open_loans(): void
    {
        $loan = AssetLoan::factory()->create(['returned_on' => null]);

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.store'), $this->payload($loan->vehicle, LoanType::factory()->create()))
            ->assertSessionHasErrors('vehicle_id');
        $this->assertSame(1, AssetLoan::count());
    }

    public function test_rental_loans_require_an_amount_and_other_loans_discard_it(): void
    {
        $vehicle = Vehicle::factory()->create();
        $rental = LoanType::factory()->create(['is_rental' => true]);

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.store'), $this->payload($vehicle, $rental))->assertSessionHasErrors('rental_amount');
        $this->post(route('asset-loans.store'), $this->payload($vehicle, $rental, ['rental_amount' => 500]))->assertSessionHasNoErrors();
        $this->assertSame('500.00', AssetLoan::sole()->rental_amount);
    }

    public function test_return_requires_photos_and_marks_a_damaged_vehicle_inoperative(): void
    {
        $loan = AssetLoan::factory()->create(['returned_on' => null, 'photos_required' => true]);
        $data = ['returned_on' => today()->toDateString(), 'return_condition' => LoanConditionEnum::Damaged->value, 'damage_amount' => 250];

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.return', $loan), $data)->assertSessionHasErrors('return_photos');

        $this->post(route('asset-loans.return', $loan), [...$data, 'return_photos' => [$this->realImage('a.png'), $this->realImage('b.png')]])
            ->assertSessionHasNoErrors()->assertRedirect(route('asset-loans.show', $loan));

        $loan->refresh();
        $this->assertNotNull($loan->returned_on);
        $this->assertSame('250.00', $loan->damage_amount);
        $this->assertSame(OperationalStatusEnum::Inoperative, $loan->vehicle->fresh()->operational_status);
    }

    public function test_damage_amount_is_discarded_when_the_equipment_returns_in_good_condition(): void
    {
        $loan = AssetLoan::factory()->create(['returned_on' => null, 'photos_required' => false]);

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.return', $loan), ['returned_on' => today()->toDateString(), 'return_condition' => LoanConditionEnum::Good->value, 'damage_amount' => 999])
            ->assertSessionHasNoErrors();

        $this->assertNull($loan->fresh()->damage_amount);
        $this->assertNotSame(OperationalStatusEnum::Inoperative, $loan->vehicle->fresh()->operational_status);
    }

    public function test_a_returned_loan_cannot_be_returned_or_edited_again(): void
    {
        $loan = AssetLoan::factory()->create(['returned_on' => today()]);

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.return', $loan), [])->assertStatus(409);
        $this->put(route('asset-loans.update', $loan), [])->assertStatus(409);
        $this->get(route('asset-loans.edit', $loan))->assertForbidden();
    }

    public function test_notes_update_the_location_of_an_open_loan(): void
    {
        $loan = AssetLoan::factory()->create(['returned_on' => null, 'location' => 'Old']);

        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.notes', $loan), ['note' => 'Moved', 'location' => 'New site'])->assertRedirect();

        $this->assertSame('New site', $loan->fresh()->location);
        $this->assertSame(1, $loan->notes()->count());
        $this->actingAsRole(RolesEnum::Office)->post(route('asset-loans.notes', $loan), [])->assertSessionHasErrors('note');
    }

    public function test_index_filters_by_status_and_viewers_cannot_manage(): void
    {
        $open = AssetLoan::factory()->create(['returned_on' => null, 'expected_return_on' => today()->addDay()]);
        $overdue = AssetLoan::factory()->create(['returned_on' => null, 'expected_return_on' => today()->subDay()]);
        $returned = AssetLoan::factory()->create(['returned_on' => today()]);
        $ids = fn (string $status) => $this->actingAsRole(RolesEnum::Approver)->get(route('asset-loans.index', ['status' => $status]))->assertOk()->viewData('loans')->pluck('id')->sort()->values()->all();

        $this->assertSame([$open->id, $overdue->id], $ids('open'));
        $this->assertSame([$overdue->id], $ids('overdue'));
        $this->assertSame([$returned->id], $ids('returned'));
        $this->get(route('asset-loans.create'))->assertForbidden();
    }
}
