<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Domain\Funnel\Models\PageTemplate;
use App\Domain\Merchant\Models\Merchant;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $platformUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->platformUser = User::query()->create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Platform,
        ]);

        Sanctum::actingAs($this->platformUser);
    }

    /** @return array<string, mixed> */
    private function validSchema(): array
    {
        return [
            'pageType' => 'single_product_cod',
            'templateKey' => 'lp_test_01',
            'theme' => [
                'primaryColor' => '#111827',
                'accentColor' => '#ef4444',
                'fontHeading' => 'Inter',
                'fontBody' => 'Inter',
            ],
            'seo' => ['title' => 'Test template', 'description' => '', 'ogImage' => null],
            'settings' => [
                'stickyOrderButton' => true,
                'whatsappEnabled' => false,
                'animationIntensity' => 'subtle',
            ],
            'sections' => [
                [
                    'id' => 'hero-1',
                    'type' => 'hero_single_product',
                    'props' => [
                        'headline' => 'Headline',
                        'ctaText' => 'Order Now',
                        'ctaAction' => 'open_order_form',
                    ],
                ],
            ],
        ];
    }

    public function test_platform_user_can_create_template_with_valid_schema(): void
    {
        $this->postJson('/api/v1/platform/templates', [
            'key' => 'lp_test_01',
            'name' => 'Test Template',
            'category' => 'single_product_cod',
            'schema' => $this->validSchema(),
        ])->assertCreated()
            ->assertJsonPath('data.key', 'lp_test_01')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('page_templates', ['key' => 'lp_test_01']);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.template.create',
            'actor_id' => $this->platformUser->id,
        ]);
    }

    public function test_template_creation_rejects_invalid_schema(): void
    {
        $this->postJson('/api/v1/platform/templates', [
            'key' => 'lp_bad_01',
            'name' => 'Bad Template',
            'schema' => [
                'pageType' => 'not-a-real-type',
                'sections' => [],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['schema']);

        $this->assertDatabaseMissing('page_templates', ['key' => 'lp_bad_01']);
    }

    public function test_platform_user_can_update_template(): void
    {
        $template = PageTemplate::query()->create([
            'key' => 'lp_test_01',
            'name' => 'Test Template',
            'schema' => $this->validSchema(),
        ]);

        $this->patchJson("/api/v1/platform/templates/{$template->id}", [
            'name' => 'Renamed Template',
            'sort_order' => 5,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Renamed Template')
            ->assertJsonPath('data.sort_order', 5);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.template.update',
            'subject_id' => $template->id,
        ]);
    }

    public function test_disable_hides_template_from_merchant_listing(): void
    {
        $template = PageTemplate::query()->create([
            'key' => 'lp_test_01',
            'name' => 'Test Template',
            'schema' => $this->validSchema(),
            'is_active' => true,
        ]);

        $this->patchJson("/api/v1/platform/templates/{$template->id}/disable")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.template.unpublish',
            'subject_id' => $template->id,
        ]);

        // Merchant template listing only returns active templates.
        $merchant = Merchant::query()->create([
            'name' => 'Shop', 'slug' => 'shop', 'status' => 'active',
        ]);
        $merchantUser = User::query()->create([
            'name' => 'Shop Owner',
            'email' => 'shop-owner@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);
        $merchantUser->merchants()->attach($merchant->id, ['is_owner' => true]);

        Sanctum::actingAs($merchantUser);
        $this->getJson('/api/v1/merchant/funnel-templates', ['X-Merchant-Id' => $merchant->id])
            ->assertOk()
            ->assertJsonCount(0, 'data.templates');

        // Re-enable makes it visible again.
        Sanctum::actingAs($this->platformUser);
        $this->patchJson("/api/v1/platform/templates/{$template->id}/enable")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.template.publish',
            'subject_id' => $template->id,
        ]);
    }
}
