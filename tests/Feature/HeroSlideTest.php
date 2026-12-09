<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\User;
use Database\Seeders\FundCategorySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeroSlideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([UserSeeder::class, FundCategorySeeder::class, ProgramSeeder::class]);
    }

    public function test_home_falls_back_to_featured_programs_slider_when_no_custom_slides(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Home')
                ->has('heroSlides')
            );
    }

    public function test_admin_can_crud_hero_slides_and_active_slides_appear_on_home(): void
    {
        Storage::fake('public');

        $admin = User::where('role', 'admin_program')->firstOrFail();
        $banner = UploadedFile::fake()->create('darurat-banjir.jpg', 120, 'image/jpeg');

        $this->actingAs($admin)->post(route('admin.hero-slides.store'), [
            'badge_text' => '🚨 Darurat Bencana',
            'title' => 'Bantu Korban Banjir Cilacap Timur',
            'subtitle' => 'Salurkan bantuan darurat logistik & air bersih segera.',
            'cta_label' => 'Bantu Sekarang',
            'target_url' => '/program/peduli-bencana-alam',
            'theme_color' => 'urgent',
            'sort_order' => 1,
            'is_active' => true,
            'image' => $banner,
        ])->assertRedirect();

        $slide = HeroSlide::firstOrFail();
        $this->assertSame('urgent', $slide->theme_color);

        // Inactive slide must not appear publicly
        HeroSlide::create([
            'badge_text' => 'Draft',
            'title' => 'Slide Nonaktif',
            'cta_label' => 'Lihat',
            'target_url' => '/info',
            'theme_color' => 'blue',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Home')
                ->has('heroSlides', 1)
                ->where('heroSlides.0.title', 'Bantu Korban Banjir Cilacap Timur')
                ->where('heroSlides.0.target_url', '/program/peduli-bencana-alam')
            );

        // Update slide
        $this->actingAs($admin)->post(route('admin.hero-slides.update', $slide), [
            'badge_text' => 'Promo Kebaikan',
            'title' => 'Sedekah Jumat Penuh Berkah',
            'subtitle' => 'Update deskripsi',
            'cta_label' => 'Sedekah Sekarang',
            'target_url' => '/info',
            'theme_color' => 'emerald',
            'sort_order' => 1,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertSame('Sedekah Jumat Penuh Berkah', $slide->fresh()->title);

        // Delete slide
        $this->actingAs($admin)->delete(route('admin.hero-slides.destroy', $slide))->assertRedirect();
        $this->assertDatabaseMissing('hero_slides', ['id' => $slide->id]);
    }
}
