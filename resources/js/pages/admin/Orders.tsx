import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminOrders() {
  return (
    <>
      <Head title="Admin orders" />
      <ManagementPlaceholder
        title="Orders"
        area="Operations"
        description="Inspect customer orders and their progress. This placeholder does not read or update orders."
        searchPlaceholder="Search order number or customer"
        filterOptions={[
          { label: 'New', value: 'new' },
          { label: 'Processing', value: 'processing' },
          { label: 'Delivered', value: 'delivered' },
          { label: 'Cancelled', value: 'cancelled' },
        ]}
      />
    </>
  );
}
