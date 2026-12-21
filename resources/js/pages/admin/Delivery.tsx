import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminDelivery() {
  return (
    <>
      <Head title="Admin delivery" />
      <ManagementPlaceholder
        title="Delivery"
        area="Operations"
        description="Plan deliveries across Ibadan zones. Delivery zones and fees are not configured in this foundation."
        searchPlaceholder="Search delivery or rider"
        filterOptions={[
          { label: 'Scheduled', value: 'scheduled' },
          { label: 'In transit', value: 'in-transit' },
          { label: 'Delivered', value: 'delivered' },
        ]}
      />
    </>
  );
}
