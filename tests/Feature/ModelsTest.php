<?php

namespace Tests\Feature;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    /** @return list<class-string<Model>> */
    private function models(): array
    {
        return collect(glob(app_path('Models/*.php')))
            ->map(fn (string $file): string => 'App\\Models\\'.basename($file, '.php'))
            ->filter(fn (string $class): bool => is_subclass_of($class, Model::class))
            ->values()->all();
    }

    public function test_every_model_with_a_factory_can_be_created(): void
    {
        $created = 0;

        foreach ($this->models() as $model) {
            if (! in_array(HasFactory::class, class_uses_recursive($model), true)) {
                continue;
            }

            $record = $model::factory()->create();

            $this->assertTrue($record->exists, "{$model} no se pudo crear con su factory");
            $created++;
        }

        $this->assertGreaterThan(50, $created);
    }

    public function test_every_declared_relation_resolves_and_can_be_queried(): void
    {
        $checked = 0;

        foreach ($this->models() as $model) {
            if (! in_array(HasFactory::class, class_uses_recursive($model), true)) {
                continue;
            }

            $record = $model::factory()->create();

            foreach ((new ReflectionClass($model))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $returns = $method->getReturnType()?->getName();

                if ($method->class !== $model || $method->getNumberOfParameters() > 0 || ! $returns || ! is_subclass_of($returns, Relation::class)) {
                    continue;
                }

                $relation = $record->{$method->name}();

                $this->assertInstanceOf(Relation::class, $relation, "{$model}::{$method->name}");
                $this->assertTrue(class_exists($relation->getRelated()::class), "{$model}::{$method->name} apunta a un modelo inexistente");
                // Ejecuta la consulta: detecta columnas o tablas inexistentes.
                $relation->getResults();
                $checked++;
            }
        }

        $this->assertGreaterThan(100, $checked);
    }

    public function test_user_factory_defaults_to_a_unique_login(): void
    {
        $users = UserFactory::new()->count(3)->create();

        $this->assertCount(3, $users->pluck('username')->unique());
        $this->assertCount(3, $users->pluck('email')->unique());
    }
}
