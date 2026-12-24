import { Form, Head, Link, router } from '@inertiajs/react';
import { useCallback } from 'react';
import { markAsRead } from '@/actions/App/Http/Controllers/Admin/AdminNotificationController';
import { useRealtimeRefresh } from '../../lib/useRealtimeRefresh';
import AdminLayout from '../../layouts/AdminLayout';
import { Card, EmptyState } from '../../components/ui-system';

type NotificationRow = {
  id: string;
  type: string;
  title: string;
  message: string;
  read_at: string | null;
  created_at: string | null;
};

type PageProps = {
  notifications: {
    data: NotificationRow[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
  };
  staffUserId: number;
};

function paginationLabel(label: string): string {
  return label
    .replace('&laquo;', '«')
    .replace('&raquo;', '»')
    .replace(/<[^>]*>/g, '');
}

export default function Notifications({ notifications, staffUserId }: PageProps) {
  const refresh = useCallback(() => {
    router.reload({ only: ['notifications'] });
  }, []);

  useRealtimeRefresh(`staff.${staffUserId}.notifications`, '.notification.updated', refresh, [staffUserId]);

  return (
    <AdminLayout title="Notifications" description="Updates addressed to your staff account.">
      <Head title="Notifications" />
      <div className="space-y-6">
        <header>
          <h1 className="text-2xl font-bold text-[var(--color-text-primary)]">Notifications</h1>
          <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Updates addressed to your staff account.</p>
        </header>
        {notifications.data.length === 0 ? (
          <EmptyState title="No notifications yet" description="Staff updates will appear here." />
        ) : (
          <div className="space-y-3">
            {notifications.data.map((notification) => (
              <Card key={notification.id} padding="sm" className={notification.read_at ? '' : 'border-[var(--color-border-brand)]'}>
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                  <div>
                    <h2 className="font-semibold text-[var(--color-text-primary)]">{notification.title}</h2>
                    <p className="mt-1 text-sm text-[var(--color-text-secondary)]">{notification.message}</p>
                    {notification.created_at && (
                      <time className="mt-2 block text-xs text-[var(--color-text-muted)]" dateTime={notification.created_at}>
                        {new Date(notification.created_at).toLocaleString()}
                      </time>
                    )}
                  </div>
                  {!notification.read_at && (
                    <Form action={markAsRead.url(notification.id)} method="post">
                      <button type="submit" className="text-sm font-semibold text-[var(--color-text-brand)] hover:underline">
                        Mark as read
                      </button>
                    </Form>
                  )}
                </div>
              </Card>
            ))}
          </div>
        )}
        {notifications.links.length > 3 && (
          <nav aria-label="Notification pages" className="flex flex-wrap gap-2">
            {notifications.links.map((link, index) => (
              link.url ? (
                <Link
                  key={`${link.label}-${index}`}
                  href={link.url}
                  aria-current={link.active ? 'page' : undefined}
                  className={`rounded-lg border px-3 py-2 text-sm ${
                    link.active
                      ? 'border-[var(--color-brand-600)] bg-[var(--color-brand-600)] text-white'
                      : 'border-[var(--color-border)] bg-white text-[var(--color-text-secondary)]'
                  }`}
                >{paginationLabel(link.label)}</Link>
              ) : (
                <span key={`${link.label}-${index}`} className="rounded-lg border border-[var(--color-border)] px-3 py-2 text-sm text-[var(--color-text-muted)]">
                  {paginationLabel(link.label)}
                </span>
              )
            ))}
          </nav>
        )}
      </div>
    </AdminLayout>
  );
}
