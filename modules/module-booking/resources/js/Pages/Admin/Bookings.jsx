import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminBookings() {
  const [items, setItems] = useState([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);

  const load = async () => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      const { data } = await axios.get('/admin/bookings');
      setItems(data.items || []); setTotal(data.total || 0);
    } catch (err) { setMsg('載入失敗：' + (err.response?.data?.message || err.message)); }
    finally { setLoading(false); }
  };

  useEffect(() => { load(); }, []);

  const transition = async (id, action) => {
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.post(`/admin/bookings/${id}/${action}`);
      setMsg(`${action} 完成`); load();
    } catch (err) { setMsg('操作失敗：' + (err.response?.data?.message || err.message)); }
  };

  const statusColor = (s) => {
    const map = { pending: 'bg-amber-100 text-amber-700', confirmed: 'bg-blue-100 text-blue-700', checked_in: 'bg-indigo-100 text-indigo-700', completed: 'bg-green-100 text-green-700', cancelled: 'bg-red-100 text-red-700', no_show: 'bg-slate-100 text-slate-500' };
    return map[s] || 'bg-slate-100 text-slate-500';
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">預約管理</h1>
          <p className="text-sm text-slate-500">共 {total} 筆</p>
        </header>

        {msg && <div className="bg-blue-50 border border-blue-200 rounded p-3 mb-4 text-sm">{msg}</div>}

        {loading ? <p className="text-slate-400">載入中...</p> : items.length === 0 ? <p className="text-slate-400 italic">尚無預約</p> : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th className="px-4 py-3 text-left">ID</th><th className="px-4 py-3">預約碼</th><th className="px-4 py-3">聯絡人</th><th className="px-4 py-3">時段</th><th className="px-4 py-3">狀態</th><th className="px-4 py-3 text-right">操作</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((b) => (
                  <tr key={b.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">{b.id}</td>
                    <td className="px-4 py-3 font-mono text-xs">{b.booking_code}</td>
                    <td className="px-4 py-3">{b.contact_name} · {b.contact_phone}</td>
                    <td className="px-4 py-3 text-xs">{b.slot_start?.slice(0, 16)}</td>
                    <td className="px-4 py-3 text-center">
                      <span className={`text-xs px-2 py-0.5 rounded ${statusColor(b.status)}`}>{b.status}</span>
                    </td>
                    <td className="px-4 py-3 text-right space-x-1">
                      {b.status === 'pending' && <button onClick={() => transition(b.id, 'confirm')} className="text-blue-600 hover:underline text-xs">確認</button>}
                      {b.status === 'confirmed' && <button onClick={() => transition(b.id, 'check-in')} className="text-indigo-600 hover:underline text-xs">報到</button>}
                      {b.status === 'checked_in' && <button onClick={() => transition(b.id, 'complete')} className="text-green-600 hover:underline text-xs">完成</button>}
                      {['pending', 'confirmed'].includes(b.status) && <button onClick={() => transition(b.id, 'no-show')} className="text-red-500 hover:underline text-xs">No-show</button>}
                    </td>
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
