<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Company::exists()) {
            return;
        }

        $companies = Company::factory(2)->create();
        $workshops = Workshop::factory(2)->create();
        $items = Item::factory(8)->create()->concat(Item::factory(4)->part()->create());

        $companies->each(function (Company $company) use ($workshops): void {
            $company->workshops()->attach($workshops);
            Vehicle::factory(5)->for($company, 'company')->create();
        });

        Supplier::factory(3)->create()->each(fn (Supplier $supplier) => $supplier->items()->attach($items->random(5)));
    }
}
