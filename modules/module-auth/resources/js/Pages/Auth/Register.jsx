import { useState } from 'react';
import axios from 'axios';

axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

export default function Register() {
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
  });
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  const [msg, setMsg] = useState(null);

  const onChange = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setErrors({});
    setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.post('/api/auth/register', form);
      setMsg('註冊成功！跳轉至登入頁…');
      setTimeout(() => { window.location.href = '/login'; }, 1200);
    } catch (err) {
      const status = err.response?.status;
      if (status === 422) setErrors(err.response.data?.errors || {});
      else if (status === 419) setMsg('CSRF token 失效，請重新整理頁面再試。');
      else setMsg('註冊失敗：' + (err.response?.data?.message || err.message));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-gray-50 p-6">
      <form onSubmit={submit} className="w-full max-w-sm bg-white shadow rounded-lg p-8 space-y-5">
        <h1 className="text-2xl font-semibold text-center">建立帳號</h1>

        <label className="block">
          <span className="text-sm text-gray-700">姓名</span>
          <input
            name="name"
            type="text"
            autoComplete="name"
            required
            value={form.name}
            onChange={onChange}
            className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
          />
          {errors.name && <p className="text-xs text-red-600 mt-1">{errors.name[0]}</p>}
        </label>

        <label className="block">
          <span className="text-sm text-gray-700">Email</span>
          <input
            name="email"
            type="email"
            autoComplete="email"
            required
            value={form.email}
            onChange={onChange}
            className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
          />
          {errors.email && <p className="text-xs text-red-600 mt-1">{errors.email[0]}</p>}
        </label>

        <label className="block">
          <span className="text-sm text-gray-700">密碼</span>
          <input
            name="password"
            type="password"
            autoComplete="new-password"
            required
            value={form.password}
            onChange={onChange}
            className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
          />
          {errors.password && <p className="text-xs text-red-600 mt-1">{errors.password[0]}</p>}
        </label>

        <label className="block">
          <span className="text-sm text-gray-700">確認密碼</span>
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
          {busy ? '註冊中…' : '建立帳號'}
        </button>

        {msg && (
          <p className={`text-center text-sm ${msg.includes('成功') ? 'text-green-600' : 'text-red-600'}`}>
            {msg}
          </p>
        )}

        <p className="text-xs text-gray-500 text-center">
          已有帳號？<a href="/login" className="text-indigo-600 hover:underline">登入</a>
        </p>
      </form>
    </div>
  );
}
