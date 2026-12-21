import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminFulfilment() {
  return (
    <>
      <Head title="Admin fulfilment" />
      <ManagementPlaceholder
        title="Fulfilment"
        area="Operations"
        description="Review picking, weighing, packing and dispatch details. The detail pattern below previews the intended record layout."
        pattern="detail"
        searchLabel="Find order"
        searchPlaceholder="Search fulfilment reference"
        filterOptions={[
          { label: 'To pick', value: 'to-pick' },
          { label: 'Ready to dispatch', value: 'ready' },
          { label: 'Dispatched', value: 'dispatched' },
        ]}
      />
    </>
  );
}
