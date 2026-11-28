<?php

namespace Tests\Feature;

use App\Models\SellerApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** Identity documents must never be publicly reachable; only admins can open them. */
class KycDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function apply(User $user): SellerApplication
    {
        $this->actingAs($user);
        Volt::test('sell.apply')
            ->set('phone', '0803 123 4567')->set('seller_type', 'individual')->set('state', 'Lagos')
            ->set('city', 'Ikeja')->set('agree', true)
            ->set('id_card', UploadedFile::fake()->create('nin.jpg', 200, 'image/jpeg'))
            ->set('proof_of_address', UploadedFile::fake()->create('bill.pdf', 200, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors();

        return SellerApplication::sole();
    }

    public function test_uploads_are_stored_privately_not_on_the_public_disk(): void
    {
        $app = $this->apply(User::factory()->create());

        $this->assertStringStartsWith('seller-kyc/', $app->id_card_path);
        Storage::disk('local')->assertExists([$app->id_card_path, $app->proof_of_address_path]);
        Storage::disk('public')->assertMissing([$app->id_card_path, $app->proof_of_address_path]);
        $this->assertSame([], Storage::disk('public')->allFiles());

        foreach ($app->getKycDocumentUrls() as $url) {
            $this->assertStringNotContainsString('/storage/', $url);
            $this->assertStringContainsString('/admin/kyc/', $url);
        }
    }

    public function test_only_admins_can_open_documents(): void
    {
        $applicant = User::factory()->create();
        $app = $this->apply($applicant);
        $url = route('admin.kyc.document', ['application' => $app->id, 'document' => 'id_card']);

        auth()->logout();
        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($applicant)->get($url)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get($url)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }

    public function test_unknown_or_missing_documents_404(): void
    {
        $app = $this->apply(User::factory()->create());
        $this->actingAs(User::factory()->admin()->create());

        $this->get("/admin/kyc/{$app->id}/password")->assertNotFound();
        $this->get(route('admin.kyc.document', ['application' => $app->id, 'document' => 'selfie']))->assertNotFound(); // not uploaded
    }

    public function test_admin_sellers_page_links_to_the_protected_route(): void
    {
        $app = $this->apply(User::factory()->create());
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.sellers')
            ->assertSee(route('admin.kyc.document', ['application' => $app->id, 'document' => 'id_card']), false)
            ->assertDontSee('/storage/seller-kyc/', false);
    }
}
