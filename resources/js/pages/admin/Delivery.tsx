import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import * as deliveryZoneActions from '@/actions/App/Http/Controllers/Admin/Delivery/DeliveryZoneController';
import * as riderActions from '@/actions/App/Http/Controllers/Admin/Delivery/RiderController';
import * as deliveryOperationsActions from '@/actions/App/Http/Controllers/Admin/Delivery/DeliveryOperationsController';
import { Alert, Badge, Button, Card, EmptyState, Select, Table, TableBody, TableCell, TableHead, TableHeaderCell, TableRow, Textarea, TextInput } from '../../components/ui-system';
import AdminLayout from '../../layouts/AdminLayout';

interface Rider {
  id: number;
  name: string;
  phone: string;
  operational_notes: string | null;
  is_active: boolean;
  completed_deliveries_count: number;
}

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

interface AssignmentHistoryEntry {
  event: string;
  from_status: string | null;
  to_status: string;
  from_rider: string | null;
  to_rider: string;
  actor: string;
  created_at: string | null;
}

interface DeliveryAssignment {
  rider_name: string;
  status_label: string;
  is_current: boolean;
  assigned_by: string;
  assigned_at: string | null;
  estimated_delivery_at: string | null;
  history: AssignmentHistoryEntry[];
}

interface DeliveryOrder {
  id: number;
  order_number: string;
  customer_name: string;
  customer_phone: string;
  status_label: string;
  item_count: number;
  current_assignment_id: number | null;
  current_delivery_status_label: string | null;
  current_rider_id: number | null;
  current_rider_name: string | null;
  current_rider_phone: string | null;
  estimated_delivery_at: string | null;
  assignments: DeliveryAssignment[];
  next_delivery_status: Array<{ value: string; label: string }> | null;
}

type PageProps = {
  zones: DeliveryZone[];
  riders: Rider[];
  deliveryQueue: { data: DeliveryOrder[]; current_page: number; last_page: number; links: Array<{ url: string | null; label: string; active: boolean }> };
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

export default function AdminDelivery({ zones, riders, deliveryQueue, windowOptions, canManageDelivery }: PageProps) {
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
          <Card>
            <div className="mb-4">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">External riders</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Maintain rider contact records. Riders do not receive staff accounts.</p>
            </div>
            {canManageDelivery && (
              <Form {...riderActions.store.form()} resetOnSuccess className="mb-6 grid gap-4 rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-surface-soft)] p-4 sm:grid-cols-2">
                {({ errors, processing }) => (
                  <>
                    <TextInput label="Rider name" name="name" required error={errors.name} />
                    <TextInput label="Phone" name="phone" required error={errors.phone} />
                    <Textarea label="Operational notes (optional)" name="operational_notes" className="sm:col-span-2" error={errors.operational_notes} />
                    <Button type="submit" disabled={processing} className="sm:col-span-2">{processing ? 'Adding…' : 'Add rider'}</Button>
                  </>
                )}
              </Form>
            )}
            {riders.length === 0 ? (
              <EmptyState icon="◉" title="No riders yet" description="Add an external rider before assigning a packed order." />
            ) : (
              <div className="space-y-3">
                {riders.map((rider) => (
                  <div key={rider.id} className="rounded-[var(--radius-lg)] border border-[var(--color-border)] p-4">
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
                      <div>
                        <p className="font-semibold text-[var(--color-text-primary)]">{rider.name}</p>
                        <p className="text-sm text-[var(--color-text-secondary)]">{rider.phone}</p>
                      </div>
                      <div className="flex items-center gap-3">
                        <Badge tone={rider.is_active ? 'success' : 'neutral'}>{rider.is_active ? 'Active' : 'Inactive'}</Badge>
                        <span className="text-xs text-[var(--color-text-muted)]">{rider.completed_deliveries_count} completed deliveries</span>
                      </div>
                    </div>
                    {canManageDelivery ? (
                      <Form {...riderActions.update.form(rider.id)} key={`${rider.id}-${rider.is_active}-${rider.operational_notes ?? ''}`} className="grid gap-3 sm:grid-cols-2">
                        {({ errors, processing }) => (
                          <>
                            <TextInput label="Name" name="name" defaultValue={rider.name} required error={errors.name} />
                            <TextInput label="Phone" name="phone" defaultValue={rider.phone} required error={errors.phone} />
                            <Textarea label="Operational notes" name="operational_notes" defaultValue={rider.operational_notes ?? ''} className="sm:col-span-2" error={errors.operational_notes} />
                            <Select
                              label="Rider status"
                              name="is_active"
                              defaultValue={rider.is_active ? '1' : '0'}
                              options={[{ value: '1', label: 'Active' }, { value: '0', label: 'Inactive' }]}
                            />
                            <div className="flex items-end">
                              <Button type="submit" variant="secondary" disabled={processing}>{processing ? 'Saving…' : 'Save rider'}</Button>
                            </div>
                          </>
                        )}
                      </Form>
                    ) : rider.operational_notes ? (
                      <p className="text-sm text-[var(--color-text-secondary)]">{rider.operational_notes}</p>
                    ) : null}
                  </div>
                ))}
              </div>
            )}
          </Card>

          <Card>
            <div className="mb-4">
              <h2 className="text-base font-semibold text-[var(--color-text-primary)]">Delivery queue</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Paid, fully packed orders available for manual assignment and delivery progression.</p>
            </div>
            {deliveryQueue.data.length === 0 ? (
              <EmptyState icon="◷" title="No eligible deliveries" description="Orders appear here after payment and packing are complete." />
            ) : (
              <div className="space-y-4">
                {deliveryQueue.data.map((order) => {
                  const activeRiders = riders.filter((rider) => rider.is_active);

                  return (
                    <div key={order.id} className="rounded-[var(--radius-lg)] border border-[var(--color-border)] p-4">
                      <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                          <h3 className="font-semibold text-[var(--color-text-primary)]">{order.order_number}</h3>
                          <p className="text-sm text-[var(--color-text-secondary)]">{order.customer_name} · {order.customer_phone}</p>
                          <p className="text-xs text-[var(--color-text-muted)]">{order.item_count} items · order {order.status_label}</p>
                          {order.current_rider_name && <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Rider: {order.current_rider_name} · {order.current_rider_phone}</p>}
                        </div>
                        <Badge tone={order.current_assignment_id ? 'info' : 'warning'}>
                          {order.current_delivery_status_label ?? 'Awaiting rider'}
                        </Badge>
                      </div>

                      {canManageDelivery && (
                        <Form {...deliveryOperationsActions.assignRider.form(order.id)} className="mt-4 grid gap-3 sm:grid-cols-3">
                          {({ errors, processing }) => (
                            <>
                              <Select
                                label={order.current_assignment_id ? 'Assign / reassign rider' : 'Rider'}
                                name="rider_id"
                                defaultValue={order.current_rider_id?.toString() ?? ''}
                                placeholder="Choose active rider"
                                required
                                error={errors.rider_id}
                                options={activeRiders.map((rider) => ({ value: rider.id.toString(), label: `${rider.name} · ${rider.phone}` }))}
                              />
                              <TextInput
                                label="Estimated delivery"
                                name="estimated_delivery_at"
                                type="datetime-local"
                                defaultValue={order.estimated_delivery_at ?? ''}
                                error={errors.estimated_delivery_at}
                              />
                              <div className="flex items-end">
                                <Button type="submit" variant="secondary" disabled={processing || activeRiders.length === 0}>
                                  {processing ? 'Saving…' : order.current_assignment_id ? 'Save assignment' : 'Assign rider'}
                                </Button>
                              </div>
                            </>
                          )}
                        </Form>
                      )}

                      {canManageDelivery && order.current_assignment_id && order.next_delivery_status && order.next_delivery_status.length > 0 && (
                        <Form {...deliveryOperationsActions.updateStatus.form(order.current_assignment_id)} className="mt-3 flex flex-wrap items-end gap-3">
                          {({ errors, processing }) => (
                            <>
                              <Select label="Progress to" name="status" required options={order.next_delivery_status ?? []} error={errors.status} />
                              <Button type="submit" disabled={processing}>{processing ? 'Updating…' : 'Update delivery'}</Button>
                            </>
                          )}
                        </Form>
                      )}

                      {order.assignments.length > 0 && (
                        <details className="mt-4 border-t border-[var(--color-border-light)] pt-3">
                          <summary className="cursor-pointer text-sm font-medium text-[var(--color-text-brand)]">Assignment history ({order.assignments.length})</summary>
                          <div className="mt-3 space-y-3">
                            {order.assignments.map((assignment, index) => (
                              <div key={`${order.id}-${index}`} className="text-xs text-[var(--color-text-secondary)]">
                                <p className="font-medium">{assignment.rider_name} · {assignment.status_label}{assignment.is_current ? ' · Current' : ''}</p>
                                <p>Assigned by {assignment.assigned_by}{assignment.assigned_at ? ` · ${new Date(assignment.assigned_at).toLocaleString()}` : ''}</p>
                                {assignment.estimated_delivery_at && <p>ETA: {new Date(assignment.estimated_delivery_at).toLocaleString()}</p>}
                                {assignment.history.map((entry, historyIndex) => (
                                  <p key={`${index}-${historyIndex}`}>
                                    {entry.event.replaceAll('_', ' ')}: {entry.from_status ? `${entry.from_status} → ` : ''}{entry.to_status} · {entry.actor}
                                  </p>
                                ))}
                              </div>
                            ))}
                          </div>
                        </details>
                      )}
                    </div>
                  );
                })}
                {deliveryQueue.last_page > 1 && (
                  <nav className="flex flex-wrap gap-2" aria-label="Delivery queue pages">
                    {deliveryQueue.links.map((link, index) => (
                      link.url ? (
                        <Link
                          key={index}
                          href={link.url}
                          className={`rounded-[var(--radius-sm)] border px-3 py-1.5 text-sm ${link.active ? 'border-[var(--color-border-brand)] bg-[var(--color-surface-blue)] text-[var(--color-text-brand)]' : 'border-[var(--color-border)] text-[var(--color-text-secondary)]'}`}
                        >
                          {link.label.replace(/&laquo;|&raquo;/g, '').trim()}
                        </Link>
                      ) : (
                        <span key={index} className="rounded-[var(--radius-sm)] border border-[var(--color-border)] px-3 py-1.5 text-sm text-[var(--color-text-disabled)]">
                          {link.label.replace(/&laquo;|&raquo;/g, '').trim()}
                        </span>
                      )
                    ))}
                  </nav>
                )}
              </div>
            )}
          </Card>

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
