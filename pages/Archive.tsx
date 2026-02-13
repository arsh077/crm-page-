import React from 'react';
import { useStore } from '../context/Store';
import { downloadCSV, downloadHTML } from '../utils';
import { Download, Trash, AlertTriangle } from 'lucide-react';

const Archive: React.FC = () => {
  const { leads, users, archiveOldLeads, user } = useStore();

  if (user?.role !== 'admin') return <div className="p-6">Access Denied</div>;

  const handleArchive = () => {
    if (confirm('This will download all current leads as CSV and then PERMANENTLY DELETE leads older than 3 months from the dashboard. Are you sure?')) {
      downloadCSV(leads, users);
      archiveOldLeads();
    }
  };

  return (
    <div className="p-6 max-w-4xl">
      <h1 className="text-2xl font-bold text-gray-800 mb-6">Data Archiving & Reports</h1>
      
      <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
        <div className="flex items-start gap-4">
          <div className="p-3 bg-blue-100 text-blue-600 rounded-full">
            <Download className="w-6 h-6" />
          </div>
          <div className="flex-1">
            <h3 className="text-lg font-bold text-gray-800 mb-2">Monthly CSV Archive</h3>
            <p className="text-gray-600 mb-4">
              Download all lead data to a CSV file compatible with Excel. 
              This is useful for monthly reporting and backup purposes.
            </p>
            <div className="flex flex-wrap gap-3">
              <button 
                onClick={() => downloadCSV(leads, users)}
                className="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg flex items-center transition-colors"
              >
                <Download className="w-4 h-4 mr-2" />
                Download CSV Only
              </button>
              <button 
                onClick={() => downloadHTML(leads, users)}
                className="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center transition-colors"
              >
                <Download className="w-4 h-4 mr-2" />
                Download HTML Report
              </button>
            </div>
          </div>
        </div>
      </div>

      <div className="mt-8 bg-red-50 rounded-xl border border-red-100 p-8">
        <div className="flex items-start gap-4">
          <div className="p-3 bg-red-100 text-red-600 rounded-full">
            <AlertTriangle className="w-6 h-6" />
          </div>
          <div className="flex-1">
            <h3 className="text-lg font-bold text-gray-900 mb-2">Archive & Cleanup Old Data</h3>
            <p className="text-gray-700 mb-4">
              This action will perform two steps:
              <ol className="list-decimal ml-5 mt-2 space-y-1">
                <li>Download a full backup CSV of all current leads.</li>
                <li><strong>Delete</strong> leads older than 3 months from the portal to keep it fast.</li>
              </ol>
            </p>
            <div className="flex items-center gap-2 mt-4 p-3 bg-white bg-opacity-50 rounded border border-red-200 text-sm text-red-800">
               <AlertTriangle className="w-4 h-4" />
               Warning: Deleted data cannot be recovered from the portal. Ensure the CSV downloads successfully.
            </div>
            <button 
              onClick={handleArchive}
              className="mt-4 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex items-center shadow-sm transition-colors"
            >
              <Trash className="w-4 h-4 mr-2" />
              Archive & Delete Old Data
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Archive;
