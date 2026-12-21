import type { ReactNode } from 'react';
import { Alert, Button, Select, TextInput } from '../ui-system';
import {
  AdminDetailPattern,
  AdminFilterBar,
  AdminFormPattern,
  AdminTablePattern,
  type AdminPatternKind,
} from './AdminPatterns';
import AdminLayout from '../../layouts/AdminLayout';

export default function ManagementPlaceholder({
  title,
  description,
  area,
  pattern = 'table',
  searchLabel = 'Search',
  searchPlaceholder = 'Search placeholder records',
  filterOptions = [],
  children,
}: {
  title: string;
  description: string;
  area: string;
  pattern?: AdminPatternKind;
  searchLabel?: string;
  searchPlaceholder?: string;
  filterOptions?: Array<{ label: string; value: string }>;
  children?: ReactNode;
}) {
  const Pattern = pattern === 'form' ? AdminFormPattern : pattern === 'detail' ? AdminDetailPattern : AdminTablePattern;

  return (
    <AdminLayout
      title={title}
      description={description}
      breadcrumbs={[{ label: 'Admin', href: '/admin' }, { label: area }, { label: title }]}
      notice={
        <Alert tone="info">
          Placeholder page. Filters and actions are presentation-only; no records are read or written.
        </Alert>
      }
      actions={<Button size="sm" variant="secondary">New {title.replace(/s$/, '')} (preview)</Button>}
    >
      <AdminFilterBar actions={<><Button size="sm" variant="secondary">Reset</Button><Button size="sm">Apply filters (preview)</Button></>}>
        <TextInput label={searchLabel} placeholder={searchPlaceholder} name={`${title}-search`} disabled />
        {filterOptions.length > 0 && (
          <Select label="Status" name={`${title}-status`} options={filterOptions} placeholder="All statuses" disabled />
        )}
        {children}
      </AdminFilterBar>

      <Pattern
        title={`${title} ${pattern}`}
        description="Switch between loading, empty and error to review the shared admin placeholder states."
        emptyDescription={`${title} will appear here when the ${area.toLowerCase()} domain is connected.`}
      />
    </AdminLayout>
  );
}
