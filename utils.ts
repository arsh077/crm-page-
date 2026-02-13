import { Lead, User } from './types';

export const formatDate = (dateString: string): string => {
  return new Date(dateString).toLocaleDateString('en-IN', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
};

export const downloadCSV = (leads: Lead[], users: User[]) => {
  // Updated headers to match FSSAI form fields
  const headers = [
    'ID', 'Name', 'Phone', 'State', 'Status', 'Assigned To', 'Date', 
    'Business Name', 'Business Nature', 'Address', 'Pincode', 'City', 
    'Employees', 'Turnover Plan', 'Source', 'Notes'
  ];
  
  const rows = leads.map(lead => {
    const assignedUser = users.find(u => u.id === lead.assignedTo);
    return [
      lead.id,
      `"${lead.name}"`,
      lead.phone,
      lead.state,
      lead.status,
      assignedUser ? `"${assignedUser.name}"` : 'Unassigned',
      lead.createdAt,
      `"${lead.businessName || ''}"`,
      `"${lead.businessNature || ''}"`,
      `"${lead.address || ''}"`,
      `"${lead.pincode || ''}"`,
      `"${lead.city || ''}"`,
      `"${lead.employeeCount || ''}"`,
      `"${lead.turnoverPlan || ''}"`,
      `"${lead.source || ''}"`,
      `"${lead.notes || ''}"`
    ].join(',');
  });

  const csvContent = [headers.join(','), ...rows].join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.setAttribute('href', url);
  link.setAttribute('download', `fssai_leads_archive_${new Date().toISOString().slice(0, 10)}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};

export const downloadHTML = (leads: Lead[], users: User[]) => {
  const escapeHtml = (value: string) => {
    return value
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  };

  const formatValue = (value: string | undefined | null) => {
    if (!value) return '';
    return escapeHtml(String(value));
  };

  const userRows = users
    .map(user => {
      return `
        <tr>
          <td>${formatValue(user.id)}</td>
          <td>${formatValue(user.name)}</td>
          <td>${formatValue(user.email)}</td>
          <td>${formatValue(user.role)}</td>
        </tr>
      `;
    })
    .join('');

  const leadRows = leads
    .map(lead => {
      const assignedUser = users.find(u => u.id === lead.assignedTo);
      return `
        <tr>
          <td>${formatValue(lead.id)}</td>
          <td>${formatValue(lead.name)}</td>
          <td>${formatValue(lead.phone)}</td>
          <td>${formatValue(lead.state)}</td>
          <td>${formatValue(lead.status)}</td>
          <td>${formatValue(assignedUser?.name || 'Unassigned')}</td>
          <td>${formatValue(formatDate(lead.createdAt))}</td>
          <td>${formatValue(lead.businessName)}</td>
          <td>${formatValue(lead.businessNature)}</td>
          <td>${formatValue(lead.address)}</td>
          <td>${formatValue(lead.pincode)}</td>
          <td>${formatValue(lead.city)}</td>
          <td>${formatValue(lead.employeeCount)}</td>
          <td>${formatValue(lead.turnoverPlan)}</td>
          <td>${formatValue(lead.source)}</td>
          <td>${formatValue(lead.notes)}</td>
        </tr>
      `;
    })
    .join('');

  const htmlContent = `<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FSSAI CRM Export</title>
    <style>
      body { font-family: Arial, sans-serif; color: #111827; margin: 24px; }
      h1 { font-size: 24px; margin-bottom: 4px; }
      h2 { font-size: 18px; margin-top: 24px; }
      p { color: #6b7280; margin: 4px 0 16px; }
      table { width: 100%; border-collapse: collapse; margin-top: 8px; }
      th, td { border: 1px solid #e5e7eb; padding: 8px; font-size: 12px; text-align: left; }
      th { background: #f9fafb; }
      tbody tr:nth-child(even) { background: #f8fafc; }
    </style>
  </head>
  <body>
    <h1>FSSAI CRM Export</h1>
    <p>Generated on ${formatValue(new Date().toLocaleString('en-IN'))}</p>

    <h2>Users</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
        </tr>
      </thead>
      <tbody>
        ${userRows || '<tr><td colspan="4">No users available</td></tr>'}
      </tbody>
    </table>

    <h2>Leads</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Phone</th>
          <th>State</th>
          <th>Status</th>
          <th>Assigned To</th>
          <th>Date</th>
          <th>Business Name</th>
          <th>Business Nature</th>
          <th>Address</th>
          <th>Pincode</th>
          <th>City</th>
          <th>Employees</th>
          <th>Turnover Plan</th>
          <th>Source</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        ${leadRows || '<tr><td colspan="16">No leads available</td></tr>'}
      </tbody>
    </table>
  </body>
</html>`;

  const blob = new Blob([htmlContent], { type: 'text/html;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.setAttribute('href', url);
  link.setAttribute('download', `fssai_crm_export_${new Date().toISOString().slice(0, 10)}.html`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
};
