import { useState } from 'react';
import axios from 'axios';

export default function Login() {
  const [form, setForm] = useState({ email: '', password: '' });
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
      const { data } = await axios.post('/api/auth/login', form);
      setMsg('登入成功');
      if (data?.token) {
        localStorage.setItem('auth_token', data.token);
        // In a real app: route to /dashboard or whatever member home is.
        // We keep the redirect optional so this page works in any assembled stack.
      }
    } catch (err) {
      const status = err.response?.status;
      if (status === 422) setErrors(err.response.data?.errors || {});
      else if (status === 401) setMsg('帳號或密碼錯誤');
      else setMsg('登入失敗：' + (err.response?.data?.message || err.message));
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-gray-50 p-6">
      <form onSubmit={submit} className="w-full max-w-sm bg-white shadow rounded-lg p-8 space-y-5">
        <h1 className="text-2xl font-semibold text-center">會員登入</h1>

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
            autoComplete="current-password"
            required
            value={form.password}
            onChange={onChange}
            className="mt-1 block w-full rounded border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring focus:ring-indigo-200"
          />
          {errors.password && <p className="text-xs text-red-600 mt-1">{errors.password[0]}</p>}
        </label>

        <button
          type="submit"
          disabled={busy}
          className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-2 rounded font-medium"
        >
          {busy ? '登入中…' : '登入'}
        </button>

        {msg && <p className="text-center text-sm text-gray-700">{msg}</p>}

        <p className="text-xs text-gray-500 text-center">
          沒有帳號？<a href="/register" className="text-indigo-600 hover:underline">註冊新帳號</a>
        </p>
      </form>
    </div>
  );
}
