import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminServices() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    axios.defaults.withCredentials = true;
    // 用 admin API（回傳全部含 inactive + raw model 欄位 duration_minutes）
    axios.get('/admin/panel/services/api').then(({data}) => setItems(data.items || [])).finally(() => setLoading(false));
  }, []);

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">服務管理</h1>
        </header>
        {loading ? <p className="text-slate-400">載入中...</p> : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th className="px-4 py-3 text-left">ID</th><th className="px-4 py-3 text-left">名稱</th><th className="px-4 py-3">slug</th><th className="px-4 py-3">時長</th><th className="px-4 py-3">價格</th><th className="px-4 py-3">狀態</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((s) => (
                  <tr key={s.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">{s.id}</td>
                    <td className="px-4 py-3 font-medium">{s.name}</td>
                    <td className="px-4 py-3 font-mono text-xs">{s.slug}</td>
                    <td className="px-4 py-3 text-center">{s.duration_minutes}min</td>
                    <td className="px-4 py-3 text-center">NT$ {s.price}</td>
                    <td className="px-4 py-3 text-center"><span className={`text-xs px-2 py-0.5 rounded ${s.is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500'}`}>{s.is_active ? '啟用' : '停用'}</span></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
