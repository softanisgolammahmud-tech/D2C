<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Funnel\Models\PageVersion;
use App\Domain\Funnel\Support\PageSchemaValidator;
use App\Enums\PageStatus;
use App\Enums\PageVersionStatus;
use App\Enums\ProductStatus;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PublishFunnelPageAction
{
    public function __construct(
        private readonly PageSchemaValidator $schemaValidator,
    ) {
    }

    public function execute(FunnelPage $page, ?int $publishedByUserId = null): FunnelPage
    {
        $schema = $page->draft_schema ?? [];

        $errors = $this->schemaValidator->validate($schema);
        if ($errors !== []) {
            throw new HttpException(422, 'Draft schema is invalid: '.implode(' ', $errors));
        }

        $this->assertBoundProductsPublishable($page->merchant_id, $schema);

        return DB::transaction(function () use ($page, $schema, $publishedByUserId): FunnelPage {
            $page->versions()
                ->where('status', PageVersionStatus::Published)
                ->update(['status' => PageVersionStatus::Superseded]);

            $nextVersion = ((int) $page->versions()->max('version')) + 1;

            $version = PageVersion::query()->create([
                'merchant_id' => $page->merchant_id,
                'funnel_page_id' => $page->id,
                'version' => $nextVersion,
                'schema' => $schema,
                'status' => PageVersionStatus::Published,
                'published_at' => now(),
                'created_by' => $publishedByUserId,
            ]);

            $page->update([
                'status' => PageStatus::Published,
                'published_version_id' => $version->id,
                'published_at' => now(),
            ]);

            return $page->refresh()->load(['store', 'publishedVersion']);
        });
    }

    /**
     * Published pages cannot reference draft-only (or foreign) products.
     *
     * @param  array<string, mixed>  $schema
     */
    private function assertBoundProductsPublishable(int $merchantId, array $schema): void
    {
        $productIds = $this->schemaValidator->boundProductIds($schema);

        if ($productIds === []) {
            return;
        }

        $activeCount = Product::query()
            ->where('merchant_id', $merchantId)
            ->where('status', ProductStatus::Active)
            ->whereIn('id', $productIds)
            ->count();

        if ($activeCount !== count($productIds)) {
            throw new HttpException(422, 'Page references products that are not active for this merchant.');
        }
    }
}
