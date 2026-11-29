<?php

namespace Tests\Unit;

use App\Core\GroundingGuard;
use App\Core\SectionSchema;
use App\Core\SiteComposer;
use App\Core\SiteTheme;
use PHPUnit\Framework\TestCase;

class GroundingAndComposerTest extends TestCase
{
    private array $business = ['name' => 'Sample Cafe', 'city' => 'Testpur', 'category' => 'restaurant'];

    private function fact(string $key, string $value, ?string $label = null): array
    {
        return ['fact_key' => $key, 'value' => $value, 'item_label' => $label];
    }

    public function test_invented_claims_are_rejected(): void
    {
        foreach (['Serving Testpur since 1998', 'An award-winning cafe', 'The best tea in town', '20 years of experience',
            'Loved by hundreds of customers', 'Free home delivery', 'Call 9000000009', 'Twenty years of service', 'Write to a@b.com'] as $text) {
            $this->assertNotSame([], GroundingGuard::violations($text, 'Sample Cafe Testpur tea'), $text);
        }
    }

    public function test_plain_copy_and_supported_claims_pass(): void
    {
        $this->assertSame([], GroundingGuard::violations('Stop by Sample Cafe in Testpur for a cup of tea.', 'Sample Cafe Testpur tea'));
        $this->assertSame([], GroundingGuard::violations('We offer home delivery.', 'We offer home delivery'));
    }

    public function test_sections_without_facts_are_omitted(): void
    {
        $types = array_column(SiteComposer::skeleton($this->business, [], false), 'type');

        $this->assertSame(['hero', 'footer'], $types);
    }

    public function test_sections_come_from_approved_facts(): void
    {
        $sections = SiteComposer::skeleton($this->business, [
            $this->fact('phone', '9000000001'), $this->fact('service', 'Catering'),
            $this->fact('price', 'Rs. 20', 'Tea'),
        ], true);
        $byType = array_column($sections, 'content', 'type');

        $this->assertSame('9000000001', $byType['contact']['phone']);
        $this->assertSame('Rs. 20', $byType['pricing']['items'][0]['price']);
        $this->assertArrayHasKey('gallery', $byType);
        foreach (['testimonials', 'hours', 'why_us'] as $absent) {
            $this->assertArrayNotHasKey($absent, $byType);
        }
    }

    public function test_ai_cannot_change_facts_or_add_items(): void
    {
        $base = ['heading' => 'Menu', 'intro' => '', 'items' => [['name' => 'Tea', 'price' => '20', 'description' => '']]];
        $result = SiteComposer::applyCopy('pricing', $base, ['heading' => 'Our menu', 'items' => [
            ['name' => 'Tea', 'price' => '999', 'description' => 'A cup of tea.'],
            ['name' => 'Lobster', 'price' => '5', 'description' => 'Invented'],
        ]], 'Sample Cafe Tea 20');

        $this->assertSame([['name' => 'Tea', 'price' => '20', 'description' => 'A cup of tea.']], $result['content']['items']);
        $this->assertSame('Our menu', $result['content']['heading']);
    }

    public function test_rejected_copy_keeps_previous_value(): void
    {
        $result = SiteComposer::applyCopy('hero', ['headline' => 'Sample Cafe', 'subheadline' => '', 'cta_label' => ''],
            ['headline' => 'The #1 cafe'], 'Sample Cafe');

        $this->assertSame('Sample Cafe', $result['content']['headline']);
        $this->assertSame(0, $result['applied']);
        $this->assertCount(1, $result['rejected']);
    }

    public function test_ai_cannot_write_contact_details_or_testimonials(): void
    {
        $this->assertNotContains('phone', SectionSchema::SECTIONS['contact']['ai']);
        $this->assertSame([], SectionSchema::SECTIONS['testimonials']['ai']);
        $this->assertSame([], SectionSchema::SECTIONS['hours']['ai']);
    }

    public function test_rejected_values_are_detected_before_publishing(): void
    {
        $sections = [['type' => 'contact', 'content' => ['phone' => '9000000001']]];
        $rejected = [$this->fact('phone', '+91 90000 00001')];

        $this->assertCount(1, SiteComposer::rejectedValuesInUse($sections, $rejected, []));
        $this->assertSame([], SiteComposer::rejectedValuesInUse($sections, $rejected, [$this->fact('phone', '9000000001')]));
    }

    public function test_sanitize_discards_unknown_and_non_string_fields(): void
    {
        $clean = SectionSchema::sanitize('hero', ['headline' => ['x'], 'evil' => 'y', 'subheadline' => str_repeat('a', 999)]);

        $this->assertSame('', $clean['headline']);
        $this->assertArrayNotHasKey('evil', $clean);
        $this->assertSame(300, strlen($clean['subheadline']));
    }

    public function test_every_palette_meets_wcag_aa_contrast(): void
    {
        $luminance = function (string $hex): float {
            [$r, $g, $b] = array_map(function ($c) {
                $c = hexdec($c) / 255;

                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $ratio = function (string $a, string $b) use ($luminance): float {
            $v = [$luminance($a), $luminance($b)];

            return (max($v) + 0.05) / (min($v) + 0.05);
        };
        foreach (SiteTheme::PALETTES as $name => [$accent, $dark, $bg, $soft, $text]) {
            foreach ([['#ffffff', $accent], ['#ffffff', $dark], [$text, $bg], [$text, $soft], [$accent, $bg], [$accent, $soft]] as [$fg, $back]) {
                $this->assertGreaterThanOrEqual(4.5, $ratio($fg, $back), "$name $fg on $back");
            }
        }
    }
}
