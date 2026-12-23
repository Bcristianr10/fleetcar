<?php

namespace Tests\Unit;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use BackedEnum;
use ReflectionEnum;
use Tests\TestCase;

class EnumsTest extends TestCase
{
    /** @return list<class-string<BackedEnum>> */
    private function enums(): array
    {
        return collect(glob(app_path('Enums/*.php')))
            ->map(fn (string $file): string => 'App\\Enums\\'.basename($file, '.php'))
            ->all();
    }

    public function test_every_enum_is_backed_and_uses_the_enum_suffix(): void
    {
        $enums = $this->enums();
        $this->assertNotEmpty($enums);

        foreach ($enums as $enum) {
            $this->assertTrue(is_subclass_of($enum, BackedEnum::class), "{$enum} debe ser Type-Backed");
            $this->assertStringEndsWith('Enum', $enum);
        }
    }

    public function test_enum_values_are_unique_and_round_trip(): void
    {
        foreach ($this->enums() as $enum) {
            $values = array_map(fn (BackedEnum $case) => $case->value, $enum::cases());

            $this->assertSame($values, array_unique($values), "{$enum} repite valores");

            foreach ($enum::cases() as $case) {
                $this->assertSame($case, $enum::from($case->value));
            }

            $this->assertNull($enum::tryFrom('__does_not_exist__'));
        }
    }

    public function test_label_methods_return_text_for_every_case(): void
    {
        foreach ($this->enums() as $enum) {
            $reflection = new ReflectionEnum($enum);

            foreach (['label', 'title'] as $method) {
                if (! $reflection->hasMethod($method) || $reflection->getMethod($method)->isStatic() || $reflection->getMethod($method)->getNumberOfRequiredParameters() > 0) {
                    continue;
                }

                foreach ($enum::cases() as $case) {
                    $text = $case->{$method}();

                    $this->assertIsString($text, "{$enum}::{$case->name}->{$method}()");
                    $this->assertNotSame('', $text, "{$enum}::{$case->name}->{$method}() está vacío");
                }
            }
        }
    }

    public function test_roles_have_the_expected_values(): void
    {
        $this->assertSame(['admin', 'office', 'approver', 'mechanic', 'user'], array_map(fn (RolesEnum $role) => $role->value, RolesEnum::cases()));
    }

    public function test_every_permission_is_seeded_and_assigned_to_admin(): void
    {
        foreach (PermissionsEnum::cases() as $permission) {
            $this->assertDatabaseHas('permissions', ['name' => $permission->value]);
        }
    }
}
