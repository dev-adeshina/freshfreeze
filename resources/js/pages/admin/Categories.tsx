import { Head, Link } from '@inertiajs/react';
import * as categoryActions from '@/actions/App/Http/Controllers/Admin/Catalog/ProductCategoryController';
import * as productActions from '@/actions/App/Http/Controllers/Admin/Catalog/ProductController';
import { Alert, Badge, Card, EmptyState, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { CatalogCategory } from '../../types';

interface CategoriesPageProps {
  categories: Array<CatalogCategory & { published_products_count?: number }>;
  canManageCatalog: boolean;
  flash?: { status?: string | null };
}

export default function AdminCategories({ categories, canManageCatalog, flash }: CategoriesPageProps) {
  return (
    <>
      <Head title="Admin categories" />
      <AdminLayout
        title="Categories"
        description="Organise beef, chicken, turkey, fish and other catalogue groups."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Catalogue' }, { label: 'Categories' }]}
        actions={
          <div className="flex flex-wrap gap-2">
            <Link href={productActions.index.url()} className="inline-flex items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-4 py-2.5 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Products</Link>
            {canManageCatalog && (
              <Link href={categoryActions.create.url()} className="inline-flex items-center justify-center rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">New category</Link>
            )}
          </div>
        }
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        {categories.length === 0 ? (
          <Card><EmptyState icon="▤" title="No categories yet" description="Create a category before adding products." /></Card>
        ) : (
          <Card padding="none">
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Category</TableHeaderCell>
                  <TableHeaderCell>Slug</TableHeaderCell>
                  <TableHeaderCell>Published products</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell className="text-right">Actions</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {categories.map((category) => (
                  <TableRow key={category.id}>
                    <TableCell>
                      <p className="font-semibold">{category.name}</p>
                      {category.description && <p className="mt-0.5 text-xs text-[var(--color-text-muted)]">{category.description}</p>}
                    </TableCell>
                    <TableCell className="text-xs text-[var(--color-text-muted)]">/{category.slug}</TableCell>
                    <TableCell>{category.published_products_count ?? 0}</TableCell>
                    <TableCell><Badge tone={category.is_active ? 'success' : 'neutral'}>{category.is_active ? 'Active' : 'Inactive'}</Badge></TableCell>
                    <TableCell className="text-right">
                      <div className="flex justify-end gap-2">
                        {canManageCatalog && (
                          <Link href={categoryActions.edit.url(category.id)} className="rounded-[8px] border border-[var(--color-border)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Edit</Link>
                        )}
                        <Link href={productActions.index.url()} className="rounded-[8px] border border-[var(--color-border)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Products</Link>
                      </div>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}
      </AdminLayout>
    </>
  );
}
