import React, { useEffect, useState } from 'react';
import { Routes, Route, Navigate, useLocation } from 'react-router-dom';
import { getToken } from './api.js';
import { ToastProvider } from './components/ui/index.js';
import Login from './pages/Login.jsx';
import Dashboard from './pages/Dashboard.jsx';
import Users from './pages/Users.jsx';
import Transactions from './pages/Transactions.jsx';
import Withdrawals from './pages/Withdrawals.jsx';
import Settings from './pages/Settings.jsx';
import ResultControl from './pages/ResultControl.jsx';
import Payments from './pages/Payments.jsx';
import Sidebar from './components/Sidebar.jsx';
import Header from './components/Header.jsx';

function Shell({ children }) {
  var [sidebarOpen, setSidebarOpen] = useState(false);
  var location = useLocation();

  useEffect(
    function () {
      setSidebarOpen(false);
      window.scrollTo(0, 0);
    },
    [location.pathname]
  );

  return (
    <div className="min-h-screen bg-canvas text-ink">
      <Sidebar open={sidebarOpen} onClose={function () { setSidebarOpen(false); }} />
      <div className="flex min-h-screen flex-col lg:pl-[264px]">
        <Header onMenuClick={function () { setSidebarOpen(true); }} />
        <main className="flex-1">
          <div className="mx-auto w-full max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {children}
          </div>
        </main>
      </div>
    </div>
  );
}

function PrivateRoute({ children }) {
  if (!getToken()) return <Navigate to="/login" replace />;
  return <Shell>{children}</Shell>;
}

export default function App() {
  return (
    <ToastProvider>
      <Routes>
        <Route path="/login" element={<Login />} />
        <Route path="/" element={<PrivateRoute><Dashboard /></PrivateRoute>} />
        <Route path="/users" element={<PrivateRoute><Users /></PrivateRoute>} />
        <Route path="/transactions" element={<PrivateRoute><Transactions /></PrivateRoute>} />
        <Route path="/withdrawals" element={<PrivateRoute><Withdrawals /></PrivateRoute>} />
        <Route path="/settings" element={<PrivateRoute><Settings /></PrivateRoute>} />
        <Route path="/result-control" element={<PrivateRoute><ResultControl /></PrivateRoute>} />
        <Route path="/payments" element={<PrivateRoute><Payments /></PrivateRoute>} />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Routes>
    </ToastProvider>
  );
}
