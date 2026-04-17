import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminUsers() {
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);

  const load = async () => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      // module-rbac-basic 的 /admin/roles 有 GET。
      // module-auth 沒有專門的 /admin/users API endpoint — 用 crud-pages
      // 的 /api/users (需要先在 assembled project 裡用 ResourceManifest
      // 註冊 users 資源)。Fallback: tinker-level.
      const { data } = await axios.get('/admin/roles');
      // For now: show roles list as users-adjacent data
      setUsers(data.items || []);
    } catch (err) {
      setMsg('載入失敗：' + (err.response?.data?.message || err.message));
    }
    setLoading(false);
  };

  useEffect(() => { load(); }, []);

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">使用者 & 角色管理</h1>
        </header>

        {msg && <div className="bg-red-50 border border-red-200 rounded p-3 mb-4 text-sm text-red-700">{msg}</div>}

        {loading ? <p className="text-slate-400">載入中...</p> : (
          <>
            <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-3">角色列表</h2>
            <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto mb-6">
              <table className="w-full text-sm">
                <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                  <tr><th className="px-4 py-3 text-left">ID</th><th className="px-4 py-3 text-left">名稱</th><th className="px-4 py-3">slug</th><th className="px-4 py-3">權限數</th></tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {users.map((r) => (
                    <tr key={r.id} className="hover:bg-slate-50">
                      <td className="px-4 py-3">{r.id}</td>
                      <td className="px-4 py-3 font-medium">{r.name}</td>
                      <td className="px-4 py-3 font-mono text-xs text-slate-500">{r.slug}</td>
                      <td className="px-4 py-3 text-center">{r.permissions_count ?? '—'}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <p className="text-xs text-slate-400">
              使用者列表管理需要在 assembled project 中用 ResourceManifest 註冊 'users' 資源，
              或建立專用的 User admin endpoint。目前可透過 <code>php artisan auth:make-admin</code> 管理管理員。
            </p>
          </>
        )}
      </div>
    </div>
  );
}
