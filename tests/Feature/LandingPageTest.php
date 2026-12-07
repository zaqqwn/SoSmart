<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public landing page (HomeController): the stall shows the newest real
 * listings as price tags, without exposing who is selling them.
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private function seller(string $name, string $email, string $matric): Seller
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'secret1234']);
        $user->account_status    = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);
        $student->buyer()->create([]);

        return $student->seller()->create([]);
    }

    public function test_a_visitor_sees_real_listings_as_price_tags_without_seller_names(): void
    {
        $food   = Category::create(['name' => 'Food Runner', 'slug' => 'food-runner', 'icon' => 'food', 'type' => 'service']);
        $danish = $this->seller('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');

        $nasiLemak = $danish->listings()->create([
            'category_id' => $food->id,
            'title'       => 'Nasi Lemak Run',
            'description' => 'Breakfast from the cafe.',
            'price'       => '2.00',
            'price_unit'  => 'per bungkus',
        ]);

        $paused = $danish->listings()->create([
            'category_id' => $food->id,
            'title'       => 'Paused Roti Canai',
            'description' => 'Not today.',
            'price'       => '1.50',
            'price_unit'  => 'per keping',
        ]);
        $paused->markUnavailable();

        $this->get('/')
            ->assertOk()
            ->assertSee('The campus market, run by UiTM students.')
            ->assertSee('Nasi Lemak Run')
            // The stall's heading says plainly what the tags are (was "Just in").
            ->assertSee('Newest listings')
            ->assertDontSee('Just in')
            ->assertSee('RM2.00')
            ->assertSee('per bungkus')
            // View only: choosing a listing from the stall would be a use case
            // of its own, so a tag is a card, not a link.
            ->assertSee('<div class="tag-card">', false)
            ->assertDontSee('href="'.route('listings.show', $nasiLemak).'"', false)
            ->assertDontSee('Paused Roti Canai')
            ->assertDontSee('Danish Haikal')
            ->assertSee('<strong>1</strong> listing from', false)
            ->assertSee('<strong>1</strong> seller, open now', false)
            ->assertSee('<main class="page-body" id="main-content">', false)
            // The hero is the full stall in the pasar malam scene; the scene is decoration only.
            ->assertSee('data-scene', false)
            ->assertSee('<div class="scene" aria-hidden="true">', false)
            ->assertSee('class="stall stall-scene"', false)
            // The stall is a CSS 3D box: frame and counter in front of the back wall.
            ->assertSee('<div class="stall-view">', false)
            ->assertSee('class="stall-counter"', false)
            // No flythrough (dropped 1 December 2026): the hero is one screen.
            ->assertDontSee('data-flythrough', false)
            ->assertSee('js/market-scene.js', false)
            ->assertDontSee('CSP650');
    }

    public function test_log_in_and_register_show_the_form_without_a_stall(): void
    {
        $food   = Category::create(['name' => 'Food Runner', 'slug' => 'food-runner', 'icon' => 'food', 'type' => 'service']);
        $danish = $this->seller('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');

        $danish->listings()->create([
            'category_id' => $food->id,
            'title'       => 'Breakfast Run',
            'description' => 'Roti canai to your kolej.',
            'price'       => '4.00',
            'price_unit'  => 'per delivery',
        ]);

        foreach (['/login', '/register'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('class="auth-card"', false)
                // The live count stays; the stall and its tags are landing-only.
                ->assertSee('1 listing from 1 seller, open now.')
                ->assertDontSee('Breakfast Run')
                ->assertDontSee('Danish Haikal')
                // The form stands alone, centred, in the same pasar malam.
                ->assertSee('class="auth-scene market-scene" data-scene', false)
                ->assertSee('class="auth-shell auth-shell-single"', false)
                ->assertDontSee('stall-scene')
                ->assertDontSee('data-stall-sign', false)
                ->assertDontSee('css/stall.css', false)
                ->assertDontSee('js/stall-sign.js', false)
                ->assertSee('js/market-scene.js', false)
                // Focused by form-errors.js on a desktop only, never by the browser on a phone.
                ->assertSee('data-autofocus', false)
                ->assertDontSee(' autofocus ', false);
        }
    }

    public function test_verify_shows_the_scene_behind_the_card_without_a_stall(): void
    {
        $this->withSession([\App\Http\Controllers\Auth\VerifyOtpController::SESSION_KEY => 'aina@student.uitm.edu.my'])
            ->get(route('verify.show'))
            ->assertOk()
            ->assertSee('Check your email')
            ->assertSee('class="auth-scene market-scene" data-scene', false)
            ->assertSee('js/market-scene.js', false)
            ->assertDontSee('stall-scene');
    }

    public function test_a_signed_in_student_can_open_the_landing_page_from_the_logo(): void
    {
        $danish = $this->seller('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');

        $this->actingAs($danish->student->user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('home').'" class="site-logo"', false)
            ->assertSee('Go to the marketplace')
            ->assertDontSee('Register with your UiTM email');
    }

    public function test_an_empty_marketplace_invites_the_first_seller(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('The stall is empty.')
            ->assertSee('<strong>0</strong> listings from', false)
            ->assertSee('<html lang="en">', false);
    }
}
