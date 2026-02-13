import React, { createContext, useContext, useState, useEffect } from 'react';
import { Lead, User, LeadStatus } from '../types';

// Mock Data
const MOCK_USERS: User[] = [
  { id: 'u1', name: 'Admin User', email: 'admin@fssai.com', role: 'admin', avatar: 'https://picsum.photos/id/1005/100/100', password: '123' },
  { id: 'u2', name: 'Rahul Manager', email: 'manager@fssai.com', role: 'manager', avatar: 'https://picsum.photos/id/1012/100/100', password: '123' },
  { id: 'u3', name: 'Amit Employee', email: 'amit@fssai.com', role: 'employee', avatar: 'https://picsum.photos/id/1025/100/100', password: '123' },
  { id: 'u4', name: 'Priya Employee', email: 'priya@fssai.com', role: 'employee', avatar: 'https://picsum.photos/id/1027/100/100', password: '123' },
];

const MOCK_LEADS: Lead[] = [
  { 
    id: 'l1', name: 'Ramesh Gupta', phone: '9876543210', state: 'Delhi', status: 'new', createdAt: '2023-10-01T10:00:00Z',
    businessName: 'Ramesh Traders', businessNature: 'Retail', turnoverPlan: 'Basic (1 Year) - < 12 Lakh', pincode: '110001'
  },
  { 
    id: 'l2', name: 'Suresh Patil', phone: '9123456789', state: 'Maharashtra', status: 'assigned', assignedTo: 'u3', assignedBy: 'u1', createdAt: '2023-10-02T14:30:00Z',
    businessName: 'Mumbai Spices', businessNature: 'Manufacturer', turnoverPlan: 'State - 12 Lakhs to 20 Crores', pincode: '400001'
  },
  { 
    id: 'l3', name: 'Amit Roy', phone: '8899776655', state: 'West Bengal', status: 'converted', assignedTo: 'u4', assignedBy: 'u2', createdAt: '2023-09-15T09:00:00Z',
    businessName: 'Kolkata Sweets', businessNature: 'Restaurant', turnoverPlan: 'Basic (5 Years) - < 12 Lakh', pincode: '700001'
  },
  { 
    id: 'l4', name: 'Velu Naik', phone: '7766554433', state: 'Tamil Nadu', status: 'contacted', assignedTo: 'u3', assignedBy: 'u2', createdAt: '2023-10-05T11:20:00Z',
    businessName: 'Chennai Bakes', businessNature: 'Retail', turnoverPlan: 'Basic (3 Years) - < 12 Lakh', pincode: '600001'
  },
  { 
    id: 'l5', name: 'Harpreet Singh', phone: '9988776655', state: 'Punjab', status: 'new', createdAt: '2023-10-06T16:45:00Z',
    businessName: 'Punjab Dairy', businessNature: 'Dairy', turnoverPlan: 'Central - > 20 Crores', pincode: '141001'
  },
];

interface AppContextType {
  user: User | null;
  users: User[];
  leads: Lead[];
  login: (email: string, password: string) => void;
  logout: () => void;
  addLead: (lead: Omit<Lead, 'id' | 'createdAt' | 'status'>) => void;
  updateLeadStatus: (leadId: string, status: LeadStatus) => void;
  assignLead: (leadId: string, userId: string) => void;
  addUser: (user: Omit<User, 'id'>) => void;
  archiveOldLeads: () => void;
}

const AppContext = createContext<AppContextType | undefined>(undefined);

export const AppProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(null);
  const [leads, setLeads] = useState<Lead[]>(MOCK_LEADS);
  const [users, setUsers] = useState<User[]>(MOCK_USERS);

  // Load from local storage on mount (simulated persistence)
  useEffect(() => {
    const storedUser = localStorage.getItem('fssai_user');
    if (storedUser) setUser(JSON.parse(storedUser));
  }, []);

  const login = (email: string, password: string) => {
    const foundUser = users.find(u => u.email === email);
    
    // Check if user exists and password matches
    // Note: For existing mock users without passwords, we'll accept '123' or null for backward compatibility in this demo
    if (foundUser && (foundUser.password === password || (!foundUser.password && password === '123'))) {
      setUser(foundUser);
      localStorage.setItem('fssai_user', JSON.stringify(foundUser));
    } else {
      alert('Invalid credentials. Please check your email and password.\n\nDefault Demo Password: 123');
    }
  };

  const logout = () => {
    setUser(null);
    localStorage.removeItem('fssai_user');
  };

  const addLead = (newLeadData: Omit<Lead, 'id' | 'createdAt' | 'status'>) => {
    const newLead: Lead = {
      ...newLeadData,
      id: `l${Date.now()}`,
      status: 'new',
      createdAt: new Date().toISOString(),
    };
    setLeads([newLead, ...leads]);
  };

  const updateLeadStatus = (leadId: string, status: LeadStatus) => {
    setLeads(leads.map(l => l.id === leadId ? { ...l, status } : l));
  };

  const assignLead = (leadId: string, userId: string) => {
    if (!user) return;
    setLeads(leads.map(l => l.id === leadId ? { 
      ...l, 
      assignedTo: userId, 
      assignedBy: user.id,
      status: 'assigned' 
    } : l));
  };

  const addUser = (newUser: Omit<User, 'id'>) => {
    const u: User = { ...newUser, id: `u${Date.now()}` };
    setUsers([...users, u]);
  };

  const archiveOldLeads = () => {
    // Logic to clear old leads older than 3 MONTHS
    const threeMonthsAgo = new Date();
    threeMonthsAgo.setMonth(threeMonthsAgo.getMonth() - 3);
    
    setLeads(leads.filter(l => new Date(l.createdAt) > threeMonthsAgo));
  };

  return (
    <AppContext.Provider value={{ 
      user, users, leads, 
      login, logout, 
      addLead, updateLeadStatus, assignLead, addUser, archiveOldLeads 
    }}>
      {children}
    </AppContext.Provider>
  );
};

export const useStore = () => {
  const context = useContext(AppContext);
  if (!context) throw new Error('useStore must be used within AppProvider');
  return context;
};