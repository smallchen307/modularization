import { useState, useEffect } from 'react';
import { usePage } from '@inertiajs/react';
import axios from 'axios';

axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

export default function MemberIndex() {
  // Try Inertia shared prop first; fall back to fetching from API.
  const { auth } = usePage().props;
  const [user, setUser] = useState(auth?.user ?? null);
  const [loading, setLoading] = useState(!auth?.user);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (user) return; // already have user from Inertia
    axios.get('/api/auth/me')
      .then((res) => setUser(res.data?.user ?? res.data))
      .catch((err) => {
        if (err.response?.status === 401) {
          window.location.href = '/login?next=/member';
        } else {
          setError('無法載入使用者資料：' + (err.response?.data?.message || err.message));
        }
      })
      .finally(() => setLoading(false));
  }, []);

  const logout = async () => {
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.post('/logout');
    } catch (_) {
      // best-effort
    }
    window.location.href = '/login';
  };

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-gray-50">
        <p className="text-gray-500">載入中…</p>
      </div>
    );
  }

  if (error) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-gray-50 p-6">
        <div className="bg-white shadow rounded-lg p-8 max-w-sm w-full text-center space-y-4">
          <p className="text-red-600 text-sm">{error}</p>
          <a href="/login" className="text-indigo-600 hover:underline text-sm">回登入頁</a>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50 p-6">
      <div className="max-w-lg mx-auto space-y-6">

        {/* Header */}
        <div className="bg-white shadow rounded-lg p-6 flex items-center justify-between">
          <div>
            <h1 className="text-xl font-semibold text-gray-800">
              歡迎回來，{user?.name ?? '會員'}！
            </h1>
            <p className="text-sm text-gray-500 mt-1">{user?.email}</p>
          </div>
          <button
            onClick={logout}
            className="text-sm text-red-500 hover:text-red-700 font-medium"
          >
            登出
          </button>
        </div>

        {/* User info card */}
        <div className="bg-white shadow rounded-lg p-6 space-y-3">
          <h2 className="text-base font-medium text-gray-700">帳號資訊</h2>
          <div className="text-sm text-gray-600 space-y-1">
            <p><span className="font-medium text-gray-700">姓名：</span>{user?.name}</p>
            <p><span className="font-medium text-gray-700">Email：</span>{user?.email}</p>
            {user?.created_at && (
              <p>
                <span className="font-medium text-gray-700">加入日期：</span>
                {new Date(user.created_at).toLocaleDateString('zh-TW')}
              </p>
            )}
          </div>
        </div>

        {/* Navigation links */}
        <div className="bg-white shadow rounded-lg divide-y divide-gray-100">
          <a
            href="/member/profile"
            className="flex items-center justify-between px-6 py-4 hover:bg-gray-50 transition"
          >
            <span className="text-sm font-medium text-gray-700">編輯個人資料</span>
            <span className="text-gray-400 text-lg leading-none">&rsaquo;</span>
          </a>
          <a
            href="/member/password"
            className="flex items-center justify-between px-6 py-4 hover:bg-gray-50 transition"
          >
            <span className="text-sm font-medium text-gray-700">修改密碼</span>
            <span className="text-gray-400 text-lg leading-none">&rsaquo;</span>
          </a>
        </div>

        <p className="text-center">
          <a href="/" className="text-xs text-gray-400 hover:text-gray-600 hover:underline">
            &larr; 回首頁
          </a>
        </p>

      </div>
    </div>
  );
}
