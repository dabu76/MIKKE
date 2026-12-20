<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

class PublicApiContractTest extends PublicApiTestCase
{
    public static function invalidQueries(): array
    {
        $cursor = fn (array $v): string => rtrim(strtr(base64_encode(json_encode($v)), '+/', '-_'), '=');

        return [
            'limit too small' => ['limit=0', 'limit'],
            'limit too large' => ['limit=51', 'limit'],
            'limit not a number' => ['limit=abc', 'limit'],
            'unknown category' => ['category=nope', 'category'],
            'unknown region' => ['region=nope', 'region'],
            'long search' => ['q='.str_repeat('a', 101), 'q'],
            'array search' => ['q[]=a', 'q'],
            'garbage cursor' => ['cursor=abc', 'cursor'],
            'array cursor' => ['cursor[]=abc', 'cursor'],
            'cursor with other columns' => ['cursor='.$cursor(['id' => 1, '_pointsToNextItems' => true]), 'cursor'],
            'cursor with bad values' => ['cursor='.$cursor([
                'created_at' => 'x', 'last_published_at' => 'x', 'public_id' => 'x', '_pointsToNextItems' => true,
            ]), 'cursor'],
            'cursor with impossible date' => ['cursor='.$cursor([
                'created_at' => '2026-13-45 00:00:00.000000+00:00', 'last_published_at' => '2026-13-45 00:00:00.000000+00:00',
                'public_id' => '0198c0de-0000-7000-8000-000000000000', '_pointsToNextItems' => true,
            ]), 'cursor'],
        ];
    }

    #[DataProvider('invalidQueries')]
    public function test_invalid_input_returns_field_errors(string $query, string $field): void
    {
        foreach (['places', 'contents'] as $resource) {
            $response = $this->getJson("/api/v1/{$resource}?{$query}");
            $this->assertError($response, 422, 'validation_error');
            $this->assertSame([$field], array_keys($response->json('error.details')));
        }
    }

    public function test_categories_are_returned_in_sort_order(): void
    {
        $this->category('second')->forceFill(['sort_order' => 2])->save();
        $this->category('first')->forceFill(['sort_order' => 1])->save();

        $this->getJson('/api/v1/categories')->assertOk()->assertExactJson(['data' => [
            ['slug' => 'first', 'name' => 'first'], ['slug' => 'second', 'name' => 'second'],
        ]]);
    }

    public function test_unknown_route_and_method_use_the_common_error_format(): void
    {
        $this->assertError($this->getJson('/api/v1/nope'), 404, 'not_found');
        $this->assertError($this->postJson('/api/v1/places'), 405, 'method_not_allowed');
    }

    public function test_server_errors_do_not_leak_details_even_in_debug(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/v1/_boom', fn () => throw new \RuntimeException('secret SQL'));

        $response = $this->getJson('/api/v1/_boom');

        $this->assertError($response, 500, 'server_error');
        $this->assertStringNotContainsString('secret', $response->getContent());
    }
}
