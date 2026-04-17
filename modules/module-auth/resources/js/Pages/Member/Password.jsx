import { useState } from 'react';
import axios from 'axios';

axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

export default function MemberPassword() {
  const [form, setForm] = useState({
    current_password: '',
    password: '',
    password_confirmation: '',
  });
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  const [msg, setMsg] = useState(null);
  const [msgType, setMsgType] = useState('success'); // 'success' | 'error'

  const onChange = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setErrors({});
    setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.put('/api/auth/password', form);
      setMsgType('success');
      setMsg('密碼已更新，下次登入生效。');
      setForm({ current_password: '', password: '', password_confirmation: '' });
    } catch (err) {
      const status = err.response?.status;
      if (status === 422) {
        setErrors(err.response.data?.errors || {});
      } else if (status === 419) {
        setMsgType('error');
        setMsg('CSRF token 失效，請重新整理頁面再試。');
      } else if (status === 401) {
        window.location.href = '/login?next=/member/password';
      } else {
        setMsgType('error');
        setMsg('更新失敗：' + (err.response?.data?.message || err.message));
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 p-6">
      <div className="max-w-sm mx-auto space-y-6">

        <div className="flex items-center gap-3">
          <a href="/member" className="text-sm text-indigo-600 hover:underline">&larr; 會員中心</a>
        </div>

        <form onSubmit={submit} className="bg-white shadow rounded-lg p-8 space-y-5">
          <h1 className="text-xl font-semibold">修改密碼</h1>

          <label className="block">
            <span className="text-sm text-gray-700">目前密碼</span>
            <input
              name="current_password"
              type="password"
              autoComplete="current-password"
              required
              value={form.current_password}
              onChange={onChange}
              className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
            />
            {errors.current_password && (
              <p className="text-xs text-red-600 mt-1">{errors.current_password[0]}</p>
            )}
          </label>

          <label className="block">
            <span className="text-sm text-gray-700">新密碼</span>
            <input
              name="password"
              type="password"
              autoComplete="new-password"
              required
              value={form.password}
              onChange={onChange}
              className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
            />
            {errors.password && (
              <p className="text-xs text-red-600 mt-1">{errors.password[0]}</p>
            )}
          </label>

          <label className="block">
            <span className="text-sm text-gray-700">確認新密碼</span>
            <input
              name="password_confirmation"
              type="password"
              autoComplete="new-password"
              required
              value={form.password_confirmation}
              onChange={onChange}
              className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
            />
            {errors.password_confirmation && (
              <p className="text-xs text-red-600 mt-1">{errors.password_confirmation[0]}</p>
            )}
          </label>

          <button
            type="submit"
            disabled={busy}
            className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-2 rounded font-medium"
          >
            {busy ? '更新中…' : '更新密碼'}
          </button>

          {msg && (
            <p className={`text-center text-sm ${msgType === 'success' ? 'text-green-600' : 'text-red-600'}`}>
              {msg}
            </p>
          )}
        </form>

      </div>
    </div>
  );
}
