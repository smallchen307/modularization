import { useState, useEffect } from 'react';
import axios from 'axios';

axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

export default function MemberProfile() {
  const [form, setForm] = useState({ name: '' });
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);
  const [msgType, setMsgType] = useState('success'); // 'success' | 'error'

  useEffect(() => {
    axios.get('/api/auth/me')
      .then((res) => {
        const user = res.data?.user ?? res.data;
        setForm({ name: user?.name ?? '' });
      })
      .catch((err) => {
        if (err.response?.status === 401) {
          window.location.href = '/login?next=/member/profile';
        } else {
          setMsgType('error');
          setMsg('無法載入個人資料：' + (err.response?.data?.message || err.message));
        }
      })
      .finally(() => setLoading(false));
  }, []);

  const onChange = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setErrors({});
    setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.put('/api/auth/profile', form);
      setMsgType('success');
      setMsg('個人資料已更新。');
    } catch (err) {
      const status = err.response?.status;
      if (status === 422) {
        setErrors(err.response.data?.errors || {});
      } else if (status === 419) {
        setMsgType('error');
        setMsg('CSRF token 失效，請重新整理頁面再試。');
      } else {
        setMsgType('error');
        setMsg('更新失敗：' + (err.response?.data?.message || err.message));
      }
    } finally {
      setBusy(false);
    }
  };

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-gray-50">
        <p className="text-gray-500">載入中…</p>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50 p-6">
      <div className="max-w-sm mx-auto space-y-6">

        <div className="flex items-center gap-3">
          <a href="/member" className="text-sm text-indigo-600 hover:underline">&larr; 會員中心</a>
        </div>

        <form onSubmit={submit} className="bg-white shadow rounded-lg p-8 space-y-5">
          <h1 className="text-xl font-semibold">編輯個人資料</h1>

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

          <button
            type="submit"
            disabled={busy}
            className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-2 rounded font-medium"
          >
            {busy ? '儲存中…' : '儲存變更'}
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
