<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CustomerAddressTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/customer/addresses';

    private const HOME = [
        'title' => 'خانه',
        'address' => 'رشت، گلسار',
        'latitude' => 37.28,
        'longitude' => 49.58,
    ];

    public function test_default_follows_customer_selection_and_deletion(): void
    {
        $this->actingAs(Customer::factory()->create()->user);
        $home = $this->postJson(self::URL, self::HOME)->assertCreated()
            ->assertJsonPath('data.is_default', true)->json('data.id');
        $work = $this->postJson(self::URL, ['title' => 'محل کار'] + self::HOME)->assertCreated()
            ->assertJsonPath('data.is_default', false)->json('data.id');

        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.0.id', $home);
        foreach ([1, 2] as $attempt) {
            $this->patchJson(self::URL."/$work/default")->assertOk()
                ->assertJsonPath('data.id', $work)->assertJsonPath('data.is_default', true);
        }
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.0.id', $work)
            ->assertJsonPath('data.1.id', $home)->assertJsonPath('data.1.is_default', false);

        $this->deleteJson(self::URL."/$work")->assertOk();
        $this->getJson(self::URL)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $home)->assertJsonPath('data.0.is_default', true);
        $this->deleteJson(self::URL."/$home")->assertOk();
        $this->getJson(self::URL)->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_deleting_default_promotes_newest_remaining_address(): void
    {
        $customer = Customer::factory()->create();
        $old = CustomerAddress::factory()->for($customer)->create();
        $default = CustomerAddress::factory()->for($customer)->create(['is_default' => true]);
        $new = CustomerAddress::factory()->for($customer)->create();
        $this->actingAs($customer->user)->deleteJson(self::URL."/{$default->id}")->assertOk();
        $this->assertFalse($old->refresh()->is_default);
        $this->assertTrue($new->refresh()->is_default);
    }

    public function test_update_persists_zero_coordinates_and_normalizes_recipient_phone(): void
    {
        $address = CustomerAddress::factory()->create(['is_default' => true]);
        $payload = ['latitude' => 0, 'longitude' => 0, 'recipient_name' => 'مینا', 'recipient_phone' => '۰۹۱۲۱۲۳۴۵۶۷'] + self::HOME;
        $this->actingAs($address->customer->user)->putJson(self::URL."/{$address->id}", $payload)
            ->assertOk()->assertJsonPath('data.is_default', true);
        $this->assertDatabaseHas('customer_addresses', ['id' => $address->id, 'recipient_phone' => '09121234567'] + $payload);
    }

    public function test_guests_get_401_on_every_address_route(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, self::HOME)->assertUnauthorized();
        $this->putJson(self::URL.'/1', self::HOME)->assertUnauthorized();
        $this->patchJson(self::URL.'/1/default')->assertUnauthorized();
        $this->deleteJson(self::URL.'/1')->assertUnauthorized();
    }

    public function test_customer_cannot_read_or_change_another_customers_address(): void
    {
        $other = CustomerAddress::factory()->create(['title' => 'خصوصی']);
        $own = CustomerAddress::factory()->create(['is_default' => true]);
        $url = self::URL."/{$other->id}";
        $this->actingAs($own->customer->user)->getJson(self::URL)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
        $this->putJson($url, self::HOME)->assertNotFound();
        $this->patchJson($url.'/default')->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->assertSame('خصوصی', $other->refresh()->title);
        $this->assertFalse($other->is_default);
        $this->assertTrue($own->refresh()->is_default);
    }

    public function test_profile_is_required_to_create_an_address(): void
    {
        $this->actingAs(User::factory()->create())->postJson(self::URL, self::HOME)
            ->assertUnprocessable()->assertJsonValidationErrors(['profile']);
        $this->assertDatabaseCount('customer_addresses', 0);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidAddresses(): iterable
    {
        foreach (['latitude', 'longitude', 'title', 'address'] as $field) {
            yield "missing $field" => [Arr::except(self::HOME, $field), $field];
        }
        foreach (['latitude' => [-91, 91], 'longitude' => [-181, 181]] as $field => $values) {
            foreach ($values as $value) {
                yield "$field $value" => [[$field => $value] + self::HOME, $field];
            }
        }
        yield 'recipient without phone' => [self::HOME + ['recipient_name' => 'مینا'], 'recipient_phone'];
        yield 'phone without recipient' => [self::HOME + ['recipient_phone' => '09121234567'], 'recipient_name'];
        yield 'invalid mobile' => [self::HOME + ['recipient_name' => 'مینا', 'recipient_phone' => '123'], 'recipient_phone'];
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidAddresses')]
    public function test_invalid_address_returns_422_on_create_and_update(array $payload, string $field): void
    {
        $address = CustomerAddress::factory()->create(['title' => 'نشانی اولیه']);
        $this->actingAs($address->customer->user)->postJson(self::URL, $payload)
            ->assertUnprocessable()->assertJsonValidationErrors([$field]);
        $this->putJson(self::URL."/{$address->id}", $payload)
            ->assertUnprocessable()->assertJsonValidationErrors([$field]);
        $this->assertDatabaseCount('customer_addresses', 1);
        $this->assertSame('نشانی اولیه', $address->refresh()->title);
    }
}
