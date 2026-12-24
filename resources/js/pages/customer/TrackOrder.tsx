import { Head, Link, router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import { useRealtimeRefresh } from '../../lib/useRealtimeRefresh';
import AccountLayout from '../../layouts/AccountLayout';
import { Badge, Button, Card } from '../../components/ui-system';

interface CustomerOrder {
  id: number;
  order_number: string;
  status_label: string;
}

interface TrackingEvent {
  status: string;
  status_label: string;
  occurred_at: string | null;
}

interface Tracking {
  id: number;
  order_number: string;
  status: string;
  status_label: string;
  timeline: TrackingEvent[];
  delivery: {
    status: string | null;
    status_label: string | null;
    estimated_delivery_at: string | null;
    rider: {
      name: string;
      phone: string;
      whatsapp_url: string;
    } | null;
  };
}

type PageProps = {
  orders: CustomerOrder[];
  tracking: Tracking | null;
  customerId: number | null;
  [key: string]: unknown;
};

function CustomerOrderRealtime({ customerId }: { customerId: number }) {
  const refresh = useCallback(() => {
    router.reload({ only: ['tracking', 'orders'] });
  }, []);

  useRealtimeRefresh(`customers.${customerId}.orders`, '.order.updated', refresh, [customerId]);

  return null;
}

function formatTimestamp(value: string | null): string {
  if (!value) return 'Time unavailable';

  return new Date(value).toLocaleString('en-NG', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Africa/Lagos',
  });
}

export default function TrackOrder() {
  const { orders, tracking, customerId } = usePage<PageProps>().props;

  return (
    <AccountLayout title="Track your order" description="See the latest order and delivery updates recorded by FRESH FREEZE.">
      <Head title="FRESH FREEZE | Track order" />
      {customerId !== null && tracking !== null && <CustomerOrderRealtime customerId={customerId} />}
      <div className="space-y-6">
        {orders.length > 0 && (
          <Card>
            <h2 className="font-semibold text-[var(--color-text-primary)]">Your orders</h2>
            <div className="mt-3 flex flex-wrap gap-2">
              {orders.map((order) => (
                <Link
                  key={order.id}
                  href={`/track-order?order=${order.id}`}
                  className={`rounded-full border px-3 py-2 text-sm font-medium ${tracking?.id === order.id ? 'border-[var(--color-border-brand)] bg-[var(--color-brand-50)] text-[var(--color-brand-700)]' : 'border-[var(--color-border)] text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)]'}`}
                >
                  {order.order_number}
                </Link>
              ))}
            </div>
          </Card>
        )}

        {tracking ? (
          <div className="grid gap-6 xl:grid-cols-[1fr_320px]">
            <Card>
              <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-border)] pb-5">
                <div>
                  <p className="text-sm text-[var(--color-text-muted)]">Order</p>
                  <h2 className="text-xl font-bold text-[var(--color-text-primary)]">{tracking.order_number}</h2>
                </div>
                <div className="flex items-center gap-3">
                  <Badge tone={tracking.status === 'delivered' ? 'success' : tracking.status === 'cancelled' ? 'danger' : 'info'} dot>
                    {tracking.status_label}
                  </Badge>
                  <Button variant="secondary" onClick={() => router.reload({ only: ['tracking'] })}>
                    Refresh
                  </Button>
                </div>
              </div>

              <ol className="mt-6 space-y-5">
                {tracking.timeline.map((event, index) => (
                  <li key={`${event.status}-${event.occurred_at ?? index}-${index}`} className="flex gap-4">
                    <div className="flex flex-col items-center">
                      <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-brand-100)] text-sm font-bold text-[var(--color-brand-700)]" aria-hidden="true">
                        ✓
                      </span>
                      {index < tracking.timeline.length - 1 && <span className="mt-1 h-6 w-px bg-[var(--color-border-strong)]" />}
                    </div>
                    <div className="pb-2">
                      <p className="text-sm font-semibold text-[var(--color-text-primary)]">{event.status_label}</p>
                      <time className="text-xs text-[var(--color-text-muted)]">
                        {formatTimestamp(event.occurred_at)}
                      </time>
                    </div>
                  </li>
                ))}
              </ol>
              <p className="mt-2 text-xs text-[var(--color-text-muted)]">
                Updates reflect recorded order and delivery status. No live GPS location is available.
              </p>
            </Card>

            <Card>
              <h2 className="font-semibold text-[var(--color-text-primary)]">Delivery details</h2>
              {tracking.delivery.estimated_delivery_at && (
                <div className="mt-4">
                  <p className="text-xs text-[var(--color-text-muted)]">Estimated delivery</p>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">
                    {formatTimestamp(tracking.delivery.estimated_delivery_at)}
                  </p>
                </div>
              )}
              {tracking.delivery.status_label && (
                <div className="mt-4">
                  <p className="text-xs text-[var(--color-text-muted)]">Delivery status</p>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{tracking.delivery.status_label}</p>
                </div>
              )}
              {tracking.delivery.rider ? (
                <div className="mt-4 border-t border-[var(--color-border)] pt-4">
                  <p className="text-xs text-[var(--color-text-muted)]">Assigned rider</p>
                  <p className="mt-1 text-sm font-medium text-[var(--color-text-primary)]">{tracking.delivery.rider.name}</p>
                  <a href={`tel:${tracking.delivery.rider.phone}`} className="mt-1 block text-sm text-[var(--color-brand-700)] hover:underline">
                    {tracking.delivery.rider.phone}
                  </a>
                  <a href={tracking.delivery.rider.whatsapp_url} target="_blank" rel="noreferrer" className="mt-3 inline-flex text-sm font-semibold text-[var(--color-brand-700)] hover:underline">
                    Contact on WhatsApp
                  </a>
                </div>
              ) : (
                <p className="mt-3 text-sm text-[var(--color-text-secondary)]">
                  A rider has not been assigned yet. Rider contact details will appear here when assigned.
                </p>
              )}
            </Card>
          </div>
        ) : (
          <Card>
            <h2 className="font-semibold text-[var(--color-text-primary)]">No order selected</h2>
            <p className="mt-2 text-sm text-[var(--color-text-secondary)]">
              {orders.length > 0
                ? 'Choose one of your orders above to view its current tracking status.'
                : 'Sign in to view order tracking for orders placed on your account.'}
            </p>
            {orders.length === 0 && (
              <Link href="/customer/login" className="mt-4 inline-flex text-sm font-semibold text-[var(--color-brand-700)] hover:underline">
                Sign in to your account
              </Link>
            )}
          </Card>
        )}
      </div>
    </AccountLayout>
  );
}
