import React, { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { request, setToken } from '../api.js';
import { Sparkles } from 'lucide-react';
import { toast } from 'react-toastify';

export default function Login() {
  const nav = useNavigate();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);

  function submit(e) {
    e.preventDefault();
    setLoading(true);
    request('/api/user/auth/login', { method: 'POST', body: { email: email, password: password } })
      .then(function (d) {
        if (d.success) { setToken(d.token); localStorage.setItem('user', JSON.stringify(d.user)); nav('/'); }
        else toast.error(d.message || 'Login failed');
      }).catch(function () { toast.error('Network error'); })
      .finally(function () { setLoading(false); });
  }

  return (
    <div className="min-h-screen flex flex-col justify-center px-[24px] py-[32px]">
      <div className="text-center mb-[28px]">
        <div className="w-[76px] h-[76px] mx-auto mb-[14px] rounded-[22px] bg-gradient-to-br from-[#7964F5] to-[#B99AF5] flex items-center justify-center shadow-[0_10px_30px_rgba(121,100,245,0.35)]">
          <Sparkles size={36} className="text-white" />
        </div>
        <h1 className="text-[24px] font-extrabold text-[#2F2A45] leading-tight">Color Prediction</h1>
        <p className="text-[13px] text-[#8d7baf] mt-[6px]">Play · Win · Earn</p>
      </div>

      <div className="bg-white rounded-[20px] p-[24px] shadow-[0_8px_30px_rgba(121,100,245,0.08)]">
        <h2 className="text-[17px] font-bold text-[#2F2A45] text-center mb-[20px]">Welcome Back</h2>
        <form onSubmit={submit} className="space-y-[16px]">
          <div>
            <label className="block text-[12px] font-semibold text-[#8d7baf] mb-[8px]">Email / Username</label>
            <input
              className="w-full h-[48px] rounded-[14px] bg-[#F4F2FC] border border-[#E6E0F8] px-[16px] text-[14px] text-[#2F2A45] placeholder:text-[#B0A8C4] outline-none focus:border-[#7964F5] focus:bg-white transition"
              placeholder="Enter email"
              value={email}
              onChange={function (e) { setEmail(e.target.value); }}
            />
          </div>
          <div>
            <label className="block text-[12px] font-semibold text-[#8d7baf] mb-[8px]">Password</label>
            <input
              className="w-full h-[48px] rounded-[14px] bg-[#F4F2FC] border border-[#E6E0F8] px-[16px] text-[14px] text-[#2F2A45] placeholder:text-[#B0A8C4] outline-none focus:border-[#7964F5] focus:bg-white transition"
              type="password"
              placeholder="Enter password"
              value={password}
              onChange={function (e) { setPassword(e.target.value); }}
            />
          </div>

          <button
            className="w-full h-[50px] rounded-[14px] bg-gradient-to-r from-[#7964F5] to-[#6954E8] text-white text-[15px] font-bold shadow-[0_8px_20px_rgba(121,100,245,0.3)] active:scale-[0.98] transition"
            disabled={loading}
          >
            {loading ? 'Logging in...' : 'Login'}
          </button>
        </form>
      </div>

      <p className="text-center text-[13px] text-[#8d7baf] mt-[20px]">
        Don't have an account? <Link to="/register" className="text-[#7964F5] font-bold">Register</Link>
      </p>
    </div>
  );
}
