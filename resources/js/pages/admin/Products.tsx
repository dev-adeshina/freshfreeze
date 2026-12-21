import { Head } from '@inertiajs/react';
import ManagementPlaceholder from '../../components/admin/ManagementPlaceholder';

export default function AdminProducts() {
  return (
    <>
      <Head title="Admin products" />
      <ManagementPlaceholder
        title="Products"
        area="Catalogue"
        description="Manage the catalogue of proteins, cuts and packaging options. This page is a shell for the future product-management domain."
        searchPlaceholder="Search products, cuts or categories"
        filterOptions={[
          { label: 'Available', value: 'available' },
          { label: 'Unavailable', value: 'unavailable' },
          { label: 'Draft', value: 'draft' },
        ]}
      />
    </>
  );
}
