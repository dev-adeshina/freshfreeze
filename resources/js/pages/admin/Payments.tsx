import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminPayments() {
  return (
    <>
      <Head title="Admin payments" />
      <ManagementPlaceholder
        title="Payments"
        area="Finance"
        description="Review payment records and verification status. This page does not connect to Paystack, Flutterwave or bank-transfer data."
        searchPlaceholder="Search payment reference"
        filterOptions={[
          { label: 'Pending', value: 'pending' },
          { label: 'Verified', value: 'verified' },
          { label: 'Failed', value: 'failed' },
        ]}
      />
    </>
  );
}
