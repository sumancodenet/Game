import React from 'react';
import { Routes, Route, Navigate, useLocation } from 'react-router-dom';
import { getToken } from './api.js';
import Login from './pages/Login.jsx';
import Register from './pages/Register.jsx';
import Home from './pages/Home.jsx';
import Game from './pages/Game.jsx';
import Wallet from './pages/Wallet.jsx';
import History from './pages/History.jsx';
import Leaderboard from './pages/Leaderboard.jsx';
import Chat from './pages/Chat.jsx';
import BottomNav from './components/BottomNav.jsx';
import { ToastContainer } from 'react-toastify';
import 'react-toastify/dist/ReactToastify.css';

function PrivateRoute(props) {
  if (!getToken()) return <Navigate to="/login" />;
  return props.children;
}

export default function App() {
  const authed = !!getToken();
  const location = useLocation();
  return (
    <div className="min-h-screen flex justify-center bg-[#F4F2FC] sm:bg-gradient-to-br sm:from-[#5c4d9c] sm:to-[#6f5fb0]">
      <div className="w-full max-w-[400px] min-h-screen bg-[#F4F2FC] relative sm:shadow-[0_0_60px_rgba(0,0,0,0.35)] overflow-hidden">
        <div key={location.pathname} className="page-enter min-h-screen">
          <Routes>
            <Route path="/login" element={<Login />} />
            <Route path="/register" element={<Register />} />
            <Route path="/" element={<PrivateRoute><Home /></PrivateRoute>} />
            <Route path="/game" element={<PrivateRoute><Game /></PrivateRoute>} />
            <Route path="/wallet" element={<PrivateRoute><Wallet /></PrivateRoute>} />
            <Route path="/history" element={<PrivateRoute><History /></PrivateRoute>} />
            <Route path="/leaderboard" element={<PrivateRoute><Leaderboard /></PrivateRoute>} />
            <Route path="/chat" element={<PrivateRoute><Chat /></PrivateRoute>} />
            <Route path="*" element={<Navigate to="/" />} />
          </Routes>
        </div>
        {authed ? <BottomNav /> : null}
        <ToastContainer position="top-center" autoClose={2500} newestOnTop hideProgressBar closeOnClick pauseOnHover theme="light" style={{ maxWidth: '380px' }} />
      </div>
    </div>
  );
}
