<?php

declare(strict_types=1);

namespace Tests\Feature\Funnel;

use App\Domain\Catalog\Models\Product;
use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\PageStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FunnelPageTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUserA;

    private Merchant $merchantA;

    private Store $storeA;

    private User $merchantUserB;

    private Merchant $merchantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TemplateSeeder::class);

        $this->merchantA = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'status' => 'active',
        ]);

        $this->merchantB = Merchant::query()->create([
            'name' => 'Merchant B',
            'slug' => 'merchant-b',
            'status' => 'active',
        ]);

        $this->storeA = Store::query()->create([
            'merchant_id' => $this->merchantA->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $this->storeA->domains()->create([
            'domain' => 'store-a.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $this->merchantUserA = User::query()->create([
            'name' => 'User A',
            'email' => 'usera@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);
        $this->merchantUserA->merchants()->attach($this->merchantA->id, ['is_owner' => true]);

        $this->merchantUserB = User::query()->create([
            'name' => 'User B',
            'email' => 'userb@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);
        $this->merchantUserB->merchants()->attach($this->merchantB->id, ['is_owner' => true]);
    }

    private function createPageForMerchantA(): FunnelPage
    {
        Sanctum::actingAs($this->merchantUserA);

        $response = $this->postJson('/api/v1/merchant/funnel-pages', [
            'name' => 'Hair Oil Offer',
            'template_key' => 'lp_cod_01',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ]);

        $response->assertCreated();

        return FunnelPage::query()->findOrFail((int) $response->json('data.id'));
    }

    public function test_merchant_can_create_page_from_template(): void
    {
        $page = $this->createPageForMerchantA();

        $this->assertSame('draft', $page->status->value);
        $this->assertSame('lp_cod_01', $page->template_key);
        $this->assertSame($this->storeA->id, $page->store_id);
        $this->assertNotEmpty($page->draft_schema['sections']);
    }

    public function test_merchant_cannot_view_or_update_other_merchants_page(): void
    {
        $page = $this->createPageForMerchantA();

        Sanctum::actingAs($this->merchantUserB);

        $this->getJson("/api/v1/merchant/funnel-pages/{$page->id}", [
            'X-Merchant-Id' => $this->merchantB->id,
        ])->assertNotFound();

        $this->putJson("/api/v1/merchant/funnel-pages/{$page->id}", [
            'name' => 'Hacked',
        ], [
            'X-Merchant-Id' => $this->merchantB->id,
        ])->assertNotFound();

        $this->postJson("/api/v1/merchant/funnel-pages/{$page->id}/publish", [], [
            'X-Merchant-Id' => $this->merchantB->id,
        ])->assertNotFound();
    }

    public function test_update_rejects_invalid_schema(): void
    {
        $page = $this->createPageForMerchantA();

        $this->putJson("/api/v1/merchant/funnel-pages/{$page->id}", [
            'schema' => [
                'pageType' => 'not-a-real-type',
                'sections' => [],
            ],
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['schema']);
    }

    public function test_publish_creates_immutable_version_and_audit_log(): void
    {
        $page = $this->createPageForMerchantA();

        $response = $this->postJson("/api/v1/merchant/funnel-pages/{$page->id}/publish", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', PageStatus::Published->value)
            ->assertJsonPath('data.published_version.version', 1);

        $this->assertDatabaseHas('page_versions', [
            'funnel_page_id' => $page->id,
            'merchant_id' => $this->merchantA->id,
            'version' => 1,
            'status' => 'published',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'merchant.funnel_page.publish',
            'merchant_id' => $this->merchantA->id,
            'subject_id' => $page->id,
        ]);

        // Republish creates version 2 and supersedes version 1.
        $this->postJson("/api/v1/merchant/funnel-pages/{$page->id}/publish", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonPath('data.published_version.version', 2);

        $this->assertDatabaseHas('page_versions', [
            'funnel_page_id' => $page->id,
            'version' => 1,
            'status' => 'superseded',
        ]);
    }

    public function test_publish_rejects_binding_to_inactive_product(): void
    {
        $page = $this->createPageForMerchantA();

        $draftProduct = Product::query()->create([
            'merchant_id' => $this->merchantA->id,
            'title' => 'Draft Product',
            'slug' => 'draft-product',
            'status' => ProductStatus::Draft,
            'price_minor' => 1000,
        ]);

        $schema = $page->draft_schema;
        $schema['sections'][0]['props']['productBinding'] = [
            'productId' => $draftProduct->id,
            'variantMode' => 'single',
        ];

        $this->putJson("/api/v1/merchant/funnel-pages/{$page->id}", [
            'schema' => $schema,
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk();

        $this->postJson("/api/v1/merchant/funnel-pages/{$page->id}/publish", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertUnprocessable();
    }

    public function test_storefront_serves_only_published_snapshot(): void
    {
        $page = $this->createPageForMerchantA();

        // Draft page is not publicly visible.
        $this->getJson("http://store-a.test/api/v1/store/pages/{$page->slug}")
            ->assertNotFound();

        $this->postJson("/api/v1/merchant/funnel-pages/{$page->id}/publish", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk();

        $publicResponse = $this->getJson("http://store-a.test/api/v1/store/pages/{$page->slug}");

        $publicResponse->assertOk()
            ->assertJsonPath('data.page.slug', $page->slug)
            ->assertJsonPath('data.page.version', 1)
            ->assertJsonPath('data.schema.sections.0.type', 'hero_single_product');

        // Editing the draft after publishing must not change the public snapshot.
        $schema = $page->refresh()->draft_schema;
        $schema['sections'][0]['props']['headline'] = 'Changed draft headline';

        $this->putJson("/api/v1/merchant/funnel-pages/{$page->id}", [
            'schema' => $schema,
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk();

        $this->getJson("http://store-a.test/api/v1/store/pages/{$page->slug}")
            ->assertOk()
            ->assertJsonPath('data.schema.sections.0.props.headline', 'Stop hair fall naturally');
    }

    public function test_storefront_does_not_serve_other_stores_page(): void
    {
        $page = $this->createPageForMerchantA();

        $this->postJson("/api/v1/merchant/funnel-pages/{$page->id}/publish", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk();

        $storeB = Store::query()->create([
            'merchant_id' => $this->merchantB->id,
            'name' => 'Store B',
            'slug' => 'store-b',
            'status' => StoreStatus::Active,
        ]);

        $storeB->domains()->create([
            'domain' => 'store-b.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $this->getJson("http://store-b.test/api/v1/store/pages/{$page->slug}")
            ->assertNotFound();
    }

    public function test_merchant_can_list_templates(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $response = $this->getJson('/api/v1/merchant/funnel-templates', [
            'X-Merchant-Id' => $this->merchantA->id,
        ]);

        $response->assertOk();
        $this->assertGreaterThanOrEqual(3, count($response->json('data.templates')));
    }

    public function test_merchant_can_delete_page(): void
    {
        $page = $this->createPageForMerchantA();

        $this->deleteJson("/api/v1/merchant/funnel-pages/{$page->id}", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk();

        $this->assertSoftDeleted('funnel_pages', ['id' => $page->id]);
    }
}
