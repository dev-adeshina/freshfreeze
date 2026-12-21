import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminInventory() {
  return (
    <>
      <Head title="Admin inventory" />
      <ManagementPlaceholder
        title="Inventory"
        area="Catalogue"
        description="Review stock levels, receiving records and availability. No stock values are connected in this foundation."
        searchPlaceholder="Search stock records"
        filterOptions={[
          { label: 'In stock', value: 'in-stock' },
          { label: 'Low stock', value: 'low-stock' },
          { label: 'Out of stock', value: 'out-of-stock' },
        ]}
      />
    </>
  );
}
