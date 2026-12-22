import { Head, Link } from '@inertiajs/react';
import { edit as editProduct, publish as publishProduct, unpublish as unpublishProduct } from '@/actions/App/Http/Controllers/Admin/Catalog/ProductController';
import { Alert, Badge, Button, Card, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';
import type { CatalogAuditEntry, CatalogProduct } from '../../types';

interface ProductDetailProps {
  product: CatalogProduct;
  audits: CatalogAuditEntry[];
  canManageCatalog: boolean;
  flash?: { status?: string | null };
}

export default function AdminProductDetail({ product, audits, canManageCatalog, flash }: ProductDetailProps) {
  return (
    <>
      <Head title={product.name} />
      <AdminLayout
        title={product.name}
        description="Product details, variation rules, publication status and change history."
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
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Variations / cuts</h2>
              <p className="mt-1 text-xs text-[var(--color-text-muted)]">Sale unit and quantity rules belong to each variation of this product.</p>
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
                      <TableCell><Badge tone={variation.is_active ? 'success' : 'neutral'}>{variation.is_active ? 'Active' : 'Inactive'}</Badge></TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            )}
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
