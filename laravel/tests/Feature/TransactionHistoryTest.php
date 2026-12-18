<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_transaction_history(): void
    {
        $this->getJson('/api/transactions')->assertUnauthorized();
    }

    public function test_history_is_paginated_ordered_and_includes_the_standard_envelope(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->forUser($user)->expense()->create();

        $transactions = collect();

        for ($day = 1; $day <= 25; $day++) {
            $transactions->push($this->makeTransaction($user, [
                'category_id' => $category->id,
                'type' => 'expense',
                'transaction_date' => sprintf('2026-01-%02d', $day),
                'description' => "Transaction {$day}",
            ]));
        }

        $this->makeTransaction($otherUser, [
            'transaction_date' => '2026-12-31',
            'description' => 'Another user transaction',
        ]);

        $response = $this->actingAs($user, 'api')->getJson('/api/transactions');

        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.from', 1)
            ->assertJsonPath('meta.to', 20)
            ->assertJsonPath('links.prev', null)
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'type',
                    'amount',
                    'transaction_date',
                    'description',
                    'category' => ['id', 'name', 'type', 'icon', 'color', 'is_predefined'],
                    'created_at',
                    'updated_at',
                ]],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => [
                    'current_page',
                    'from',
                    'last_page',
                    'links',
                    'path',
                    'per_page',
                    'to',
                    'total',
                ],
            ]);

        $this->assertSame($transactions->last()->id, $response->json('data.0.id'));
        $this->assertNotNull($response->json('links.next'));

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?per_page=5&page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 5);
    }

    public function test_same_day_transactions_use_id_desc_as_a_stable_tiebreaker(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->forUser($user)->expense()->create();
        $ids = [];

        for ($i = 0; $i < 3; $i++) {
            $ids[] = $this->makeTransaction($user, [
                'category_id' => $category->id,
                'transaction_date' => '2026-12-15',
            ])->id;
        }

        $response = $this->actingAs($user, 'api')->getJson('/api/transactions');

        $response->assertOk();
        $this->assertSame(array_reverse($ids), array_column($response->json('data'), 'id'));
    }

    public function test_pagination_links_preserve_active_filters(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 3; $i++) {
            $this->makeTransaction($user, [
                'type' => 'expense',
                'description' => "Txn {$i}",
            ]);
        }

        $response = $this->actingAs($user, 'api')->getJson('/api/transactions?'.http_build_query([
            'search' => 'Txn',
            'type' => 'expense',
            'per_page' => 2,
            'page' => 1,
        ]));

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $nextLink = $response->json('links.next');

        $this->assertNotNull($nextLink);
        $this->assertStringContainsString('search=Txn', $nextLink);
        $this->assertStringContainsString('type=expense', $nextLink);
        $this->assertStringContainsString('per_page=2', $nextLink);
        $this->assertStringContainsString('page=2', $nextLink);
    }

    public function test_search_is_case_insensitive_and_ignores_null_and_blank_terms(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->forUser($user)->expense()->create();

        $this->makeTransaction($user, ['category_id' => $category->id, 'description' => 'Coffee with team']);
        $this->makeTransaction($user, ['category_id' => $category->id, 'description' => 'coffee beans']);
        $this->makeTransaction($user, ['category_id' => $category->id, 'description' => 'Taxi to office']);
        $this->makeTransaction($user, ['category_id' => $category->id, 'description' => null]);

        $response = $this->actingAs($user, 'api')->getJson('/api/transactions?'.http_build_query([
            'search' => 'COFFEE',
        ]));

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->assertEqualsCanonicalizing(
            ['Coffee with team', 'coffee beans'],
            array_column($response->json('data'), 'description')
        );

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['search' => '   ']))
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('meta.total', 4);
    }

    public function test_search_treats_like_wildcards_as_literal_characters(): void
    {
        $user = User::factory()->create();

        $this->makeTransaction($user, ['description' => '50% off']);
        $this->makeTransaction($user, ['description' => '500 off']);
        $this->makeTransaction($user, ['description' => 'code a_b']);
        $this->makeTransaction($user, ['description' => 'code axb']);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['search' => '%']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.description', '50% off');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['search' => '_']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.description', 'code a_b');
    }

    public function test_filters_can_be_applied_individually(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $expenseCategory = Category::factory()->forUser($user)->expense()->create();
        $incomeCategory = Category::factory()->forUser($user)->income()->create();
        $predefinedCategory = Category::factory()->expense()->create();
        $otherCategory = Category::factory()->forUser($otherUser)->expense()->create();

        $expense = $this->makeTransaction($user, [
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'transaction_date' => '2026-12-10',
        ]);
        $income = $this->makeTransaction($user, [
            'category_id' => $incomeCategory->id,
            'type' => 'income',
            'transaction_date' => '2026-12-15',
        ]);
        $predefined = $this->makeTransaction($user, [
            'category_id' => $predefinedCategory->id,
            'type' => 'expense',
            'transaction_date' => '2026-12-20',
        ]);
        $this->makeTransaction($user, [
            'category_id' => $expenseCategory->id,
            'type' => 'expense',
            'transaction_date' => '2027-01-01',
        ]);
        $this->makeTransaction($otherUser, [
            'category_id' => $otherCategory->id,
            'type' => 'expense',
            'transaction_date' => '2026-12-15',
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?type=income')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $income->id);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['category_id' => $expenseCategory->id]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['category_id' => $predefinedCategory->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $predefined->id);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?date_from=2026-12-15&date_to=2026-12-20')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $predefined->id)
            ->assertJsonPath('data.1.id', $income->id);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?date_from=2026-12-15&date_to=2026-12-15')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $income->id);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?date_from=2026-12-20')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_all_filters_combine_with_and_semantics(): void
    {
        $user = User::factory()->create();
        $food = Category::factory()->forUser($user)->expense()->create(['name' => 'Food']);
        $transport = Category::factory()->forUser($user)->expense()->create(['name' => 'Transport']);
        $income = Category::factory()->forUser($user)->income()->create(['name' => 'Refund']);

        $matching = $this->makeTransaction($user, [
            'category_id' => $food->id,
            'type' => 'expense',
            'transaction_date' => '2026-12-15',
            'description' => 'Coffee with team',
        ]);
        $this->makeTransaction($user, [
            'category_id' => $food->id,
            'type' => 'expense',
            'transaction_date' => '2026-11-30',
            'description' => 'Coffee last month',
        ]);
        $this->makeTransaction($user, [
            'category_id' => $transport->id,
            'type' => 'expense',
            'transaction_date' => '2026-12-15',
            'description' => 'Coffee taxi',
        ]);
        $this->makeTransaction($user, [
            'category_id' => $income->id,
            'type' => 'income',
            'transaction_date' => '2026-12-15',
            'description' => 'Coffee refund',
        ]);

        $response = $this->actingAs($user, 'api')->getJson('/api/transactions?'.http_build_query([
            'search' => 'coffee',
            'type' => 'expense',
            'category_id' => $food->id,
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $matching->id);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query([
                'type' => 'income',
                'category_id' => $food->id,
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_user_isolation_hides_other_users_transactions_and_ignores_user_id_input(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $own = $this->makeTransaction($user, ['description' => 'Own transaction']);
        $this->makeTransaction($user, ['description' => 'Own second transaction']);
        $other = $this->makeTransaction($otherUser, ['description' => 'Shared keyword transaction']);

        $response = $this->actingAs($user, 'api')->getJson('/api/transactions?'.http_build_query([
            'user_id' => $otherUser->id,
        ]));

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->assertNotContains($other->id, array_column($response->json('data'), 'id'));

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['search' => 'Shared keyword']))
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_empty_history_returns_an_empty_paginated_response(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.from', null)
            ->assertJsonPath('meta.to', null)
            ->assertJsonPath('links.prev', null)
            ->assertJsonPath('links.next', null);
    }

    public function test_invalid_history_query_parameters_return_validation_errors(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignCategory = Category::factory()->forUser($otherUser)->expense()->create();
        $deletedCategory = Category::factory()->forUser($user)->expense()->create();
        $deletedCategory->delete();

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?type=transfer')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?date_from=2026-13-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_from');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?date_from=2026-12-31&date_to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to')
            ->assertJsonPath('message', 'The end date must be after or equal to the start date.');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['category_id' => 999999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['category_id' => $foreignCategory->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id')
            ->assertJsonPath('message', 'The selected category is invalid or not accessible.');

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['category_id' => $deletedCategory->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_soft_deleted_transactions_are_hidden_but_soft_deleted_categories_still_render(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->forUser($user)->expense()->create(['name' => 'Old category']);

        $kept = $this->makeTransaction($user, [
            'category_id' => $category->id,
            'description' => 'Kept transaction',
        ]);
        $deleted = $this->makeTransaction($user, [
            'category_id' => $category->id,
            'description' => 'Deleted transaction',
        ]);

        $deleted->delete();
        $category->delete();

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kept->id)
            ->assertJsonPath('data.0.category.id', $category->id)
            ->assertJsonPath('data.0.category.name', 'Old category')
            ->assertJsonPath('data.0.category.is_predefined', false);

        $this->actingAs($user, 'api')
            ->getJson('/api/transactions?'.http_build_query(['category_id' => $category->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    private function makeTransaction(User $user, array $attributes = []): Transaction
    {
        $type = $attributes['type'] ?? 'expense';
        $categoryId = $attributes['category_id'] ?? Category::factory()->create([
            'user_id' => $user->id,
            'type' => $type,
        ])->id;

        return Transaction::factory()->create(array_merge($attributes, [
            'user_id' => $user->id,
            'category_id' => $categoryId,
            'type' => $type,
        ]));
    }
}
