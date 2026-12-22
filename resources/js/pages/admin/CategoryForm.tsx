import { Form, Head, Link } from '@inertiajs/react';
import { index as categoriesIndex, store as storeCategory, update as updateCategory } from '@/actions/App/Http/Controllers/Admin/Catalog/ProductCategoryController';
import { Alert, Button, Card, Checkbox, Textarea, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { CatalogCategory } from '../../types';

interface CategoryFormProps {
  category: CatalogCategory | null;
  canManageCatalog: boolean;
  flash?: { status?: string | null };
}

export default function AdminCategoryForm({ category, canManageCatalog, flash }: CategoryFormProps) {
  return (
    <>
      <Head title={category ? `Edit ${category.name}` : 'New category'} />
      <AdminLayout
        title={category ? `Edit ${category.name}` : 'New category'}
        description="Maintain catalogue categories such as beef, chicken, turkey and fish."
        breadcrumbs={[
          { label: 'Admin', href: '/admin' },
          { label: 'Categories', href: '/admin/categories' },
          { label: category ? 'Edit' : 'New category' },
        ]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <Form {...(category ? updateCategory.form(category.id) : storeCategory.form())} className="space-y-6">
          {({ errors, processing }) => (
            <>
              <Card>
                <div className="grid gap-4 sm:grid-cols-2">
                  <TextInput label="Category name" name="name" required defaultValue={category?.name ?? ''} error={errors.name} placeholder="e.g. Beef" />
                  <TextInput label="Display order" name="sort_order" type="number" min={0} defaultValue={String(category?.sort_order ?? 0)} error={errors.sort_order} />
                  <div className="sm:col-span-2">
                    <Textarea label="Description (optional)" name="description" rows={3} defaultValue={category?.description ?? ''} error={errors.description} />
                  </div>
                </div>
                <div className="mt-5 border-t border-[var(--color-border)] pt-4">
                  <Checkbox
                    name="is_active"
                    label="Active category"
                    description="Inactive categories are hidden from the customer catalogue."
                    defaultChecked={category?.is_active ?? true}
                  />
                </div>
              </Card>
              <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" size="lg" disabled={processing || !canManageCatalog}>
                  {processing ? 'Saving…' : category ? 'Save changes' : 'Create category'}
                </Button>
                <Link href={categoriesIndex.url()} className="rounded-[12px] border border-[var(--color-border-strong)] bg-white px-5 py-3 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Cancel</Link>
              </div>
            </>
          )}
        </Form>
      </AdminLayout>
    </>
  );
}
