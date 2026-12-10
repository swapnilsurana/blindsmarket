<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\CreatesCheckoutSchema;
use Tests\TestCase;

class TrackOrderLinkTest extends TestCase
{
    use CreatesCheckoutSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCheckoutSchema();
        $this->setUpLayoutSchema();
    }

    public function test_guest_track_order_links_target_login_offcanvas_with_valid_selector(): void
    {
        $html = view('layouts.app')->render();

        $this->assertStringNotContainsString('/#login', $html);
        $this->assertStringContainsString('data-bs-toggle="offcanvas" data-bs-target="#login" data-url="' . route('user.orders') . '" href="#login"', $html);
        $this->assertMatchesRegularExpression(
            '/<a[^>]*class="footer-track-order"[^>]*data-bs-toggle="offcanvas"[^>]*data-bs-target="#login"[^>]*href="#login"/s',
            $html
        );
    }

    public function test_authenticated_track_order_links_navigate_directly_without_offcanvas_toggle(): void
    {
        $user = User::create([
            'name' => 'Track User',
            'email' => 'track@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($user);

        $html = view('layouts.app')->render();
        $ordersUrl = route('user.orders');

        $this->assertMatchesRegularExpression(
            '/<a\s+href="' . preg_quote($ordersUrl, '/') . '"\s+id="track_ord"/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+class="footer-track-order"\s+href="' . preg_quote($ordersUrl, '/') . '"\s*>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<a[^>]*class="footer-track-order"[^>]*>/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a[^>]*id="track_ord"[^>]*data-bs-toggle="offcanvas"/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a[^>]*class="footer-track-order"[^>]*data-bs-toggle="offcanvas"/s',
            $html
        );
    }
}
