import { Head, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { store as storePackage, update as updatePackage } from '@/actions/App/Http/Controllers/Admin/Promotion/PromotionalPackageController';
import { Alert, Badge, Button, Card, EmptyState, Select, TextInput, Textarea } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { PromotionalPackage } from '../../types';

interface VariationOption {
  id: number;
  product_name: string;
  name: string;
  sale_unit: string;
}

interface Props {
  packages: PromotionalPackage[];
  variations: VariationOption[];
  statusOptions: Array<{ value: string; label: string }>;
  discountTypeOptions: Array<{ value: string; label: string }>;
  canManagePackages: boolean;
  flash?: { status?: string | null };
}

interface PackageItemInput {
  product_variation_id: string;
  quantity: string;
}

interface PackageForm {
  name: string;
  description: string;
  status: string;
  publish_starts_at: string;
  publish_ends_at: string;
  discount_type: string;
  discount_value: string;
  items: PackageItemInput[];
}

const emptyForm: PackageForm = {
  name: '',
  description: '',
  status: 'draft',
  publish_starts_at: '',
  publish_ends_at: '',
  discount_type: 'percentage',
  discount_value: '10',
  items: [{ product_variation_id: '', quantity: '1' }],
};

export default function AdminPromotionalPackages({
  packages = [],
  variations = [],
  statusOptions = [],
  discountTypeOptions = [],
  canManagePackages = false,
  flash,
}: Props) {
  const errors = (usePage().props.errors ?? {}) as Record<string, string>;
  const [editingId, setEditingId] = useState<number | null>(null);
  const [form, setForm] = useState<PackageForm>(emptyForm);
  const [submitting, setSubmitting] = useState(false);

  const variationLabel = (variation: VariationOption) => `${variation.product_name} — ${variation.name} (${variation.sale_unit})`;
  const variationOptions = [
    { label: 'Choose a product variation', value: '' },
    ...variations.map((variation) => ({ label: variationLabel(variation), value: String(variation.id) })),
  ];

  const startEdit = (pkg: PromotionalPackage) => {
    setEditingId(pkg.id);
    setForm({
      name: pkg.name,
      description: pkg.description ?? '',
      status: pkg.status,
      publish_starts_at: pkg.publish_starts_at ? pkg.publish_starts_at.slice(0, 16) : '',
      publish_ends_at: pkg.publish_ends_at ? pkg.publish_ends_at.slice(0, 16) : '',
      discount_type: pkg.discount_type,
      discount_value: pkg.discount_value,
      items: pkg.contents.length
        ? pkg.contents.map((content) => ({
            product_variation_id: String(content.product_variation_id),
            quantity: content.quantity_per_package,
          }))
        : [{ product_variation_id: '', quantity: '1' }],
    });
  };

  const resetForm = () => {
    setEditingId(null);
    setForm(emptyForm);
  };

  const setItem = (index: number, field: keyof PackageItemInput, value: string) => {
    setForm((current) => ({
      ...current,
      items: current.items.map((item, i) => (i === index ? { ...item, [field]: value } : item)),
    }));
  };

  const submit = (event: FormEvent) => {
    event.preventDefault();
    const payload = {
      name: form.name,
      description: form.description || null,
      status: form.status,
      publish_starts_at: form.publish_starts_at || null,
      publish_ends_at: form.publish_ends_at || null,
      discount_type: form.discount_type,
      discount_value: form.discount_value,
      items: form.items.map((item) => ({
        product_variation_id: Number(item.product_variation_id),
        quantity: item.quantity,
      })),
    };

    setSubmitting(true);
    const onFinish = () => {
      setSubmitting(false);
      resetForm();
    };

    if (editingId !== null) {
      router.put(updatePackage.url(editingId), payload, { preserveScroll: true, onFinish });
    } else {
      router.post(storePackage.url(), payload, { preserveScroll: true, onFinish });
    }
  };

  return (
    <>
      <Head title="Admin promotional packages" />
      <AdminLayout
        title="Promotional packages"
        description="Configure bulk and party packages with product variations, quantities, server-calculated discounts and publication windows."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Packages' }]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <div className="grid gap-6 xl:grid-cols-[1fr_460px]">
          <Card>
            <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Configured packages</h2>
            {packages.length === 0 ? (
              <div className="mt-4"><EmptyState icon="📦" title="No packages configured" description="Create your first package from the form." /></div>
            ) : (
              <div className="mt-4 space-y-4">
                {packages.map((pkg) => (
                  <div key={pkg.id} className="rounded-[12px] border border-[var(--color-border)] p-4">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                      <div>
                        <h3 className="font-semibold text-[var(--color-text-primary)]">{pkg.name}</h3>
                        <p className="text-xs text-[var(--color-text-muted)]">
                          {pkg.status_label} · {pkg.is_publicly_available ? 'Within publication window' : 'Outside publication window'}
                          {pkg.publish_starts_at ? ` · From ${new Date(pkg.publish_starts_at).toLocaleString()}` : ''}
                          {pkg.publish_ends_at ? ` · Until ${new Date(pkg.publish_ends_at).toLocaleString()}` : ''}
                        </p>
                      </div>
                      <div className="text-right">
                        <Badge tone={pkg.is_available ? 'success' : 'warning'}>{pkg.discount_label}</Badge>
                        <p className="mt-1 text-lg font-bold text-[var(--color-text-price)]">{pkg.unit_price_formatted ?? '—'}</p>
                        {pkg.discount_per_unit_kobo > 0 && <p className="text-xs text-[var(--color-text-muted)]">Was {pkg.regular_unit_price_formatted} · Save {pkg.discount_per_unit_formatted}</p>}
                      </div>
                    </div>
                    <ul className="mt-3 space-y-1 text-sm text-[var(--color-text-secondary)]">
                      {pkg.contents.map((content) => (
                        <li key={content.product_variation_id} className="flex justify-between gap-3">
                          <span>{content.product_name} · {content.variation_name}</span>
                          <span className="font-medium">{content.quantity_per_package} {content.sale_unit}</span>
                        </li>
                      ))}
                    </ul>
                    {pkg.issues.length > 0 && (
                      <div className="mt-2 space-y-1">{pkg.issues.map((issue) => <p key={issue} className="text-xs font-medium text-[var(--color-danger)]">{issue}</p>)}</div>
                    )}
                    {canManagePackages && (
                      <div className="mt-3"><Button size="sm" variant="secondary" onClick={() => startEdit(pkg)}>Edit package</Button></div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </Card>

          <Card className="h-fit">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">{editingId === null ? 'Create package' : `Edit package #${editingId}`}</h2>
              {editingId !== null && <button type="button" onClick={resetForm} className="text-xs font-medium text-[var(--color-brand-600)] hover:underline">Cancel edit</button>}
            </div>
            {!canManagePackages ? (
              <div className="mt-4"><Alert tone="warning">Your staff account does not have permission to manage packages.</Alert></div>
            ) : (
              <form onSubmit={submit} className="mt-4 space-y-4">
                <TextInput label="Package name" name="name" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name} />
                <Textarea label="Description" name="description" rows={2} value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} error={errors.description} />
                <div className="grid gap-4 sm:grid-cols-2">
                  <Select label="Status" name="status" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })} options={statusOptions} error={errors.status} />
                  <Select label="Discount type" name="discount_type" value={form.discount_type} onChange={(e) => setForm({ ...form, discount_type: e.target.value })} options={discountTypeOptions} error={errors.discount_type} />
                  <TextInput label="Discount value" name="discount_value" hint="Percent (0-100) or Naira off" required value={form.discount_value} onChange={(e) => setForm({ ...form, discount_value: e.target.value })} error={errors.discount_value} />
                  <TextInput label="Publish starts at" name="publish_starts_at" type="datetime-local" value={form.publish_starts_at} onChange={(e) => setForm({ ...form, publish_starts_at: e.target.value })} error={errors.publish_starts_at} />
                  <TextInput label="Publish ends at" name="publish_ends_at" type="datetime-local" value={form.publish_ends_at} onChange={(e) => setForm({ ...form, publish_ends_at: e.target.value })} error={errors.publish_ends_at} />
                </div>

                <div>
                  <div className="mb-2 flex items-center justify-between">
                    <p className="text-sm font-medium text-[var(--color-text-primary)]">Package items</p>
                    <button
                      type="button"
                      onClick={() => setForm((current) => ({ ...current, items: [...current.items, { product_variation_id: '', quantity: '1' }] }))}
                      className="text-xs font-semibold text-[var(--color-brand-600)] hover:underline"
                    >
                      + Add item
                    </button>
                  </div>
                  <div className="space-y-2">
                    {form.items.map((item, index) => (
                      <div key={index} className="grid grid-cols-[1fr_90px_auto] items-end gap-2">
                        <Select
                          label={index === 0 ? 'Product variation' : undefined}
                          name={`items.${index}.product_variation_id`}
                          value={item.product_variation_id}
                          onChange={(e) => setItem(index, 'product_variation_id', e.target.value)}
                          options={variationOptions}
                        />
                        <TextInput
                          label={index === 0 ? 'Quantity' : undefined}
                          name={`items.${index}.quantity`}
                          value={item.quantity}
                          onChange={(e) => setItem(index, 'quantity', e.target.value)}
                        />
                        <button
                          type="button"
                          disabled={form.items.length === 1}
                          onClick={() => setForm((current) => ({ ...current, items: current.items.filter((_, i) => i !== index) }))}
                          className="h-[42px] px-2 text-sm text-[var(--color-danger)] disabled:opacity-40"
                          aria-label={`Remove item ${index + 1}`}
                        >
                          ✕
                        </button>
                      </div>
                    ))}
                  </div>
                  {(errors.items || errors['items.0.quantity'] || errors['items.0.product_variation_id']) && (
                    <p className="mt-2 text-xs text-[var(--color-danger)]">{errors.items ?? errors['items.0.quantity'] ?? errors['items.0.product_variation_id']}</p>
                  )}
                </div>

                {errors.items && <Alert tone="danger">{errors.items}</Alert>}
                {errors.slug && <Alert tone="danger">{errors.slug}</Alert>}
                <Button type="submit" fullWidth loading={submitting} disabled={submitting}>
                  {editingId === null ? 'Create package' : 'Save changes'}
                </Button>
              </form>
            )}
          </Card>
        </div>
      </AdminLayout>
    </>
  );
}
