import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminStaff() {
  return (
    <>
      <Head title="Admin staff" />
      <ManagementPlaceholder
        title="Staff"
        area="People"
        description="A future home for staff accounts and assignments. No staff roles, permissions or accounts are assumed here."
        searchPlaceholder="Search staff name or email"
        filterOptions={[
          { label: 'Active', value: 'active' },
          { label: 'Invited', value: 'invited' },
          { label: 'Inactive', value: 'inactive' },
        ]}
      />
    </>
  );
}
