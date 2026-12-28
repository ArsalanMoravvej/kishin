<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CustomerProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/customer/profile';

    private const NAMES = ['first_name' => 'ارسلان', 'last_name' => 'مروج'];

    public function test_guests_cannot_read_or_save_a_profile(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertUnauthorized()
            ->assertJsonPath('message', __('auth.unauthenticated'));

        $this->putJson(self::ENDPOINT, self::NAMES)
            ->assertUnauthorized()
            ->assertJsonPath('message', __('auth.unauthenticated'));

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_reading_an_incomplete_profile_does_not_create_it(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->getJson(self::ENDPOINT)->assertOk()->assertExactJson([
            'data' => [
                'first_name' => null,
                'last_name' => null,
                'phone' => $user->phone,
                'is_complete' => false,
            ],
        ]);

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_only_the_signed_in_users_profile_is_returned(): void
    {
        $other = Customer::factory()->for(User::factory()->state(['phone' => '09121111111']))->create(['first_name' => 'سارا']);
        $user = $this->verifiedUser();
        Customer::factory()->for($user)->create(self::NAMES);

        $response = $this->actingAs($user)->getJson(self::ENDPOINT.'?user_id='.$other->user_id)
            ->assertOk()->assertExactJson([
                'data' => self::NAMES + ['phone' => $user->phone, 'is_complete' => true],
            ]);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_saving_a_new_profile_preserves_the_verified_phone(): void
    {
        $user = $this->verifiedUser();
        $response = $this->actingAs($user)->putJson(self::ENDPOINT, self::NAMES + ['phone' => '09111111111'])
            ->assertOk()->assertExactJson([
                'data' => self::NAMES + ['phone' => '09121234567', 'is_complete' => true],
                'message' => __('customer.profile_saved'),
            ]);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertDatabaseHas('customers', self::NAMES + ['user_id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'phone' => '09121234567']);
    }

    public function test_update_changes_only_the_existing_profile_even_with_another_users_id(): void
    {
        $other = Customer::factory()->for(User::factory()->state(['phone' => '09121111111']))->create(['first_name' => 'Sara', 'last_name' => 'Azadi']);
        $user = $this->verifiedUser();
        $profile = Customer::factory()->for($user)->create(self::NAMES);
        $names = ['first_name' => 'Ali', 'last_name' => 'Karimi'];

        $this->actingAs($user)->putJson(self::ENDPOINT, $names + ['user_id' => $other->user_id, 'id' => $other->id])
            ->assertOk()->assertJsonPath('data', $names + ['phone' => $user->phone, 'is_complete' => true]);

        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('customers', $names + ['id' => $profile->id, 'user_id' => $user->id]);
        $this->assertDatabaseHas('customers', [
            'id' => $other->id, 'user_id' => $other->user_id, 'first_name' => 'Sara', 'last_name' => 'Azadi',
        ]);
    }

    /** @return iterable<string, array{string, mixed, string}> */
    public static function invalidNames(): iterable
    {
        foreach (['first_name', 'last_name'] as $field) {
            yield "missing $field" => [$field, null, 'name_required'];
            yield "non-string $field" => [$field, ['Ali'], 'name_invalid'];
            yield "long $field" => [$field, str_repeat('م', 101), 'name_too_long'];
        }
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_names_return_422_without_saving(string $field, mixed $value, string $message): void
    {
        $payload = self::NAMES;
        if ($value === null) {
            unset($payload[$field]);
        } else {
            $payload[$field] = $value;
        }

        $this->actingAs($this->verifiedUser())->putJson(self::ENDPOINT, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field])
            ->assertJsonPath("errors.$field.0", __("customer.$message", [
                'attribute' => __("customer.$field"),
                'max' => 100,
            ]));

        $this->assertDatabaseCount('customers', 0);
    }

    private function verifiedUser(): User
    {
        return User::factory()->create(['phone' => '09121234567', 'phone_verified_at' => now()]);
    }
}
