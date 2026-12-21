import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminCustomers() {
  return (
    <>
      <Head title="Admin customers" />
      <ManagementPlaceholder
        title="Customers"
        area="People"
        description="A future home for customer profiles and order history. No customer records are loaded in this unit."
        searchPlaceholder="Search name, phone or email"
        filterOptions={[
          { label: 'Active', value: 'active' },
          { label: 'Inactive', value: 'inactive' },
        ]}
      />
    </>
  );
}
