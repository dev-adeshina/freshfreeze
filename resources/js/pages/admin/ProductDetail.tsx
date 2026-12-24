import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { edit as editProduct, publish as publishProduct, unpublish as unpublishProduct } from '@/actions/App/Http/Controllers/Admin/Catalog/ProductController';
import {
  store as storeRecommendation,
  update as updateRecommendation,
  activate as activateRecommendation,
  deactivate as deactivateRecommendation,
  destroy as destroyRecommendation,
} from '@/actions/App/Http/Controllers/Admin/Catalog/ProductRecommendationController';
import { update as updateVariationPrice } from '@/actions/App/Http/Controllers/Admin/Pricing/VariationPriceController';
import { Alert, Badge, Button, Card, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type {
  CatalogAuditEntry,
  CatalogProduct,
  CatalogProductRecommendation,
  CatalogVariation,
  PricingHistoryEntry,
} from '../../types';

interface ProductDetailProps {
  product: CatalogProduct;
  recommendations: CatalogProductRecommendation[];
  audits: CatalogAuditEntry[];
  priceHistories: PricingHistoryEntry[];
  canManageCatalog: boolean;
  canManagePricing: boolean;
  flash?: { status?: string | null };
}

function VariationPriceEditor({ variation }: { variation: CatalogVariation }) {
  const form = useForm<{ price: string; effective_at: string }>({
    price: '',
    effective_at: '',
  });

  return (
    <form
      onSubmit={(event) => {
        event.preventDefault();
        form.put(updateVariationPrice.url(variation.id), {
          preserveScroll: true,
          onSuccess: () => form.reset(),
        });
      }}
      className="flex flex-wrap items-start gap-2"
    >
      <TextInput
        aria-label={`Selling price in naira for ${variation.name}`}
        placeholder="₦0.00"
        value={form.data.price}
        onChange={(event) => form.setData('price', event.target.value)}
        error={form.errors.price}
        className="w-32"
      />
      <TextInput
        type="datetime-local"
        aria-label={`Effective time for ${variation.name} price`}
        hint="Optional — defaults to now"
        value={form.data.effective_at}
        onChange={(event) => form.setData('effective_at', event.target.value)}
        error={form.errors.effective_at}
        className="w-48"
      />
      <Button type="submit" size="sm" variant="secondary" disabled={form.processing}>Save price</Button>
    </form>
  );
}

export default function AdminProductDetail({ product, recommendations, audits, priceHistories, canManageCatalog, canManagePricing, flash }: ProductDetailProps) {
  return (
    <>
      <Head title={product.name} />
      <AdminLayout
        title={product.name}
        description="Product details, variation rules, selling prices, publication status and change history."
        breadcrumbs={[
          { label: 'Admin', href: '/admin' },
          { label: 'Products', href: '/admin/products' },
          { label: product.name },
        ]}
        actions={
          <div className="flex flex-wrap gap-2">
            {canManageCatalog && (
              <>
                <Link href={editProduct.url(product.id)} className="inline-flex items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-4 py-2.5 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Edit product</Link>
                <Link
                  href={product.is_published ? unpublishProduct.url(product.id) : publishProduct.url(product.id)}
                  method="post"
                  as="button"
                  className="inline-flex items-center justify-center rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]"
                >
                  {product.is_published ? 'Unpublish' : 'Publish'}
                </Link>
              </>
            )}
          </div>
        }
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <div className="space-y-6">
          <Card>
            <div className="flex flex-wrap items-center gap-2">
              <Badge tone={product.is_published ? 'success' : 'neutral'} dot>{product.is_published ? 'Published' : 'Unpublished'}</Badge>
              <Badge tone="ice">{product.storage_condition_label}</Badge>
              {product.is_pre_order_eligible && <Badge tone="warning">Pre-order eligible</Badge>}
            </div>
            <h2 className="mt-4 text-lg font-semibold text-[var(--color-text-primary)]">{product.name}</h2>
            <p className="mt-1 text-xs text-[var(--color-text-muted)]">Category: {product.category?.name ?? '—'} · Slug: /{product.slug}</p>
            <p className="mt-4 text-sm leading-7 text-[var(--color-text-secondary)]">{product.description || 'No description provided.'}</p>
            <div className="mt-4 rounded-[10px] border border-[var(--color-brand-200)] bg-[var(--color-info-bg)] px-4 py-3 text-xs text-[var(--color-text-secondary)]">
              Storage condition describes handling requirements only. It is not proof of freshness or verified temperature history.
            </div>
            {product.image_url ? (
              <div className="mt-4">
                <p className="text-xs font-medium text-[var(--color-text-muted)]">Media reference: {product.image_disk ? `${product.image_disk}/${product.image_path}` : product.image_path}</p>
                <img src={product.image_url} alt={product.name} className="mt-2 h-44 w-64 rounded-[12px] border border-[var(--color-border)] object-cover" />
              </div>
            ) : (
              <p className="mt-4 text-xs text-[var(--color-text-muted)]">No media reference set.</p>
            )}
          </Card>

          <Card padding="none">
            <div className="border-b border-[var(--color-border)] px-5 py-4">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Variations / cuts &amp; selling prices</h2>
              <p className="mt-1 text-xs text-[var(--color-text-muted)]">Sale unit, quantity rules and current price belong to each variation. Prices are stored in NGN kobo.</p>
            </div>
            {!product.variations || product.variations.length === 0 ? (
              <p className="px-5 py-6 text-sm text-[var(--color-text-muted)]">No variations defined yet.</p>
            ) : (
              <Table>
                <TableHead>
                  <TableRow>
                    <TableHeaderCell>Variation</TableHeaderCell>
                    <TableHeaderCell>Sale unit</TableHeaderCell>
                    <TableHeaderCell>Minimum</TableHeaderCell>
                    <TableHeaderCell>Maximum</TableHeaderCell>
                    <TableHeaderCell>Step</TableHeaderCell>
                    <TableHeaderCell>Current price</TableHeaderCell>
                    <TableHeaderCell>Status</TableHeaderCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  {product.variations.map((variation) => (
                    <TableRow key={variation.id}>
                      <TableCell className="font-medium">{variation.name}</TableCell>
                      <TableCell>{variation.sale_unit_label}</TableCell>
                      <TableCell>{variation.min_quantity}</TableCell>
                      <TableCell>{variation.max_quantity ?? '—'}</TableCell>
                      <TableCell>{variation.step_quantity}</TableCell>
                      <TableCell>
                        {variation.price ? (
                          <div>
                            <p className="font-semibold text-[var(--color-text-price)]">{variation.price.formatted}</p>
                            <p className="text-[11px] text-[var(--color-text-muted)]">per {variation.sale_unit} · {variation.price.price_kobo} kobo</p>
                          </div>
                        ) : (
                          <span className="text-[var(--color-text-muted)]">Not set</span>
                        )}
                        {canManagePricing && <div className="mt-2"><VariationPriceEditor variation={variation} /></div>}
                      </TableCell>
                      <TableCell><Badge tone={variation.is_active ? 'success' : 'neutral'}>{variation.is_active ? 'Active' : 'Inactive'}</Badge></TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
            {!canManagePricing && <p className="border-t border-[var(--color-border)] px-5 py-3 text-xs text-[var(--color-text-muted)]">Your staff role does not include the pricing.manage permission; price editing is read-only.</p>}
          </Card>

          <Card padding="none">
            <div className="border-b border-[var(--color-border)] px-5 py-4">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Price history</h2>
              <p className="mt-1 text-xs text-[var(--color-text-muted)]">Previous value, new value, acting staff and effective timestamp for every price change.</p>
            </div>
            {priceHistories.length === 0 ? (
              <p className="px-5 py-6 text-sm text-[var(--color-text-muted)]">No price changes recorded yet.</p>
            ) : (
              <Table>
                <TableHead>
                  <TableRow>
                    <TableHeaderCell>Variation</TableHeaderCell>
                    <TableHeaderCell>Previous</TableHeaderCell>
                    <TableHeaderCell>New</TableHeaderCell>
                    <TableHeaderCell>Actor</TableHeaderCell>
                    <TableHeaderCell>Effective at</TableHeaderCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  {priceHistories.map((history) => (
                    <TableRow key={history.id}>
                      <TableCell className="font-medium">{history.variation_name ?? `Variation #${history.variation_id}`}</TableCell>
                      <TableCell>{history.previous_price_formatted ?? '—'}</TableCell>
                      <TableCell className="font-semibold text-[var(--color-text-price)]">{history.new_price_formatted}</TableCell>
                      <TableCell>{history.actor ?? 'System'}</TableCell>
                      <TableCell>{history.effective_at ?? '—'}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
          </Card>

          <Card padding="none">
            <div className="border-b border-[var(--color-border)] px-5 py-4">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Recommended products</h2>
              <p className="mt-1 text-xs text-[var(--color-text-muted)]">Suggest complementary products alongside this one on product detail and cart pages. Customers choose quantity explicitly; nothing is added to the cart automatically.</p>
            </div>
            <RecommendationManager
              product={product}
              recommendations={recommendations}
              canManageCatalog={canManageCatalog}
            />
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Change history</h2>
            {audits.length === 0 ? (
              <p className="mt-3 text-sm text-[var(--color-text-muted)]">No catalogue changes recorded yet.</p>
            ) : (
              <ul className="mt-3 space-y-2 text-sm text-[var(--color-text-secondary)]">
                {audits.map((audit) => (
                  <li key={audit.id} className="flex flex-wrap items-center gap-2 border-b border-[var(--color-border)] pb-2 last:border-0 last:pb-0">
                    <Badge tone="info">{audit.event}</Badge>
                    <span>{audit.actor ?? 'System'}</span>
                    <span className="text-xs text-[var(--color-text-muted)]">{audit.created_at}</span>
                  </li>
                ))}
              </ul>
            )}
          </Card>
        </div>
      </AdminLayout>
    </>
  );
}

function RecommendationManager({
  product,
  recommendations,
  canManageCatalog,
}: {
  product: CatalogProduct;
  recommendations: CatalogProductRecommendation[];
  canManageCatalog: boolean;
}) {
  const [adding, setAdding] = useState(false);
  const [newProductId, setNewProductId] = useState('');
  const [newSortOrder, setNewSortOrder] = useState('0');
  const [searchResults, setSearchResults] = useState<{ id: number; name: string; slug: string }[]>([]);
  const [processing, setProcessing] = useState<Record<number, boolean>>({});
  const [error, setError] = useState<string | null>(null);

  const handleAdd = (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);
    const recommendedProductId = parseInt(newProductId, 10);
    if (!recommendedProductId) {
      setError('Select a valid product.');
      return;
    }
    setAdding(true);
    setError(null);
    router.post(storeRecommendation.url({ product: product.id }), {
      recommended_product_id: recommendedProductId,
      sort_order: parseInt(newSortOrder, 10) || 0,
    }, {
      onError: () => {
        setError('Could not add recommendation.');
        setAdding(false);
      },
      onFinish: () => setAdding(false),
    });
  };

  const handleReorder = (recommendationId: number, sortOrder: number) => {
    setProcessing({ ...processing, [recommendationId]: true });
    router.put(updateRecommendation.url({ product: product.id, recommendation: recommendationId }), { sort_order: sortOrder }, {
      onError: () => setProcessing({ ...processing, [recommendationId]: false }),
      onSuccess: () => setProcessing({ ...processing, [recommendationId]: false }),
    });
  };

  const handleToggle = (recommendationId: number, activate: boolean) => {
    setProcessing({ ...processing, [recommendationId]: true });
    const endpoint = activate ? activateRecommendation : deactivateRecommendation;
    router.post(endpoint.url({ product: product.id, recommendation: recommendationId }), {}, {
      onError: () => setProcessing({ ...processing, [recommendationId]: false }),
      onSuccess: () => setProcessing({ ...processing, [recommendationId]: false }),
    });
  };

  const handleDelete = (recommendationId: number) => {
    if (!window.confirm('Remove this recommendation?')) return;
    setProcessing({ ...processing, [recommendationId]: true });
    router.delete(destroyRecommendation.url({ product: product.id, recommendation: recommendationId }), {
      onError: () => setProcessing({ ...processing, [recommendationId]: false }),
      onSuccess: () => setProcessing({ ...processing, [recommendationId]: false }),
    });
  };

  const handleSearch = (value: string) => {
    if (!value) {
      setSearchResults([]);
      return;
    }
    fetch(`/admin/products/search?q=${encodeURIComponent(value)}`)
      .then((response) => response.json())
      .then((results: { id: number; name: string; slug: string }[]) => setSearchResults(results))
      .catch(() => setSearchResults([]));
  };

  const activeRecommendations = recommendations.filter((r) => r.is_active);

  return (
    <div className="space-y-4">
      {canManageCatalog && (
        <>
          <form onSubmit={handleAdd} className="flex flex-wrap items-end gap-2">
            <TextInput
              aria-label="Search for a product to recommend"
              placeholder="Search product name..."
              value={newProductId}
              onChange={(event) => {
                setNewProductId(event.target.value);
                handleSearch(event.target.value);
              }}
              list="product-search-results"
            />
            <datalist id="product-search-results">
              {searchResults.map((item) => (
                <option key={item.id} value={String(item.id)} label={item.name} />
              ))}
            </datalist>
            <TextInput
              type="number"
              aria-label="Display order"
              placeholder="0"
              value={newSortOrder}
              onChange={(event) => setNewSortOrder(event.target.value)}
              className="w-20"
            />
            <Button type="submit" disabled={adding}>
              {adding ? 'Adding...' : 'Add recommendation'}
            </Button>
          </form>
          {error && <p className="text-[11px] text-[var(--color-danger)]">{error}</p>}
        </>
      )}

      {activeRecommendations.length === 0 ? (
        <p className="text-sm text-[var(--color-text-muted)]">No active recommendations.</p>
      ) : (
        <Table>
          <TableHead>
            <TableRow>
              <TableHeaderCell>Recommended product</TableHeaderCell>
              <TableHeaderCell>Order</TableHeaderCell>
              <TableHeaderCell>Status</TableHeaderCell>
              <TableHeaderCell className="text-right">Actions</TableHeaderCell>
            </TableRow>
          </TableHead>
          <TableBody>
            {activeRecommendations.map((recommendation) => (
              <TableRow key={recommendation.id}>
                <TableCell className="font-medium">{recommendation.recommended_product.name}</TableCell>
                <TableCell>
                  <TextInput
                    type="number"
                    value={String(recommendation.sort_order)}
                    onChange={(event) => handleReorder(recommendation.id, parseInt(event.target.value, 10) || 0)}
                    className="w-16 text-xs"
                    disabled={processing[recommendation.id]}
                  />
                </TableCell>
                <TableCell>
                  <Badge tone="success">Active</Badge>
                </TableCell>
                <TableCell className="text-right">
                  <Button
                    type="button"
                    size="sm"
                    variant="secondary"
                    onClick={() => handleToggle(recommendation.id, false)}
                    disabled={processing[recommendation.id]}
                  >
                    Deactivate
                  </Button>
                  <Button
                    type="button"
                    size="sm"
                    variant="danger"
                    onClick={() => handleDelete(recommendation.id)}
                    disabled={processing[recommendation.id]}
                  >
                    Remove
                  </Button>
                </TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      )}
    </div>
  );
}
