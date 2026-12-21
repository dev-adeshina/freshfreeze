import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import {
  Alert,
  Badge,
  Button,
  Card,
  Checkbox,
  ConfirmDialog,
  Dialog,
  Dropdown,
  EmptyState,
  Pagination,
  Radio,
  Select,
  Skeleton,
  StatusIndicator,
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeaderCell,
  TableRow,
  Tabs,
  TextInput,
  Textarea,
  ToastViewport,
  Toggle,
  type ToastItem,
} from '../../components/ui-system';

export default function Showcase() {
  const [name, setName] = useState('');
  const [notes, setNotes] = useState('');
  const [category, setCategory] = useState('beef');
  const [checked, setChecked] = useState(true);
  const [radio, setRadio] = useState('pickup');
  const [toggle, setToggle] = useState(false);
  const [dialogOpen, setDialogOpen] = useState(false);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [page, setPage] = useState(2);
  const [activeTab, setActiveTab] = useState('overview');
  const [toasts, setToasts] = useState<ToastItem[]>([]);
  const [showAlert, setShowAlert] = useState(true);

  function pushToast(tone: ToastItem['tone']) {
    const id = `${Date.now()}-${Math.random()}`;
    setToasts((prev) => [...prev, { id, tone, title: `${tone?.toUpperCase() ?? 'INFO'} toast`, description: 'This is a mock notification.' }]);
  }

  return (
    <>
      <Head title="UI Component System" />
      <ToastViewport toasts={toasts} onDismiss={(id) => setToasts((prev) => prev.filter((t) => t.id !== id))} />
      <div className="min-h-screen bg-[var(--color-background)]">
        <div className="border-b border-[var(--color-border)] bg-white">
          <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <div>
              <p className="text-xs font-semibold tracking-[0.18em] text-[var(--color-text-brand)] uppercase">FRESH FREEZE</p>
              <h1 className="font-[family-name:var(--font-heading)] text-2xl font-bold text-[var(--color-text-primary)]">UI Component System</h1>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Reusable web primitives, variants, and states. No business logic / no API calls.</p>
            </div>
            <Link href="/" className="rounded-[10px] border border-[var(--color-border)] px-4 py-2 text-sm font-medium text-[var(--color-text-secondary)] hover:border-[var(--color-border-brand)] hover:text-[var(--color-brand-700)]">Back to prototype</Link>
          </div>
        </div>

        <main className="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
          <Card>
            <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Buttons</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Variants: primary, secondary, ghost, danger. Sizes: sm/md/lg. States: default, hover, focus-visible, disabled, loading.</p>
            <div className="mt-4 flex flex-wrap items-center gap-3">
              <Button variant="primary">Primary</Button>
              <Button variant="secondary">Secondary</Button>
              <Button variant="ghost">Ghost</Button>
              <Button variant="danger">Danger</Button>
              <Button variant="primary" loading>Loading</Button>
              <Button variant="primary" disabled>Disabled</Button>
            </div>
            <div className="mt-4 flex flex-wrap items-center gap-3">
              <Button size="sm">Small</Button>
              <Button size="md">Medium</Button>
              <Button size="lg">Large</Button>
              <Button variant="secondary" leadingIcon={<span>＋</span>}>With icon</Button>
            </div>
          </Card>

          <div className="grid gap-8 lg:grid-cols-2">
            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Text inputs & select</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Labels, hints, errors, disabled/focus states.</p>
              <div className="mt-4 space-y-4">
                <TextInput label="Customer name" required placeholder="e.g. Amina Ogunleye" value={name} onChange={(e) => setName(e.target.value)} hint="As on order" />
                <TextInput label="Search" placeholder="Search products" leading={<span>⌕</span>} />
                <Select label="Category" value={category} onChange={(e) => setCategory(e.target.value)} options={[{ label: 'Beef', value: 'beef' }, { label: 'Chicken', value: 'chicken' }, { label: 'Fish', value: 'fish' }]} />
                <Textarea label="Notes" placeholder="Delivery instruction..." value={notes} onChange={(e) => setNotes(e.target.value)} rows={3} />
                <TextInput label="Email (error)" defaultValue="bad-email" error="Please enter a valid email address." />
                <TextInput label="Disabled field" defaultValue="Read only value" disabled />
              </div>
            </Card>

            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Checkboxes, radios, toggle</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Keyboard-focusable native controls with visible focus rings.</p>
              <div className="mt-4 space-y-4">
                <Checkbox label="Send order updates" description="Get SMS/WhatsApp updates (mock)" checked={checked} onChange={(e) => setChecked(e.target.checked)} />
                <Checkbox label="Disabled option" description="Unavailable in this state" disabled />
                <div className="space-y-3 rounded-[14px] border border-[var(--color-border)] p-4">
                  <p className="text-sm font-medium text-[var(--color-text-primary)]">Delivery method</p>
                  <Radio name="delivery" value="pickup" label="Pickup" description="Collect at Ibadan hub" checked={radio === 'pickup'} onChange={() => setRadio('pickup')} />
                  <Radio name="delivery" value="door" label="Door delivery" description="Delivered to your address" checked={radio === 'door'} onChange={() => setRadio('door')} />
                  <Radio name="delivery" value="later" label="Scheduled (disabled)" disabled />
                </div>
                <Toggle label="Enable notifications" description="Toggle on/off setting" checked={toggle} onChange={setToggle} />
                <Toggle label="Disabled toggle" description="Cannot change" checked={false} onChange={() => {}} disabled />
              </div>
            </Card>
          </div>

          <Card>
            <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Badges & status indicators</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Semantic tones for status communication.</p>
            <div className="mt-4 flex flex-wrap gap-2">
              <Badge tone="neutral">Neutral</Badge>
              <Badge tone="info" dot>Info</Badge>
              <Badge tone="success" dot>Success</Badge>
              <Badge tone="warning" dot>Warning</Badge>
              <Badge tone="danger" dot>Danger</Badge>
              <Badge tone="brand">Brand</Badge>
              <Badge tone="ice">❄ Ice/Frozen</Badge>
            </div>
            <div className="mt-4 flex flex-wrap gap-x-6 gap-y-3">
              <StatusIndicator tone="success" label="In stock" />
              <StatusIndicator tone="warning" label="Low stock" />
              <StatusIndicator tone="danger" label="Out of stock" />
              <StatusIndicator tone="info" label="Out for delivery" />
              <StatusIndicator tone="neutral" label="Inactive" />
            </div>
          </Card>

          <Card>
            <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Alerts & toasts</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Alerts for inline feedback; toasts for transient notifications.</p>
            <div className="mt-4 space-y-3">
              {showAlert && <Alert tone="info" title="Info" onDismiss={() => setShowAlert(false)}>This is an informational message.</Alert>}
              <Alert tone="success" title="Success">Order saved (mock).</Alert>
              <Alert tone="warning" title="Warning">Low stock for Chicken Wings.</Alert>
              <Alert tone="danger" title="Error">Could not load data (mock example).</Alert>
              {!showAlert && <Button variant="secondary" size="sm" onClick={() => setShowAlert(true)}>Show dismissible alert</Button>}
            </div>
            <div className="mt-4 flex flex-wrap gap-2">
              <Button variant="secondary" size="sm" onClick={() => pushToast('info')}>Show info toast</Button>
              <Button variant="secondary" size="sm" onClick={() => pushToast('success')}>Show success toast</Button>
              <Button variant="secondary" size="sm" onClick={() => pushToast('warning')}>Show warning toast</Button>
              <Button variant="secondary" size="sm" onClick={() => pushToast('danger')}>Show danger toast</Button>
            </div>
          </Card>

          <Card>
            <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Tabs</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Keyboard support: Arrow keys, Home/End. Controlled example.</p>
            <div className="mt-4">
              <Tabs
                activeKey={activeTab}
                onChange={setActiveTab}
                tabs={[
                  { key: 'overview', label: 'Overview', content: <p className="text-sm text-[var(--color-text-secondary)]">Overview tab content. Use tabs for related views in the same context.</p> },
                  { key: 'details', label: 'Details', content: <p className="text-sm text-[var(--color-text-secondary)]">Details tab content with mock information.</p> },
                  { key: 'history', label: 'History', content: <p className="text-sm text-[var(--color-text-secondary)]">History tab content.</p> },
                  { key: 'disabled', label: 'Disabled', disabled: true, content: <p>Disabled</p> },
                ]}
              />
            </div>
          </Card>

          <div className="grid gap-8 lg:grid-cols-2">
            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Dialog & dropdown</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Dialog traps focus on open and closes on Escape/backdrop. Dropdown supports keyboard navigation.</p>
              <div className="mt-4 flex flex-wrap gap-3">
                <Button onClick={() => setDialogOpen(true)}>Open dialog</Button>
                <Button variant="secondary" onClick={() => setConfirmOpen(true)}>Open confirm dialog</Button>
                <Dropdown
                  label="Actions"
                  items={[
                    { key: 'view', label: 'View details', onSelect: () => pushToast('info') },
                    { key: 'edit', label: 'Edit', onSelect: () => pushToast('success') },
                    { key: 'disable', label: 'Disable', disabled: true },
                    { key: 'delete', label: 'Delete', tone: 'danger', onSelect: () => setConfirmOpen(true) },
                  ]}
                />
              </div>
              <Dialog
                open={dialogOpen}
                onClose={() => setDialogOpen(false)}
                title="Example dialog"
                description="Use dialogs for focused tasks without leaving the page."
                footer={
                  <>
                    <Button variant="secondary" onClick={() => setDialogOpen(false)}>Cancel</Button>
                    <Button onClick={() => { setDialogOpen(false); pushToast('success'); }}>Save (mock)</Button>
                  </>
                }
              >
                <TextInput label="Name" placeholder="Enter a name" />
              </Dialog>
              <ConfirmDialog
                open={confirmOpen}
                onClose={() => setConfirmOpen(false)}
                onConfirm={() => pushToast('warning')}
                title="Confirm action"
                description="This is a mock confirmation dialog. No real data is affected."
                confirmLabel="Confirm"
                tone="danger"
              />
            </Card>

            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Pagination</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Use for tables/lists. Shows current page and disables bounds.</p>
              <div className="mt-6 space-y-4">
                <Pagination page={page} totalPages={8} onPageChange={setPage} />
                <Pagination page={1} totalPages={1} onPageChange={() => {}} />
              </div>
            </Card>
          </div>

          <Card>
            <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Table</h2>
            <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Responsive wrapper with horizontal scroll on small screens.</p>
            <div className="mt-4">
              <Table>
                <TableHead>
                  <TableRow>
                    <TableHeaderCell>Order</TableHeaderCell>
                    <TableHeaderCell>Customer</TableHeaderCell>
                    <TableHeaderCell>Status</TableHeaderCell>
                    <TableHeaderCell>Total</TableHeaderCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  <TableRow>
                    <TableCell className="font-medium text-[var(--color-text-primary)]">FF-2043</TableCell>
                    <TableCell>Amina O.</TableCell>
                    <TableCell><Badge tone="warning" dot>Processing</Badge></TableCell>
                    <TableCell>{'\u20A6'}13,000</TableCell>
                  </TableRow>
                  <TableRow>
                    <TableCell className="font-medium text-[var(--color-text-primary)]">FF-2041</TableCell>
                    <TableCell>Mrs. Kolade</TableCell>
                    <TableCell><Badge tone="info" dot>Out for delivery</Badge></TableCell>
                    <TableCell>{'\u20A6'}10,400</TableCell>
                  </TableRow>
                  <TableRow>
                    <TableCell className="font-medium text-[var(--color-text-primary)]">FF-2035</TableCell>
                    <TableCell>Tunde A.</TableCell>
                    <TableCell><Badge tone="success" dot>Delivered</Badge></TableCell>
                    <TableCell>{'\u20A6'}7,800</TableCell>
                  </TableRow>
                </TableBody>
              </Table>
            </div>
          </Card>

          <div className="grid gap-8 lg:grid-cols-3">
            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Loading / skeleton</h2>
              <div className="mt-4 space-y-3">
                <Skeleton className="h-4 w-3/4" />
                <Skeleton className="h-4 w-full" />
                <Skeleton className="h-4 w-2/3" />
                <Skeleton className="h-10 w-full rounded-[12px]" />
              </div>
            </Card>
            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Empty state</h2>
              <div className="mt-4">
                <EmptyState
                  icon="🧺"
                  title="No orders yet"
                  description="When orders are placed, they will appear here."
                  action={<Button size="sm">Browse products</Button>}
                />
              </div>
            </Card>
            <Card>
              <h2 className="text-lg font-semibold text-[var(--color-text-primary)]">Card (interactive)</h2>
              <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Cards are surface containers; interactive adds hover elevation.</p>
              <div className="mt-4">
                <Card interactive padding="sm" className="bg-[var(--color-surface-soft)]">
                  <p className="text-sm font-semibold text-[var(--color-text-primary)]">Interactive card</p>
                  <p className="mt-1 text-sm text-[var(--color-text-secondary)]">Hover to see elevation.</p>
                </Card>
              </div>
            </Card>
          </div>
        </main>
      </div>
    </>
  );
}
