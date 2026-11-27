import React, { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { request, setToken } from '../api.js';
import { Sparkles, ShieldAlert, Check } from 'lucide-react';
import { toast } from 'react-toastify';

export default function Register() {
  const nav = useNavigate();
  const [username, setUsername] = useState('');
  const [email, setEmail] = useState('');
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [showModal, setShowModal] = useState(false);

  function submit(e) {
    e.preventDefault();
    if (!username.trim() || !email.trim() || !phone.trim() || !password) {
      toast.error('Please fill all fields');
      return;
    }
    setShowModal(true);
  }

  function confirmRegister() {
    setShowModal(false);
    setLoading(true);
    request('/api/user/auth/register', { method: 'POST', body: { username: username, email: email, phone: phone, password: password } })
      .then(function (d) {
        if (d.success) { setToken(d.token); localStorage.setItem('user', JSON.stringify(d.user)); nav('/'); }
        else toast.error(d.message || 'Register failed');
      }).catch(function () { toast.error('Network error'); })
      .finally(function () { setLoading(false); });
  }

  const inputClass = 'w-full h-[48px] rounded-[14px] bg-[#F4F2FC] border border-[#E6E0F8] px-[16px] text-[14px] text-[#2F2A45] placeholder:text-[#B0A8C4] outline-none focus:border-[#7964F5] focus:bg-white transition';
  const labelClass = 'block text-[12px] font-semibold text-[#8d7baf] mb-[8px]';

  return (
    <div className="min-h-screen flex flex-col justify-center px-[24px] py-[32px]">
      <div className="text-center mb-[24px]">
        <div className="w-[76px] h-[76px] mx-auto mb-[14px] rounded-[22px] bg-gradient-to-br from-[#7964F5] to-[#B99AF5] flex items-center justify-center shadow-[0_10px_30px_rgba(121,100,245,0.35)]">
          <Sparkles size={36} className="text-white" />
        </div>
        <h1 className="text-[24px] font-extrabold text-[#2F2A45] leading-tight">Create Account</h1>
        <p className="text-[13px] text-[#8d7baf] mt-[6px]">Join the game</p>
      </div>

      <div className="bg-white rounded-[20px] p-[24px] shadow-[0_8px_30px_rgba(121,100,245,0.08)]">
        <form onSubmit={submit} className="space-y-[14px]">
          <div>
            <label className={labelClass}>Username</label>
            <input className={inputClass} placeholder="Choose username" value={username} onChange={function (e) { setUsername(e.target.value); }} />
          </div>
          <div>
            <label className={labelClass}>Email</label>
            <input className={inputClass} placeholder="Enter email" value={email} onChange={function (e) { setEmail(e.target.value); }} />
          </div>
          <div>
            <label className={labelClass}>Phone Number</label>
            <input className={inputClass} type="tel" placeholder="Enter phone number" value={phone} onChange={function (e) { setPhone(e.target.value); }} />
          </div>
          <div>
            <label className={labelClass}>Password</label>
            <input className={inputClass} type="password" placeholder="Create password" value={password} onChange={function (e) { setPassword(e.target.value); }} />
          </div>

          <button
            className="w-full h-[50px] rounded-[14px] bg-gradient-to-r from-[#7964F5] to-[#6954E8] text-white text-[15px] font-bold shadow-[0_8px_20px_rgba(121,100,245,0.3)] active:scale-[0.98] transition"
            disabled={loading}
          >
            {loading ? 'Creating...' : 'Register'}
          </button>
        </form>
      </div>

      <p className="text-center text-[13px] text-[#8d7baf] mt-[20px]">
        Already have an account? <Link to="/login" className="text-[#7964F5] font-bold">Login</Link>
      </p>

      {showModal ? (
        <div className="fixed inset-0 z-[100] bg-[#2F2A45]/50 backdrop-blur-sm flex items-center justify-center px-[24px]">
          <div className="bg-white rounded-[20px] p-[24px] w-full max-w-[340px] shadow-2xl">
            <div className="w-[56px] h-[56px] mx-auto rounded-full bg-[#FEEDEE] flex items-center justify-center mb-[14px]">
              <ShieldAlert size={28} className="text-[#F45D65]" />
            </div>
            <h2 className="text-[18px] font-bold text-[#2F2A45] text-center">Important Notice</h2>
            <p className="text-[13px] text-[#6B6480] leading-relaxed mt-[10px]">This game involves real money. By continuing you confirm that:</p>
            <ul className="mt-[12px] space-y-[10px]">
              {['You are 18 years or older', 'You play at your own risk', 'You may lose money', 'You will play responsibly'].map(function (t) {
                return (
                  <li key={t} className="flex items-start gap-[8px] text-[13px] text-[#4A4460]">
                    <span className="w-[18px] h-[18px] rounded-full bg-[#E9F8F0] flex items-center justify-center shrink-0 mt-[1px]">
                      <Check size={12} className="text-[#20AD70]" />
                    </span>
                    {t}
                  </li>
                );
              })}
            </ul>
            <div className="flex gap-[10px] mt-[22px]">
              <button
                className="flex-1 h-[46px] rounded-[12px] bg-[#F1EDFE] text-[#7964F5] text-[13px] font-bold active:scale-[0.98] transition"
                onClick={function () { setShowModal(false); }}
              >
                Cancel
              </button>
              <button
                className="flex-1 h-[46px] rounded-[12px] bg-gradient-to-r from-[#7964F5] to-[#6954E8] text-white text-[13px] font-bold shadow-[0_6px_16px_rgba(121,100,245,0.3)] active:scale-[0.98] transition"
                onClick={confirmRegister}
                disabled={loading}
              >
                {loading ? 'Please wait...' : 'I Agree (18+)'}
              </button>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}
