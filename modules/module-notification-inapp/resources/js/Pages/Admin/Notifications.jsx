import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminNotifications() {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    axios.defaults.withCredentials = true;
    axios.get('/api/notifications').then(({data}) => setItems(data.items || data || [])).catch(() => {}).finally(() => setLoading(false));
  }, []);

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">站內通知管理</h1>
        </header>
        {loading ? <p className="text-slate-400">載入中...</p> : items.length === 0 ? <p className="text-slate-400 italic">尚無通知</p> : (
          <div className="bg-white rounded-lg border border-slate-200 divide-y">
            {items.map((n) => (
              <div key={n.id} className="px-5 py-3">
                <div className="font-medium text-slate-800">{n.title || n.message || '(no title)'}</div>
                <div className="text-xs text-slate-500 mt-1">ID: {n.id} · {n.read_at ? '已讀' : '未讀'} · {n.created_at?.slice(0, 16)}</div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
