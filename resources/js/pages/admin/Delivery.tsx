import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import * as deliveryZoneActions from '@/actions/App/Http/Controllers/Admin/Delivery/DeliveryZoneController';
import { Alert, Badge, Button, Card, EmptyState, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

interface DeliveryZone {
  id: number;
  name: string;
  slug: string;
  fee_kobo: number;
  fee_formatted: string;
  delivery_windows: string[];
  is_active: boolean;
  sort_order: number;
  updated_at: string | null;
}

type PageProps = {
  zones: DeliveryZone[];
  windowOptions: string[];
  canManageDelivery: boolean;
  flash?: { status?: string | null };
  [key: string]: unknown;
};

function WindowChoices({ options, selected }: { options: string[]; selected?: string[] }) {
  return (
    <fieldset className="sm:col-span-2">
      <legend className="mb-1.5 text-sm font-medium text-[var(--color-text-primary)]">Available delivery windows</legend>
      <div className="flex flex-wrap gap-4">
        {options.map((window) => (
          <label key={window} className="inline-flex items-center gap-2 text-sm text-[var(--color-text-secondary)]">
            <input
              type="checkbox"
              name="delivery_windows[]"
              value={window}
              defaultChecked={selected ? selected.includes(window) : window === 'ASAP'}
            />
            {window}
          </label>
        ))}
      </div>
    </fieldset>
  );
}

export default function AdminDelivery({ zones, windowOptions, canManageDelivery }: PageProps) {
  const { flash } = usePage<PageProps>().props;
  const [editingZoneId, setEditingZoneId] = useState<number | null>(null);

  return (
    <>
      <Head title="Admin delivery zones" />
      <AdminLayout
        title="Delivery zones & fees"
        description="Configure Ibadan delivery zones, current delivery fees, and approved delivery windows."
        breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: 'Operations' }, { label: 'Delivery' }]}
        notice={flash?.status ? <Alert tone="success" title="Saved">{flash.status}</Alert> : undefined}
      >
        <div className="space-y-6">
          {canManageDelivery && (
            <Card>
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Add delivery zone</h2>
              <Form {...deliveryZoneActions.store.form()} className="mt-4">
                {({ errors, processing, recentlySuccessful }) => (
                  <div className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-3">
                      <TextInput label="Zone name" name="name" placeholder="e.g. Bodija" required error={errors.name} />
                      <TextInput label="Delivery fee (₦)" name="fee" placeholder="1500" required leading="₦" error={errors.fee} />
                      <TextInput label="Sort order" name="sort_order" type="number" min="0" defaultValue="0" error={errors.sort_order} />
                    </div>
                    <WindowChoices options={windowOptions} />
                    <label className="inline-flex items-center gap-2 text-sm text-[var(--color-text-secondary)]">
                      <input type="checkbox" name="is_active" value="1" defaultChecked /> Active zone
                    </label>
                    {errors.delivery_windows && <Alert tone="danger">Select at least one approved delivery window.</Alert>}
                    <div className="flex flex-wrap items-center gap-3">
                      <Button type="submit" disabled={processing}>{processing ? 'Saving…' : 'Create zone'}</Button>
                      {recentlySuccessful && <span className="text-sm text-[var(--color-text-success)]">Zone created.</span>}
                    </div>
                  </div>
                )}
              </Form>
            </Card>
          )}

          {zones.length === 0 ? (
            <Card><EmptyState icon="◫" title="No delivery zones configured" description="Add an Ibadan delivery zone before checkout can calculate delivery fees." /></Card>
          ) : (
            <Card padding="none">
              <Table>
                <TableHead>
                  <TableRow>
                    <TableHeaderCell>Zone</TableHeaderCell>
                    <TableHeaderCell>Delivery fee</TableHeaderCell>
                    <TableHeaderCell>Windows</TableHeaderCell>
                    <TableHeaderCell>Status</TableHeaderCell>
                    {canManageDelivery && <TableHeaderCell className="text-right">Actions</TableHeaderCell>}
                  </TableRow>
                </TableHead>
                <TableBody>
                  {zones.map((zone) => (
                    <TableRow key={zone.id}>
                      <TableCell>
                        <p className="font-semibold">{zone.name}</p>
                        <p className="text-xs text-[var(--color-text-muted)]">Order {zone.sort_order}</p>
                      </TableCell>
                      <TableCell className="font-medium">{zone.fee_formatted}</TableCell>
                      <TableCell className="text-xs text-[var(--color-text-secondary)]">{zone.delivery_windows.join(', ') || 'None'}</TableCell>
                      <TableCell><Badge tone={zone.is_active ? 'success' : 'neutral'}>{zone.is_active ? 'Active' : 'Inactive'}</Badge></TableCell>
                      {canManageDelivery && (
                        <TableCell className="text-right">
                          <Button variant="ghost" size="sm" onClick={() => setEditingZoneId(editingZoneId === zone.id ? null : zone.id)}>
                            {editingZoneId === zone.id ? 'Cancel edit' : 'Edit'}
                          </Button>
                        </TableCell>
                      )}
                      {canManageDelivery && editingZoneId === zone.id && (
                        <TableCell colSpan={5}>
                          <Form {...deliveryZoneActions.update.form(zone.id)} key={`${zone.id}-${zone.updated_at ?? ''}`} className="mt-3 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-4">
                            {({ errors, processing }) => (
                              <div className="space-y-4">
                                <div className="grid gap-4 sm:grid-cols-3">
                                  <TextInput label="Zone name" name="name" defaultValue={zone.name} required error={errors.name} />
                                  <TextInput label="Delivery fee (₦)" name="fee" defaultValue={(zone.fee_kobo / 100).toFixed(2)} required leading="₦" error={errors.fee} />
                                  <TextInput label="Sort order" name="sort_order" type="number" min="0" defaultValue={zone.sort_order} error={errors.sort_order} />
                                </div>
                                <WindowChoices options={windowOptions} selected={zone.delivery_windows} />
                                <label className="inline-flex items-center gap-2 text-sm text-[var(--color-text-secondary)]">
                                  <input type="checkbox" name="is_active" value="1" defaultChecked={zone.is_active} /> Active zone
                                </label>
                                {Object.keys(errors).length > 0 && <Alert tone="danger">Please check the delivery zone details and try again.</Alert>}
                                <Button type="submit" disabled={processing}>{processing ? 'Saving…' : 'Save changes'}</Button>
                              </div>
                            )}
                          </Form>
                        </TableCell>
                      )}
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </Card>
          )}
        </div>
      </AdminLayout>
    </>
  );
}
