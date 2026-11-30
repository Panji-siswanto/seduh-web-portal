<?php

namespace Tests\Feature;

use App\Livewire\CatalogueBrowser;
use App\Livewire\ContactForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomepageAndCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_all_required_sections_and_assets(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('SEDUH');
        $response->assertSee('Easier Way to Drink');
        $response->assertSee('About Seduh');
        $response->assertSee('Explore Our Catalogue');
        $response->assertSee('How Seduh Works');
        $response->assertSee('Customers Review');
        $response->assertSee('Contact Seduh Team');
        $response->assertSee('Log in');
        $response->assertSee('Register');
        $response->assertSee('seduh-assets/seduh-logo.jpg');
    }

    public function test_guests_cannot_access_full_catalogue_or_shop_routes(): void
    {
        $this->get('/catalogue')->assertRedirect(route('login'));
        $this->get('/shop')->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_access_catalogue_and_shop(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/catalogue')
            ->assertOk()
            ->assertSee('Seduh Menu');

        $this->actingAs($user)
            ->get('/shop')
            ->assertOk()
            ->assertSee('Seduh Latte Pouch');
    }

    public function test_guest_clicking_product_in_catalogue_triggers_auth_modal(): void
    {
        Livewire::test(CatalogueBrowser::class)
            ->call('inspectProduct', 'seduh-sachet-20')
            ->assertSet('showAuthModal', true)
            ->assertSet('selectedProduct', null)
            ->assertSee('Sign in to Continue');
    }

    public function test_authenticated_user_can_filter_and_inspect_catalogue_product(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CatalogueBrowser::class, ['fullMode' => true])
            ->call('setCategory', 'sachet')
            ->assertSee('Seduh Latte Pouch')
            ->call('inspectProduct', 'seduh-sachet-20')
            ->assertSet('showAuthModal', false)
            ->assertNotSet('selectedProduct', null)
            ->call('addToBag')
            ->assertSee('Estimated Subtotal');
    }

    public function test_livewire_contact_form_validates_and_submits(): void
    {
        Livewire::test(ContactForm::class)
            ->set('name', 'Panji')
            ->set('email', 'panji@binus.ac.id')
            ->set('topic', 'Campus Pick-Up / BiFest Booth')
            ->set('message', 'Hello Seduh team, can I pre-order 5 pouches for BiFest?')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('submitted', true)
            ->assertSee('Message Received');
    }
}
