import { Form, Head, Link, router } from '@inertiajs/react';
import * as productActions from '@/actions/App/Http/Controllers/Admin/Catalog/ProductController';
import * as categoryActions from '@/actions/App/Http/Controllers/Admin/Catalog/ProductCategoryController';
import { Alert, Badge, Button, Card, EmptyState, Select, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { CatalogCategory, CatalogProduct } from '../../types';

interface ProductsPageProps {
  products: CatalogProduct[];
  categories: CatalogCategory[];
  filters: { q: string | null; status: string | null };
  canManageCatalog: boolean;
  pagination: { current_page: number; last_page: number; total: number };
  flash?: { status?: string | null };
}

export default function AdminProducts({ products, categories, filters, canManageCatalog, pagination, flash }: ProductsPageProps) {
  return (
    <>
      <Head title="Admin products" />
      <AdminLayout
        title="Products"
        description="Maintain products, categories, cuts/variations and publication status."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Catalogue' }, { label: 'Products' }]}
        actions={
          <div className="flex flex-wrap gap-2">
            <Link href={categoryActions.index.url()} className="inline-flex items-center justify-center rounded-[10px] border border-[var(--color-border-strong)] bg-white px-4 py-2.5 text-sm font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Categories</Link>
            {canManageCatalog && (
              <Link href={productActions.create.url()} className="inline-flex items-center justify-center rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white shadow-[var(--shadow-brand)] hover:bg-[var(--color-brand-700)]">New product</Link>
            )}
          </div>
        }
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <Card padding="sm" className="mb-5">
          <Form {...productActions.index.form()} className="grid gap-3 sm:grid-cols-[1fr_200px_auto] sm:items-end">
            <TextInput label="Search" name="q" placeholder="Search product name or slug" defaultValue={filters.q ?? ''} />
            <Select
              label="Sale status"
              name="status"
              defaultValue={filters.status ?? ''}
              options={[
                { label: 'All statuses', value: '' },
                { label: 'Published', value: 'published' },
                { label: 'Unpublished', value: 'unpublished' },
              ]}
            />
            <div className="flex gap-2">
              <Button type="submit" variant="secondary">Apply filters</Button>
              {(filters.q || filters.status) && (
                <Button type="button" variant="ghost" onClick={() => router.visit(productActions.index.url())}>Clear</Button>
              )}
            </div>
          </Form>
        </Card>

        {products.length === 0 ? (
          <Card>
            <EmptyState
              icon="▤"
              title="No products found"
              description={filters.q || filters.status ? 'Try different filters or clear them.' : 'Create the first product to start building the catalogue.'}
              action={canManageCatalog ? <Link href={productActions.create.url()}><span className="inline-flex rounded-[10px] bg-[var(--color-brand-600)] px-4 py-2.5 text-sm font-semibold text-white">New product</span></Link> : undefined}
            />
          </Card>
        ) : (
          <Card padding="none">
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Product</TableHeaderCell>
                  <TableHeaderCell>Category</TableHeaderCell>
                  <TableHeaderCell>Storage condition</TableHeaderCell>
                  <TableHeaderCell>Variations</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell className="text-right">Actions</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {products.map((product) => (
                  <TableRow key={product.id}>
                    <TableCell>
                      <Link href={productActions.show.url(product.id)} className="font-semibold text-[var(--color-text-primary)] hover:text-[var(--color-brand-700)]">{product.name}</Link>
                      <p className="mt-0.5 text-xs text-[var(--color-text-muted)]">/{product.slug}</p>
                      {product.is_pre_order_eligible && <Badge tone="warning" className="mt-1">Pre-order eligible</Badge>}
                    </TableCell>
                    <TableCell>{product.category?.name ?? '—'}</TableCell>
                    <TableCell><Badge tone="ice">{product.storage_condition_label}</Badge></TableCell>
                    <TableCell>{product.variations_count ?? product.variations?.length ?? 0}</TableCell>
                    <TableCell>
                      <Badge tone={product.is_published ? 'success' : 'neutral'}>{product.is_published ? 'Published' : 'Unpublished'}</Badge>
                    </TableCell>
                    <TableCell className="text-right">
                      <div className="flex flex-wrap justify-end gap-2">
                        <Link href={productActions.show.url(product.id)} className="rounded-[8px] border border-[var(--color-border)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">View</Link>
                        {canManageCatalog && (
                          <>
                            <Link href={productActions.edit.url(product.id)} className="rounded-[8px] border border-[var(--color-border)] px-3 py-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Edit</Link>
                            <Link
                              href={product.is_published ? productActions.unpublish.url(product.id) : productActions.publish.url(product.id)}
                              method="post"
                              as="button"
                              className="rounded-[8px] border border-[var(--color-border-brand)] bg-[var(--color-brand-50)] px-3 py-1.5 text-xs font-semibold text-[var(--color-brand-700)] hover:bg-[var(--color-brand-100)]"
                            >
                              {product.is_published ? 'Unpublish' : 'Publish'}
                            </Link>
                          </>
                        )}
                      </div>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </Card>
        )}

        {pagination.last_page > 1 && (
          <p className="mt-4 text-right text-xs text-[var(--color-text-muted)]">
            Page {pagination.current_page} of {pagination.last_page} · {pagination.total} products
          </p>
        )}
        <p className="mt-4 text-xs text-[var(--color-text-muted)]">
          Storage condition describes handling only. It is not proof of freshness or quality.
        </p>
      </AdminLayout>
    </>
  );
}
