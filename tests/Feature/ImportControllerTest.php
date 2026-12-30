<?php

namespace Tests\Feature;

use App\Enums\RolesEnum;
use App\Models\Company;
use App\Models\Item;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    private function csv(string $content, string $name = 'import.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function vehiclesCsv(string ...$rows): UploadedFile
    {
        return $this->csv(implode("\r\n", ['plate;company;current_km;warranty_until_date;warranty_until_km;category;description;engine_type;vin;engine_number;model;operational_status;ownership;unit_code', ...$rows]));
    }

    public function test_vehicles_are_imported_with_normalized_plates_and_dates(): void
    {
        $company = Company::factory()->create(['name' => 'Acme']);

        $this->actingAsRole(RolesEnum::Office)->post(route('vehicles.import.store'), ['file' => $this->vehiclesCsv('abc 123;acme;1500;31/12/2027;;LIGHT;Pickup;;;;;;;')])
            ->assertSessionHasNoErrors()->assertRedirect(route('vehicles.index'));

        $vehicle = Vehicle::sole();
        $this->assertSame('ABC123', $vehicle->plate);
        $this->assertSame($company->id, $vehicle->company_id);
        $this->assertSame(1500, $vehicle->current_km);
        $this->assertSame('2027-12-31', $vehicle->warranty_until_date->toDateString());
        $this->assertDatabaseHas('activity_logs', ['entity_id' => $vehicle->id]);
    }

    public function test_existing_plates_are_skipped(): void
    {
        $company = Company::factory()->create(['name' => 'Acme']);
        Vehicle::factory()->create(['plate' => 'ABC123', 'company_id' => $company->id, 'current_km' => 10]);

        $this->actingAsRole(RolesEnum::Office)->post(route('vehicles.import.store'), ['file' => $this->vehiclesCsv('ABC123;Acme;99999;;;;;;;;;;;', 'XYZ789;Acme;5;;;;;;;;;;;')])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Vehicle::count());
        $this->assertSame(10, Vehicle::where('plate', 'ABC123')->value('current_km'));
    }

    public function test_one_invalid_line_rolls_back_the_whole_file_and_reports_the_line(): void
    {
        Company::factory()->create(['name' => 'Acme']);

        $this->actingAsRole(RolesEnum::Office)->post(route('vehicles.import.store'), ['file' => $this->vehiclesCsv('GOOD111;Acme;5;;;;;;;;;;;', 'BAD222;Nobody;5;;;;;;;;;;;')])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Vehicle::count());
        $this->assertStringContainsString('Line 3', session('errors')->first('file'));
    }

    public function test_file_must_have_the_template_columns_and_at_least_one_record(): void
    {
        $this->actingAsRole(RolesEnum::Office);

        $this->post(route('vehicles.import.store'), ['file' => $this->csv("foo;bar\r\n1;2")])->assertSessionHasErrors('file');
        $this->post(route('vehicles.import.store'), ['file' => $this->vehiclesCsv()])->assertSessionHasErrors('file');
        $this->post(route('vehicles.import.store'), [])->assertSessionHasErrors('file');
        $this->post(route('vehicles.import.store'), ['file' => UploadedFile::fake()->create('x.pdf', 10)])->assertSessionHasErrors('file');
    }

    public function test_items_are_imported_with_comma_delimiter_and_duplicates_by_name_are_skipped(): void
    {
        Item::factory()->create(['name' => 'Oil Filter']);
        $csv = $this->csv("name,type,unit,lifespan_km,lifespan_days,warning_km,warning_days\n\"Brake pad\",PART,unit,40000,365,2000,15\noil filter,PART,unit,,,,\n");

        $this->actingAsRole(RolesEnum::Office)->post(route('items.import.store'), ['file' => $csv])->assertSessionHasNoErrors();

        $this->assertSame(2, Item::count());
        $this->assertSame(40000, Item::where('name', 'Brake pad')->value('lifespan_km'));
    }

    public function test_windows_1252_files_are_converted(): void
    {
        $content = mb_convert_encoding("name;type;unit\r\nFiltro de aceite ñ;SUPPLY;unidad", 'Windows-1252', 'UTF-8');

        $this->actingAsRole(RolesEnum::Office)->post(route('items.import.store'), ['file' => $this->csv($content)])->assertSessionHasNoErrors();

        $this->assertSame('Filtro de aceite ñ', Item::sole()->name);
    }

    public function test_template_download_lists_the_columns_and_permission_is_required(): void
    {
        $response = $this->actingAsRole(RolesEnum::Office)->get(route('vehicles.import.template'))->assertOk();
        $this->assertStringContainsString('plate;company;current_km', $response->streamedContent());
        $this->actingAsRole(RolesEnum::Mechanic)->post(route('vehicles.import.store'), [])->assertForbidden();
    }
}
