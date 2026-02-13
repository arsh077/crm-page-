import React, { useState } from 'react';
import { useStore } from '../context/Store';
import { Lead, LeadStatus } from '../types';
import { formatDate } from '../utils';
import { Search, Filter, UserPlus, Phone, Eye, Building, MapPin, ClipboardList, Briefcase } from 'lucide-react';

const Leads: React.FC = () => {
  const { leads, users, user, assignLead, updateLeadStatus, addLead } = useStore();
  const [searchTerm, setSearchTerm] = useState('');
  const [statusFilter, setStatusFilter] = useState<string>('all');
  const [isAssignModalOpen, setIsAssignModalOpen] = useState(false);
  const [selectedLeadId, setSelectedLeadId] = useState<string | null>(null);
  
  // View Details Modal State
  const [viewLead, setViewLead] = useState<Lead | null>(null);

  // New Lead Modal State
  const [isNewLeadModalOpen, setIsNewLeadModalOpen] = useState(false);
  const [newLeadData, setNewLeadData] = useState<Partial<Lead>>({ 
    name: '', phone: '', state: '', 
    businessName: '', businessNature: '', turnoverPlan: ''
  });

  // Permissions
  const canAssign = user?.role === 'admin' || user?.role === 'manager';
  const isEmployee = user?.role === 'employee';

  // Filter Logic
  const filteredLeads = leads.filter(lead => {
    // Role filter
    if (isEmployee && lead.assignedTo !== user.id) return false;

    // Search filter
    const matchesSearch = 
      lead.name.toLowerCase().includes(searchTerm.toLowerCase()) || 
      lead.phone.includes(searchTerm) ||
      (lead.businessName && lead.businessName.toLowerCase().includes(searchTerm.toLowerCase())) ||
      lead.state.toLowerCase().includes(searchTerm.toLowerCase());
    
    // Status filter
    const matchesStatus = statusFilter === 'all' || lead.status === statusFilter;

    return matchesSearch && matchesStatus;
  });

  const handleAssignClick = (leadId: string) => {
    setSelectedLeadId(leadId);
    setIsAssignModalOpen(true);
  };

  const confirmAssignment = (userId: string) => {
    if (selectedLeadId) {
      assignLead(selectedLeadId, userId);
      setIsAssignModalOpen(false);
      setSelectedLeadId(null);
    }
  };

  const handleCreateLead = (e: React.FormEvent) => {
    e.preventDefault();
    if (newLeadData.name && newLeadData.phone && newLeadData.state) {
      addLead({ 
        name: newLeadData.name,
        phone: newLeadData.phone,
        state: newLeadData.state,
        businessName: newLeadData.businessName,
        businessNature: newLeadData.businessNature,
        turnoverPlan: newLeadData.turnoverPlan,
        notes: '' 
      });
      setNewLeadData({ name: '', phone: '', state: '', businessName: '', businessNature: '', turnoverPlan: '' });
      setIsNewLeadModalOpen(false);
    }
  };

  return (
    <div className="p-6">
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <h1 className="text-2xl font-bold text-gray-800">Leads Management</h1>
        <button 
          onClick={() => setIsNewLeadModalOpen(true)}
          className="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center shadow-md transition-colors"
        >
          <UserPlus className="w-4 h-4 mr-2" />
          Add New Lead
        </button>
      </div>

      {/* Filters Bar */}
      <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex flex-col md:flex-row gap-4 items-center">
        <div className="relative flex-1 w-full">
          <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-5 h-5" />
          <input
            type="text"
            placeholder="Search by name, business, phone, or state..."
            className="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
          />
        </div>
        <div className="relative w-full md:w-48">
          <Filter className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 w-4 h-4" />
          <select
            className="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 appearance-none bg-white"
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
          >
            <option value="all">All Status</option>
            <option value="new">New</option>
            <option value="assigned">Assigned</option>
            <option value="contacted">Contacted</option>
            <option value="converted">Converted</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>
      </div>

      {/* Leads Table */}
      <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="bg-gray-50 border-b border-gray-100 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                <th className="px-6 py-4">Lead Name</th>
                <th className="px-6 py-4">Business</th>
                <th className="px-6 py-4">State</th>
                <th className="px-6 py-4">Status</th>
                <th className="px-6 py-4">Assigned To</th>
                <th className="px-6 py-4">Date</th>
                <th className="px-6 py-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {filteredLeads.map((lead) => {
                const assignedUser = users.find(u => u.id === lead.assignedTo);
                
                return (
                  <tr key={lead.id} className="hover:bg-gray-50 transition-colors">
                    <td className="px-6 py-4">
                      <div className="font-medium text-gray-900">{lead.name}</div>
                      <div className="flex items-center text-xs text-gray-500 mt-1">
                        <Phone className="w-3 h-3 mr-1" />
                        {lead.phone}
                      </div>
                    </td>
                    <td className="px-6 py-4">
                      <div className="text-sm text-gray-800 font-medium">{lead.businessName || 'N/A'}</div>
                      <div className="text-xs text-gray-500">{lead.businessNature}</div>
                    </td>
                    <td className="px-6 py-4 text-gray-600 text-sm">{lead.state}</td>
                    <td className="px-6 py-4">
                      <StatusBadge status={lead.status} />
                    </td>
                    <td className="px-6 py-4">
                      {assignedUser ? (
                        <div className="flex items-center">
                          <img 
                            src={assignedUser.avatar} 
                            alt="" 
                            className="w-6 h-6 rounded-full mr-2"
                          />
                          <span className="text-sm text-gray-700">{assignedUser.name}</span>
                        </div>
                      ) : (
                        <span className="text-xs text-gray-400 italic">Unassigned</span>
                      )}
                    </td>
                    <td className="px-6 py-4 text-sm text-gray-500">{formatDate(lead.createdAt)}</td>
                    <td className="px-6 py-4 text-right">
                      <div className="flex items-center justify-end space-x-2">
                        <button
                          onClick={() => setViewLead(lead)}
                          className="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded hover:bg-gray-200 flex items-center"
                        >
                          <Eye className="w-3 h-3 mr-1" /> View
                        </button>
                        {canAssign && (
                          <button
                            onClick={() => handleAssignClick(lead.id)}
                            className="text-xs bg-indigo-50 text-indigo-600 px-2 py-1 rounded hover:bg-indigo-100"
                          >
                            Assign
                          </button>
                        )}
                        {isEmployee && (
                           <select 
                             className="text-xs border rounded p-1 bg-white"
                             value={lead.status}
                             onChange={(e) => updateLeadStatus(lead.id, e.target.value as LeadStatus)}
                           >
                             <option value="new">New</option>
                             <option value="contacted">Contacted</option>
                             <option value="converted">Converted</option>
                             <option value="rejected">Rejected</option>
                           </select>
                        )}
                      </div>
                    </td>
                  </tr>
                );
              })}
              {filteredLeads.length === 0 && (
                 <tr>
                    <td colSpan={7} className="px-6 py-8 text-center text-gray-500">
                       No leads found matching your criteria.
                    </td>
                 </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* View Details Modal */}
      {viewLead && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
          <div className="bg-white rounded-xl shadow-xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div className="p-6 bg-gray-50 border-b border-gray-100 flex justify-between items-center">
              <div>
                <h3 className="text-xl font-bold text-gray-800">Application Details</h3>
                <p className="text-sm text-gray-500">Lead ID: {viewLead.id}</p>
              </div>
              <button onClick={() => setViewLead(null)} className="text-gray-400 hover:text-gray-600">
                <span className="text-2xl">&times;</span>
              </button>
            </div>
            
            <div className="p-6 overflow-y-auto">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                {/* Contact Info */}
                <div className="space-y-4">
                  <h4 className="font-semibold text-gray-700 flex items-center border-b pb-2">
                    <UserPlus className="w-4 h-4 mr-2" /> Contact Information
                  </h4>
                  <div className="grid grid-cols-2 gap-2 text-sm">
                    <span className="text-gray-500">Name:</span>
                    <span className="font-medium">{viewLead.name}</span>
                    <span className="text-gray-500">Phone:</span>
                    <span className="font-medium">{viewLead.phone}</span>
                    <span className="text-gray-500">State:</span>
                    <span className="font-medium">{viewLead.state}</span>
                  </div>
                </div>

                {/* Business Info */}
                <div className="space-y-4">
                  <h4 className="font-semibold text-gray-700 flex items-center border-b pb-2">
                    <Building className="w-4 h-4 mr-2" /> Business Details
                  </h4>
                  <div className="grid grid-cols-2 gap-2 text-sm">
                    <span className="text-gray-500">Name:</span>
                    <span className="font-medium">{viewLead.businessName || '-'}</span>
                    <span className="text-gray-500">Nature:</span>
                    <span className="font-medium">{viewLead.businessNature || '-'}</span>
                    <span className="text-gray-500">Employees:</span>
                    <span className="font-medium">{viewLead.employeeCount || '-'}</span>
                  </div>
                </div>

                {/* Location Info */}
                <div className="space-y-4 md:col-span-2">
                  <h4 className="font-semibold text-gray-700 flex items-center border-b pb-2">
                    <MapPin className="w-4 h-4 mr-2" /> Location & Address
                  </h4>
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    <div className="flex justify-between md:justify-start gap-2">
                      <span className="text-gray-500 w-24">Address:</span>
                      <span className="font-medium">{viewLead.address || '-'}</span>
                    </div>
                    <div className="flex justify-between md:justify-start gap-2">
                      <span className="text-gray-500 w-24">City/Village:</span>
                      <span className="font-medium">{viewLead.city || '-'}</span>
                    </div>
                    <div className="flex justify-between md:justify-start gap-2">
                      <span className="text-gray-500 w-24">Pincode:</span>
                      <span className="font-medium">{viewLead.pincode || '-'}</span>
                    </div>
                    <div className="flex justify-between md:justify-start gap-2">
                      <span className="text-gray-500 w-24">Landmark:</span>
                      <span className="font-medium">{viewLead.landmark || '-'}</span>
                    </div>
                  </div>
                </div>

                {/* License Plan */}
                <div className="space-y-4 md:col-span-2">
                  <h4 className="font-semibold text-gray-700 flex items-center border-b pb-2">
                    <ClipboardList className="w-4 h-4 mr-2" /> License Plan Selection
                  </h4>
                  <div className="bg-blue-50 p-3 rounded-lg border border-blue-100">
                    <p className="text-sm text-blue-800 font-medium">
                      {viewLead.turnoverPlan || 'No plan selected'}
                    </p>
                  </div>
                  <div className="grid grid-cols-2 gap-2 text-sm mt-2">
                     <span className="text-gray-500">Source:</span>
                     <span className="font-medium">{viewLead.source || 'Website'}</span>
                  </div>
                </div>

              </div>
            </div>

            <div className="p-4 bg-gray-50 border-t flex justify-end">
              <button 
                onClick={() => setViewLead(null)}
                className="bg-gray-800 text-white px-4 py-2 rounded-lg hover:bg-gray-900"
              >
                Close
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Assign Modal */}
      {isAssignModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
          <div className="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
            <h3 className="text-lg font-bold mb-4">Assign Lead to Employee</h3>
            <div className="space-y-2 max-h-60 overflow-y-auto">
              {users.filter(u => u.role !== 'admin').map(employee => (
                <button
                  key={employee.id}
                  onClick={() => confirmAssignment(employee.id)}
                  className="w-full flex items-center p-3 hover:bg-gray-50 rounded-lg border border-transparent hover:border-gray-200 transition-colors text-left"
                >
                  <img src={employee.avatar} className="w-8 h-8 rounded-full mr-3" alt="" />
                  <div>
                    <p className="font-medium text-gray-800">{employee.name}</p>
                    <p className="text-xs text-gray-500">{employee.role}</p>
                  </div>
                </button>
              ))}
            </div>
            <div className="mt-4 flex justify-end">
              <button 
                onClick={() => setIsAssignModalOpen(false)}
                className="text-gray-500 hover:text-gray-700 font-medium px-4 py-2"
              >
                Cancel
              </button>
            </div>
          </div>
        </div>
      )}

      {/* New Lead Modal */}
      {isNewLeadModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
          <div className="bg-white rounded-xl shadow-xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
            <h3 className="text-lg font-bold mb-4">Add New Lead (Manual Entry)</h3>
            <form onSubmit={handleCreateLead} className="space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <div className="col-span-2">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                  <input 
                    required
                    type="text" 
                    className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none"
                    value={newLeadData.name}
                    onChange={(e) => setNewLeadData({...newLeadData, name: e.target.value})}
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
                  <input 
                    required
                    type="text" 
                    className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none"
                    value={newLeadData.phone}
                    onChange={(e) => setNewLeadData({...newLeadData, phone: e.target.value})}
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">State *</label>
                  <input 
                    required
                    type="text" 
                    className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none"
                    value={newLeadData.state}
                    onChange={(e) => setNewLeadData({...newLeadData, state: e.target.value})}
                  />
                </div>
                <div className="col-span-2">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
                  <input 
                    type="text" 
                    className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none"
                    value={newLeadData.businessName}
                    onChange={(e) => setNewLeadData({...newLeadData, businessName: e.target.value})}
                  />
                </div>
                <div>
                   <label className="block text-sm font-medium text-gray-700 mb-1">Business Nature</label>
                   <input 
                    type="text" 
                    className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none"
                    value={newLeadData.businessNature}
                    onChange={(e) => setNewLeadData({...newLeadData, businessNature: e.target.value})}
                  />
                </div>
                <div className="col-span-2">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Selected Plan</label>
                  <select 
                     className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-blue-500 outline-none bg-white"
                     value={newLeadData.turnoverPlan}
                     onChange={(e) => setNewLeadData({...newLeadData, turnoverPlan: e.target.value})}
                  >
                    <option value="">-- Select Plan --</option>
                    <option value="Basic (1 Year) - < 12 Lakh">Basic (1 Year) - Less than 12 Lakh</option>
                    <option value="Basic (3 Years) - < 12 Lakh">Basic (3 Years) - Less than 12 Lakh</option>
                    <option value="Basic (5 Years) - < 12 Lakh">Basic (5 Years) - Less than 12 Lakh</option>
                    <option value="State - 12L to 20Cr">State - 12 Lakhs to 20 Crores</option>
                    <option value="Central - > 20Cr">Central - Above 20 Crores</option>
                  </select>
                </div>
              </div>
              
              <div className="flex justify-end gap-2 pt-4 border-t mt-2">
                 <button 
                  type="button"
                  onClick={() => setIsNewLeadModalOpen(false)}
                  className="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg"
                >
                  Cancel
                </button>
                <button 
                  type="submit"
                  className="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700"
                >
                  Save Lead
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

    </div>
  );
};

const StatusBadge = ({ status }: { status: LeadStatus }) => {
  const styles = {
    new: 'bg-blue-100 text-blue-700',
    assigned: 'bg-yellow-100 text-yellow-700',
    contacted: 'bg-purple-100 text-purple-700',
    converted: 'bg-green-100 text-green-700',
    rejected: 'bg-red-100 text-red-700',
  };

  return (
    <span className={`px-2.5 py-0.5 rounded-full text-xs font-medium ${styles[status]}`}>
      {status.charAt(0).toUpperCase() + status.slice(1)}
    </span>
  );
};

export default Leads;