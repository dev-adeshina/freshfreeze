import { Head, Link } from '@inertiajs/react';
import { Alert, Badge, Card } from '../../components/ui-system';
import { AdminTablePattern } from '../../components/admin/AdminPatterns';
import AdminLayout from '../../layouts/AdminLayout';

const stats = [
  { label: 'Orders today', value: '0', note: 'Live data not connected' },
  { label: 'Products listed', value: '0', note: 'Catalogue preview only' },
  { label: 'Low stock items', value: '0', note: 'Inventory preview only' },
  { label: 'Pending payments', value: '0', note: 'Payments preview only' },
];

const quickLinks = [
  { label: 'Products', href: '/admin/products', description: 'Cuts, packaging and catalogue data.' },
  { label: 'Inventory', href: '/admin/inventory', description: 'Receiving, counts and stock levels.' },
  { label: 'Orders', href: '/admin/orders', description: 'Customer orders and order states.' },
  { label: 'Fulfilment', href: '/admin/fulfilment', description: 'Picking, weighing and dispatch.' },
];

export default function AdminDashboard() {
  return (
    <>
      <Head title="Admin dashboard" />
      <AdminLayout
        title="Dashboard"
        description="A foundation shell for daily operations. All figures are placeholders; no business data has been loaded."
        notice={
          <Alert tone="info" title="Foundation preview">
            This admin interface demonstrates navigation and page patterns only. No staff authentication, permissions or business operations are active.
          </Alert>
        }
      >
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          {stats.map((stat) => (
            <Card key={stat.label} padding="md">
              <p className="text-xs font-semibold tracking-wide text-[var(--color-text-muted)] uppercase">{stat.label}</p>
              <p className="mt-3 font-[family-name:var(--font-heading)] text-3xl font-bold text-[var(--color-text-primary)]">{stat.value}</p>
              <p className="mt-2 text-xs text-[var(--color-text-secondary)]">{stat.note}</p>
            </Card>
          ))}
        </div>

        <div className="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(300px,1fr)]">
          <AdminTablePattern
            title="Recent orders"
            description="Table pattern with loading, empty and error states."
            emptyDescription="Orders will appear here when the order domain is connected."
          />

          <Card>
            <div className="flex items-center justify-between gap-3">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Operational areas</h2>
              <Badge tone="brand">10 pages</Badge>
            </div>
            <div className="mt-5 space-y-3">
              {quickLinks.map((link) => (
                <Link key={link.href} href={link.href} className="block rounded-[12px] border border-[var(--color-border)] px-4 py-3 transition hover:border-[var(--color-border-brand)] hover:bg-[var(--color-brand-50)]">
                  <span className="block text-sm font-semibold text-[var(--color-text-primary)]">{link.label}</span>
                  <span className="mt-1 block text-xs leading-5 text-[var(--color-text-secondary)]">{link.description}</span>
                </Link>
              ))}
            </div>
          </Card>
        </div>
      </AdminLayout>
    </>
  );
}
