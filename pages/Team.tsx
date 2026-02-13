import React, { useState } from 'react';
import { useStore } from '../context/Store';
import { Role } from '../types';
import { Mail, Phone, Shield, Plus, Key } from 'lucide-react';

const Team: React.FC = () => {
  const { users, addUser, user } = useStore();
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [newUserData, setNewUserData] = useState({ name: '', email: '', role: 'employee' as Role, password: '' });

  const handleAddUser = (e: React.FormEvent) => {
    e.preventDefault();
    addUser({
      ...newUserData,
      avatar: `https://picsum.photos/seed/${Date.now()}/100/100`,
    });
    setNewUserData({ name: '', email: '', role: 'employee', password: '' });
    setIsModalOpen(false);
  };

  if (user?.role !== 'admin' && user?.role !== 'manager') {
    return <div className="p-6">Access Denied</div>;
  }

  return (
    <div className="p-6">
      <div className="flex justify-between items-center mb-6">
        <h1 className="text-2xl font-bold text-gray-800">Team Management</h1>
        <button
          onClick={() => setIsModalOpen(true)}
          className="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center shadow-md transition-colors"
        >
          <Plus className="w-4 h-4 mr-2" />
          Add Employee
        </button>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {users.map((member) => (
          <div key={member.id} className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 flex flex-col items-center text-center">
             <div className="relative">
               <img src={member.avatar} className="w-20 h-20 rounded-full mb-4 border-4 border-gray-50" alt="" />
               <span className={`absolute bottom-3 right-0 w-5 h-5 rounded-full border-2 border-white ${member.role === 'admin' ? 'bg-red-500' : member.role === 'manager' ? 'bg-yellow-500' : 'bg-blue-500'}`}></span>
             </div>
             <h3 className="font-bold text-lg text-gray-900">{member.name}</h3>
             <span className="text-xs font-medium text-gray-500 uppercase tracking-wide mb-4 flex items-center gap-1">
               <Shield className="w-3 h-3" /> {member.role}
             </span>
             
             <div className="w-full space-y-2 mt-2">
               <div className="flex items-center justify-center text-sm text-gray-600 bg-gray-50 py-2 rounded">
                 <Mail className="w-4 h-4 mr-2 text-gray-400" />
                 {member.email}
               </div>
               <div className="flex items-center justify-center text-sm text-gray-600 bg-gray-50 py-2 rounded">
                 <Phone className="w-4 h-4 mr-2 text-gray-400" />
                 +91 XXXXX XXXXX
               </div>
               {/* Display password only for demonstration/admin convenience */}
               {member.password && (
                 <div className="flex items-center justify-center text-xs text-green-600 bg-green-50 py-1 rounded">
                   <Key className="w-3 h-3 mr-1" />
                   Pass: {member.password}
                 </div>
               )}
             </div>
          </div>
        ))}
      </div>

      {/* Add User Modal */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
          <div className="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
            <h3 className="text-lg font-bold mb-4">Create Employee Login</h3>
            <p className="text-xs text-gray-500 mb-4">Assign ID and Password for your employee here.</p>
            <form onSubmit={handleAddUser} className="space-y-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input 
                  required
                  type="text" 
                  className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none"
                  value={newUserData.name}
                  onChange={(e) => setNewUserData({...newUserData, name: e.target.value})}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Email ID (Login ID)</label>
                <input 
                  required
                  type="email" 
                  className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none"
                  value={newUserData.email}
                  onChange={(e) => setNewUserData({...newUserData, email: e.target.value})}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Assign Password</label>
                <input 
                  required
                  type="text" 
                  className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none"
                  placeholder="Set a password..."
                  value={newUserData.password}
                  onChange={(e) => setNewUserData({...newUserData, password: e.target.value})}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Role</label>
                <select 
                  className="w-full border rounded-lg p-2 focus:ring-2 focus:ring-green-500 outline-none bg-white"
                  value={newUserData.role}
                  onChange={(e) => setNewUserData({...newUserData, role: e.target.value as Role})}
                >
                  <option value="employee">Employee</option>
                  <option value="manager">Manager</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <div className="flex justify-end gap-2 pt-2">
                 <button 
                  type="button"
                  onClick={() => setIsModalOpen(false)}
                  className="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg"
                >
                  Cancel
                </button>
                <button 
                  type="submit"
                  className="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700"
                >
                  Create Account
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};

export default Team;