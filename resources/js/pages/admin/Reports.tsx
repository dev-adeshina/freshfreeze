import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminReports() {
  return (
    <>
      <Head title="Admin reports" />
      <ManagementPlaceholder
        title="Reports"
        area="Finance"
        description="Configure report criteria and preview the form-state placeholders. No reports are generated in this unit."
        pattern="form"
        searchLabel="Report name"
        searchPlaceholder="Search saved report layouts"
        filterOptions={[
          { label: 'Daily', value: 'daily' },
          { label: 'Weekly', value: 'weekly' },
          { label: 'Monthly', value: 'monthly' },
        ]}
      />
    </>
  );
}
