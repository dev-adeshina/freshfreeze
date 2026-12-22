import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { index as productsIndex, show as showProduct, store as storeProduct, update as updateProduct } from '@/actions/App/Http/Controllers/Admin/Catalog/ProductController';
import { Alert, Button, Card, Checkbox, Select, Textarea, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { CatalogCategory, CatalogOption, CatalogProduct, CatalogVariation } from '../../types';

interface ProductFormPayload {
  category_id: number | string;
  name: string;
  description: string;
  storage_condition: string;
  is_published: boolean;
  is_pre_order_eligible: boolean;
  image_disk: string;
  image_path: string;
  sort_order: number | string;
  variations: Array<{
    id?: number;
    name: string;
    sale_unit: string;
    min_quantity: string;
    max_quantity: string;
    step_quantity: string;
    is_active: boolean;
    sort_order: number;
  }>;
}

interface ProductFormProps {
  product: CatalogProduct | null;
  categories: CatalogCategory[];
  storageConditions: CatalogOption[];
  saleUnits: CatalogOption[];
  canManageCatalog: boolean;
  flash?: { status?: string | null };
}

function toFormVariations(variations?: CatalogVariation[]): ProductFormPayload['variations'] {
  if (!variations || variations.length === 0) {
    return [{ name: '', sale_unit: 'kg', min_quantity: '0.50', max_quantity: '', step_quantity: '0.50', is_active: true, sort_order: 0 }];
  }

  return variations.map((variation, index) => ({
    id: variation.id,
    name: variation.name,
    sale_unit: variation.sale_unit,
    min_quantity: variation.min_quantity,
    max_quantity: variation.max_quantity ?? '',
    step_quantity: variation.step_quantity,
    is_active: variation.is_active,
    sort_order: variation.sort_order ?? index,
  }));
}

export default function AdminProductForm({ product, categories, storageConditions, saleUnits, canManageCatalog, flash }: ProductFormProps) {
  const form = useForm<ProductFormPayload>({
    category_id: product?.category_id ?? categories[0]?.id ?? '',
    name: product?.name ?? '',
    description: product?.description ?? '',
    storage_condition: product?.storage_condition ?? storageConditions[0]?.value ?? 'frozen',
    is_published: product?.is_published ?? false,
    is_pre_order_eligible: product?.is_pre_order_eligible ?? false,
    image_disk: product?.image_disk ?? 'public',
    image_path: product?.image_path ?? '',
    sort_order: product?.sort_order ?? 0,
    variations: toFormVariations(product?.variations),
  });
  const [variationError, setVariationError] = useState<string | null>(null);

  const submit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setVariationError(null);

    if (form.data.variations.length === 0) {
      setVariationError('Add at least one variation/cut with its sale unit and quantity rules.');
      return;
    }

    if (product) {
      form.put(updateProduct.url(product.id));
    } else {
      form.post(storeProduct.url());
    }
  };

  const updateVariation = (index: number, patch: Partial<ProductFormPayload['variations'][number]>) => {
    form.setData('variations', form.data.variations.map((variation, current) => current === index ? { ...variation, ...patch } : variation));
  };

  const addVariation = () => {
    form.setData('variations', [
      ...form.data.variations,
      { name: '', sale_unit: 'kg', min_quantity: '0.50', max_quantity: '', step_quantity: '0.50', is_active: true, sort_order: form.data.variations.length },
    ]);
  };

  const removeVariation = (index: number) => {
    form.setData('variations', form.data.variations.filter((_, current) => current !== index));
  };

  return (
    <>
      <Head title={product ? `Edit ${product.name}` : 'New product'} />
      <AdminLayout
        title={product ? `Edit ${product.name}` : 'New product'}
        description="Define product details, storage handling, media references and variations/cuts."
        breadcrumbs={[
          { label: 'Admin', href: '/admin' },
          { label: 'Products', href: '/admin/products' },
          { label: product ? 'Edit' : 'New product' },
        ]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        {!canManageCatalog && (
          <div className="mb-5"><Alert tone="warning" title="Read-only access">Your staff role does not include the catalog.manage permission.</Alert></div>
        )}

        <form onSubmit={submit} className="space-y-6">
          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Product details</h2>
            <div className="mt-4 grid gap-4 sm:grid-cols-2">
              <TextInput label="Product name" name="name" required value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} placeholder="e.g. Beef Sirloin" />
              <Select
                label="Category"
                name="category_id"
                required
                value={String(form.data.category_id)}
                onChange={(e) => form.setData('category_id', e.target.value ? Number(e.target.value) : '')}
                options={categories.map((category) => ({ label: category.name, value: String(category.id) }))}
                error={form.errors.category_id}
              />
              <div className="sm:col-span-2">
                <Textarea label="Description" name="description" rows={4} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} error={form.errors.description} placeholder="Describe the cut, packaging or preparation. Avoid unverified freshness or temperature claims." />
              </div>
              <Select
                label="Storage condition"
                name="storage_condition"
                required
                hint="Handling only — not freshness proof"
                value={form.data.storage_condition}
                onChange={(e) => form.setData('storage_condition', e.target.value)}
                options={storageConditions.map((condition) => ({ label: condition.label, value: condition.value }))}
                error={form.errors.storage_condition}
              />
              <TextInput label="Display order" name="sort_order" type="number" min={0} value={String(form.data.sort_order)} onChange={(e) => form.setData('sort_order', e.target.value === '' ? 0 : Number(e.target.value))} error={form.errors.sort_order} />
            </div>
            <div className="mt-5 flex flex-wrap gap-6 border-t border-[var(--color-border)] pt-4">
              <Checkbox
                name="is_published"
                label="Published to customers"
                description="Only published products appear in the customer catalogue and API."
                checked={form.data.is_published}
                onChange={(e) => form.setData('is_published', e.target.checked)}
              />
              <Checkbox
                name="is_pre_order_eligible"
                label="Pre-order eligible"
                description="Marks this product as eligible under the pre-order rules."
                checked={form.data.is_pre_order_eligible}
                onChange={(e) => form.setData('is_pre_order_eligible', e.target.checked)}
              />
            </div>
          </Card>

          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Media reference</h2>
            <p className="mt-1 text-sm text-[var(--color-text-muted)]">Store a storage key or an external HTTP(S) URL. Never paste binary image data here.</p>
            <div className="mt-4 grid gap-4 sm:grid-cols-[220px_1fr]">
              <Select
                label="Storage disk"
                name="image_disk"
                value={form.data.image_disk}
                onChange={(e) => form.setData('image_disk', e.target.value)}
                options={[{ label: 'public', value: 'public' }, { label: 'local', value: 'local' }]}
                error={form.errors.image_disk}
              />
              <TextInput
                label="Image storage key or URL"
                name="image_path"
                value={form.data.image_path}
                onChange={(e) => form.setData('image_path', e.target.value)}
                error={form.errors.image_path}
                placeholder="products/beef-sirloin.jpg or https://…"
              />
            </div>
            {product?.image_url && (
              <div className="mt-4">
                <img src={product.image_url} alt={product.name} className="h-36 w-48 rounded-[12px] border border-[var(--color-border)] object-cover" />
              </div>
            )}
          </Card>

          <Card>
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Variations / cuts</h2>
                <p className="mt-1 text-sm text-[var(--color-text-muted)]">Each variation defines its sale unit and minimum, maximum and step quantities.</p>
              </div>
              <Button variant="secondary" size="sm" onClick={addVariation}>Add variation</Button>
            </div>

            {variationError && <div className="mt-3"><Alert tone="danger">{variationError}</Alert></div>}

            <div className="mt-4 space-y-4">
              {form.data.variations.map((variation, index) => (
                <div key={variation.id ?? `new-${index}`} className="rounded-[14px] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-4">
                  <div className="mb-3 flex items-center justify-between">
                    <p className="text-sm font-semibold text-[var(--color-text-primary)]">Variation {index + 1}</p>
                    {form.data.variations.length > 1 && (
                      <Button variant="ghost" size="sm" onClick={() => removeVariation(index)}>Remove</Button>
                    )}
                  </div>
                  <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <TextInput label="Name / cut" required value={variation.name} onChange={(e) => updateVariation(index, { name: e.target.value })} error={form.errors[`variations.${index}.name`]} placeholder="e.g. Boneless, Whole, Steaks" />
                    <Select
                      label="Sale unit"
                      required
                      value={variation.sale_unit}
                      onChange={(e) => updateVariation(index, { sale_unit: e.target.value })}
                      options={saleUnits.map((unit) => ({ label: unit.label, value: unit.value }))}
                      error={form.errors[`variations.${index}.sale_unit`]}
                    />
                    <div className="flex items-end pb-2">
                      <Checkbox label="Active" checked={variation.is_active} onChange={(e) => updateVariation(index, { is_active: e.target.checked })} />
                    </div>
                    <TextInput label="Minimum quantity" type="number" step="0.01" min="0.01" required value={variation.min_quantity} onChange={(e) => updateVariation(index, { min_quantity: e.target.value })} error={form.errors[`variations.${index}.min_quantity`]} />
                    <TextInput label="Maximum quantity" type="number" step="0.01" min="0.01" value={variation.max_quantity} onChange={(e) => updateVariation(index, { max_quantity: e.target.value })} error={form.errors[`variations.${index}.max_quantity`]} placeholder="Optional" />
                    <TextInput label="Step quantity" type="number" step="0.01" min="0.01" required value={variation.step_quantity} onChange={(e) => updateVariation(index, { step_quantity: e.target.value })} error={form.errors[`variations.${index}.step_quantity`]} />
                  </div>
                  {form.errors[`variations.${index}.id`] && <p className="mt-2 text-xs text-[var(--color-danger)]">{form.errors[`variations.${index}.id`]}</p>}
                </div>
              ))}
            </div>
          </Card>

          <div className="flex flex-wrap items-center gap-3">
            <Button type="submit" size="lg" disabled={form.processing || !canManageCatalog}>
              {form.processing ? 'Saving…' : product ? 'Save changes' : 'Create product'}
            </Button>
            <Link href={product ? showProduct.url(product.id) : productsIndex.url()} className="rounded-[12px] border border-[var(--color-border-strong)] bg-white px-5 py-3 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Cancel</Link>
          </div>
        </form>
      </AdminLayout>
    </>
  );
}
