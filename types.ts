export type Role = 'admin' | 'manager' | 'employee';

export type LeadStatus = 'new' | 'assigned' | 'contacted' | 'converted' | 'rejected';

export interface User {
  id: string;
  name: string;
  email: string;
  role: Role;
  avatar?: string;
  password?: string; // For display purposes in this demo
}

export interface Lead {
  id: string;
  // Page 1 (Basic Info)
  name: string;
  phone: string;
  state: string;
  
  // Page 2 (Business Details)
  businessNature?: string;
  businessName?: string;
  address?: string;
  employeeCount?: string;
  city?: string;
  railwayStation?: string;
  pincode?: string;
  landmark?: string;
  source?: string; // How did you hear about us
  turnoverPlan?: string; // Selected plan

  status: LeadStatus;
  assignedTo?: string; // User ID
  assignedBy?: string; // User ID
  createdAt: string; // ISO Date string
  notes?: string;
}

export interface AuthState {
  user: User | null;
  isAuthenticated: boolean;
}

export interface DashboardStats {
  total: number;
  new: number;
  assigned: number;
  converted: number;
}