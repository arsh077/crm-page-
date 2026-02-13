import React from 'react';
import { useStore } from '../context/Store';
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, Cell, PieChart, Pie, Legend } from 'recharts';
import { Users, FileCheck, FilePlus, TrendingUp } from 'lucide-react';

const Dashboard: React.FC = () => {
  const { leads, user } = useStore();

  // Filter stats based on role
  const relevantLeads = user?.role === 'employee' 
    ? leads.filter(l => l.assignedTo === user.id)
    : leads;

  const stats = {
    total: relevantLeads.length,
    new: relevantLeads.filter(l => l.status === 'new').length,
    assigned: relevantLeads.filter(l => l.status === 'assigned').length,
    converted: relevantLeads.filter(l => l.status === 'converted').length,
  };

  // Chart Data preparation
  const statusData = [
    { name: 'New', value: stats.new, color: '#3b82f6' },
    { name: 'Assigned', value: stats.assigned, color: '#f59e0b' },
    { name: 'Converted', value: stats.converted, color: '#10b981' },
    { name: 'Others', value: relevantLeads.length - (stats.new + stats.assigned + stats.converted), color: '#6b7280' },
  ];

  return (
    <div className="p-6 space-y-6">
      <div className="flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-800">Dashboard</h1>
        <span className="text-sm text-gray-500">Overview for {user?.name}</span>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <StatCard 
          title="Total Leads" 
          value={stats.total} 
          icon={FilePlus} 
          color="bg-blue-500" 
        />
        <StatCard 
          title="Pending / New" 
          value={stats.new} 
          icon={TrendingUp} 
          color="bg-indigo-500" 
        />
        <StatCard 
          title="In Progress" 
          value={stats.assigned} 
          icon={Users} 
          color="bg-amber-500" 
        />
        <StatCard 
          title="Converted" 
          value={stats.converted} 
          icon={FileCheck} 
          color="bg-green-500" 
        />
      </div>

      {/* Charts Section */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-8">
        
        {/* Status Distribution */}
        <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 className="text-lg font-semibold mb-4 text-gray-700">Lead Status Distribution</h2>
          <div className="h-64 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <PieChart>
                <Pie
                  data={statusData}
                  cx="50%"
                  cy="50%"
                  innerRadius={60}
                  outerRadius={80}
                  paddingAngle={5}
                  dataKey="value"
                >
                  {statusData.map((entry, index) => (
                    <Cell key={`cell-${index}`} fill={entry.color} />
                  ))}
                </Pie>
                <Tooltip />
                <Legend />
              </PieChart>
            </ResponsiveContainer>
          </div>
        </div>

        {/* Weekly Activity (Mock) */}
        <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
          <h2 className="text-lg font-semibold mb-4 text-gray-700">Leads Activity</h2>
          <div className="h-64 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart
                data={[
                  { name: 'Mon', leads: 4 },
                  { name: 'Tue', leads: 7 },
                  { name: 'Wed', leads: 5 },
                  { name: 'Thu', leads: 10 },
                  { name: 'Fri', leads: 6 },
                  { name: 'Sat', leads: 3 },
                  { name: 'Sun', leads: 2 },
                ]}
                margin={{ top: 5, right: 30, left: 20, bottom: 5 }}
              >
                <CartesianGrid strokeDasharray="3 3" vertical={false} />
                <XAxis dataKey="name" axisLine={false} tickLine={false} />
                <YAxis axisLine={false} tickLine={false} />
                <Tooltip cursor={{ fill: '#f3f4f6' }} />
                <Bar dataKey="leads" fill="#3b82f6" radius={[4, 4, 0, 0]} barSize={30} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>

      </div>
    </div>
  );
};

const StatCard = ({ title, value, icon: Icon, color }: any) => (
  <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex items-center justify-between transition-transform hover:scale-105">
    <div>
      <p className="text-sm font-medium text-gray-500 mb-1">{title}</p>
      <h3 className="text-3xl font-bold text-gray-800">{value}</h3>
    </div>
    <div className={`p-3 rounded-full ${color} bg-opacity-10`}>
      <Icon className={`w-6 h-6 ${color.replace('bg-', 'text-')}`} />
    </div>
  </div>
);

export default Dashboard;
