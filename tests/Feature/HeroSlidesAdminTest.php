<?php

namespace Tests\Feature;

use App\Enums\HeroPage;
use App\Models\HeroSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class HeroSlidesAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local'); // Livewire temporary uploads
    }

    /** GD isn't installed in this environment, so fake uploads use create() with an image MIME type. */
    private function jpeg(string $name = 'slide.jpg', int $kb = 300): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'image/jpeg');
    }

    private function slide(array $attrs = []): HeroSlide
    {
        $path = 'hero/'.uniqid().'.jpg';
        Storage::disk('public')->put($path, 'img');

        return HeroSlide::factory()->create(array_merge(['image_path' => $path], $attrs));
    }

    public function test_guests_are_redirected_and_non_admins_are_forbidden(): void
    {
        $this->get('/admin/hero-slides')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())->get('/admin/hero-slides')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        Volt::test('admin.hero-slides')
            ->assertOk()->assertSee('Hero slides')->assertSee('1920 × 800');
    }

    public function test_non_admins_cannot_call_component_actions(): void
    {
        $slide = $this->slide();

        $this->actingAs(User::factory()->create());

        Volt::test('admin.hero-slides')->assertForbidden();
        $this->assertTrue($slide->fresh()->exists);
    }

    public function test_admin_sidebar_link_only_for_admins(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee('Hero slides');
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertSee('Hero slides');
    }

    public function test_admin_can_create_a_slide_with_an_upload(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.hero-slides')
            ->call('create', 'cars')
            ->set('image', $this->jpeg())
            ->set('heading', 'Fresh arrivals')
            ->set('subheading', 'New Tokunbo stock every week')
            ->set('button_label', 'Browse')
            ->set('button_url', '/cars')
            ->set('overlay', 55)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $slide = HeroSlide::sole();
        $this->assertSame(HeroPage::Cars, $slide->page);
        $this->assertSame('Fresh arrivals', $slide->heading);
        $this->assertSame(55, $slide->overlay);
        $this->assertSame(1, $slide->position);
        $this->assertTrue($slide->is_active);
        Storage::disk('public')->assertExists($slide->image_path);
        $this->assertStringStartsWith('hero/', $slide->image_path);
    }

    public function test_slide_validation(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Volt::test('admin.hero-slides')
            ->call('create')
            ->call('save')
            ->assertHasErrors(['image' => 'required']);

        Volt::test('admin.hero-slides')
            ->call('create')
            ->set('image', UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'))
            ->set('overlay', 95)
            ->set('button_label', 'Click')
            ->set('button_url', 'javascript:alert(1)')
            ->call('save')
            ->assertHasErrors(['image', 'overlay', 'button_url']);

        Volt::test('admin.hero-slides')
            ->call('create')
            ->set('image', $this->jpeg('huge.jpg', 5000))
            ->call('save')
            ->assertHasErrors(['image' => 'max']);

        $this->assertSame(0, HeroSlide::count());
    }

    public function test_admin_can_edit_and_replace_the_image(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $slide = $this->slide(['heading' => 'Old']);
        $oldPath = $slide->image_path;

        // Edit text only: image kept
        Volt::test('admin.hero-slides')
            ->call('edit', $slide->id)
            ->assertSet('heading', 'Old')
            ->set('heading', 'New heading')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('New heading', $slide->fresh()->heading);
        $this->assertSame($oldPath, $slide->fresh()->image_path);

        // Replace image: old file removed
        Volt::test('admin.hero-slides')
            ->call('edit', $slide->id)
            ->set('image', $this->jpeg('new.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $newPath = $slide->fresh()->image_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_admin_can_reorder_toggle_and_delete(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $a = $this->slide(['position' => 1]);
        $b = $this->slide(['position' => 2]);
        $c = $this->slide(['position' => 3]);
        $other = $this->slide(['page' => HeroPage::Guides, 'position' => 1]);

        $component = Volt::test('admin.hero-slides');

        $component->call('moveUp', $c->id);
        $this->assertSame([$a->id, $c->id, $b->id], HeroSlide::forPage('home')->ordered()->pluck('id')->all());

        $component->call('moveDown', $a->id);
        $this->assertSame([$c->id, $a->id, $b->id], HeroSlide::forPage('home')->ordered()->pluck('id')->all());

        $component->call('moveUp', $c->id); // already first: no change
        $this->assertSame([$c->id, $a->id, $b->id], HeroSlide::forPage('home')->ordered()->pluck('id')->all());
        $this->assertSame(1, $other->fresh()->position, 'other pages are untouched');

        $component->call('toggle', $b->id);
        $this->assertFalse($b->fresh()->is_active);
        $component->call('toggle', $b->id);
        $this->assertTrue($b->fresh()->is_active);

        $path = $a->image_path;
        $component->call('delete', $a->id);
        $this->assertNull(HeroSlide::find($a->id));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_list_can_be_filtered_by_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->slide(['heading' => 'Home slide']);
        $this->slide(['page' => HeroPage::Guides, 'heading' => 'Guides slide']);

        Volt::test('admin.hero-slides')
            ->assertSee('Home slide')->assertSee('Guides slide')
            ->set('filter', 'guides')
            ->assertSee('Guides slide')->assertDontSee('Home slide');
    }
}
