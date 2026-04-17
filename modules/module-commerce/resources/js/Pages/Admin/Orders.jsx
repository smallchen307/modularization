import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminOrders() {
  const [items, setItems] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);

  const load = async (p = 1) => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      const { data } = await axios.get('/admin/orders', { params: { page: p, per_page: 20 } });
      setItems(data.items || []); setTotal(data.total || 0); setPage(data.page || p);
    } catch (err) { setMsg('載入失敗：' + (err.response?.data?.message || err.message)); }
    finally { setLoading(false); }
  };

  useEffect(() => { load(); }, []);

  const statusColor = (s) => ({
    pending_payment: 'bg-amber-100 text-amber-700',
    paid: 'bg-blue-100 text-blue-700',
    processing: 'bg-indigo-100 text-indigo-700',
    shipped: 'bg-purple-100 text-purple-700',
    completed: 'bg-green-100 text-green-700',
    cancelled: 'bg-red-100 text-red-700',
    refunded: 'bg-slate-100 text-slate-500',
  }[s] || 'bg-slate-100 text-slate-500');

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">訂單管理</h1>
          <p className="text-sm text-slate-500">共 {total} 筆</p>
        </header>

        {msg && <div className="bg-red-50 border border-red-200 rounded p-3 mb-4 text-sm text-red-700">{msg}</div>}

        {loading ? <p className="text-slate-400">載入中...</p> : items.length === 0 ? <p className="text-slate-400 italic">尚無訂單</p> : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3 text-left">ID</th>
                  <th className="px-4 py-3 text-left">訂單編號</th>
                  <th className="px-4 py-3">狀態</th>
                  <th className="px-4 py-3 text-right">小計</th>
                  <th className="px-4 py-3 text-right">運費</th>
                  <th className="px-4 py-3 text-right">合計</th>
                  <th className="px-4 py-3">付款時間</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((o) => (
                  <tr key={o.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">{o.id}</td>
                    <td className="px-4 py-3 font-mono text-xs">{o.code}</td>
                    <td className="px-4 py-3 text-center">
                      <span className={`text-xs px-2 py-0.5 rounded ${statusColor(o.status)}`}>{o.status}</span>
                    </td>
                    <td className="px-4 py-3 text-right">NT$ {o.subtotal}</td>
                    <td className="px-4 py-3 text-right">NT$ {o.shipping_fee}</td>
                    <td className="px-4 py-3 text-right font-semibold">NT$ {o.total}</td>
                    <td className="px-4 py-3 text-xs text-slate-500">{o.paid_at?.slice(0, 16) || '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {total > 20 && (
          <nav className="flex justify-center gap-2 mt-6 text-sm">
            {page > 1 && <button onClick={() => load(page - 1)} className="px-3 py-1 border rounded hover:bg-slate-100">← 上一頁</button>}
            <span className="px-3 py-1 text-slate-500">第 {page} 頁</span>
            <button onClick={() => load(page + 1)} className="px-3 py-1 border rounded hover:bg-slate-100">下一頁 →</button>
          </nav>
        )}
      </div>
    </div>
  );
}
