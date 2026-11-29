<?php

namespace Tests\Unit;

use App\Core\ConflictFinder;
use App\Core\FactNormalizer;
use App\Core\IdentityMatcher;
use PHPUnit\Framework\TestCase;

class ConflictAndIdentityTest extends TestCase
{
    private function fact(int $id, string $key, string $value, ?string $label = null): array
    {
        return ['id' => $id, 'fact_key' => $key, 'value' => $value,
            'group_key' => FactNormalizer::groupKey($key, $label, $value)];
    }

    public function test_different_phone_numbers_conflict(): void
    {
        $found = ConflictFinder::find([$this->fact(1, 'phone', '9876543210'), $this->fact(2, 'phone', '9123456780')]);

        $this->assertSame([1, 2], $found['phone']);
    }

    public function test_same_phone_in_different_formats_does_not_conflict(): void
    {
        $this->assertSame([], ConflictFinder::find([
            $this->fact(1, 'phone', '+91 98765-43210'), $this->fact(2, 'phone', '098765 43210'),
        ]));
    }

    public function test_prices_conflict_per_item_only(): void
    {
        $found = ConflictFinder::find([
            $this->fact(1, 'price', 'Rs. 100', 'Tea'), $this->fact(2, 'price', '₹120', 'tea'),
            $this->fact(3, 'price', '500', 'Cake'), $this->fact(4, 'price', '500.00', 'Cake'),
        ]);

        $this->assertCount(1, $found);
        $this->assertSame([1, 2], array_values($found)[0]);
    }

    public function test_multiple_services_are_not_a_conflict(): void
    {
        $this->assertSame([], ConflictFinder::find([$this->fact(1, 'service', 'Haircut'), $this->fact(2, 'service', 'Facial')]));
    }

    public function test_non_latin_item_names_stay_separate(): void
    {
        $this->assertNotSame(FactNormalizer::groupKey('price', 'चाय', '10'), FactNormalizer::groupKey('price', 'दूध', '20'));
    }

    public function test_same_name_in_another_city_needs_confirmation(): void
    {
        $result = IdentityMatcher::compare(['name' => 'Royal Spice', 'city' => 'Bhopal'], ['name' => 'Royal Spice', 'city' => 'Pune']);

        $this->assertSame(IdentityMatcher::UNCERTAIN, $result['verdict']);
        $this->assertContains('city', $result['differing']);
    }

    public function test_name_alone_is_never_a_match(): void
    {
        $result = IdentityMatcher::compare(['name' => 'Royal Spice', 'city' => 'Bhopal'], ['name' => 'Royal Spice']);

        $this->assertSame(IdentityMatcher::UNCERTAIN, $result['verdict']);
    }

    public function test_name_and_city_match(): void
    {
        $result = IdentityMatcher::compare(['name' => 'Royal Spice', 'city' => 'Bhopal'],
            ['name' => 'Royal Spice Restaurant', 'address' => 'Zone 1, Bhopal']);

        $this->assertSame(IdentityMatcher::MATCH, $result['verdict']);
    }

    public function test_matching_phone_cannot_override_a_different_city(): void
    {
        $result = IdentityMatcher::compare(['name' => 'Royal Spice', 'city' => 'Bhopal', 'phone' => '9000000001'],
            ['name' => 'Royal Spice', 'city' => 'Pune', 'phone' => '9000000001']);

        $this->assertSame(IdentityMatcher::UNCERTAIN, $result['verdict']);
    }
}
