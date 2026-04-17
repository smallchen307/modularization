import { useState } from 'react';
import axios from 'axios';

export default function Booking({ services = [] }) {
  const [selected, setSelected] = useState(null);
  const [form, setForm] = useState({ slot_start: '', contact_name: '', contact_phone: '' });
  const [result, setResult] = useState(null);
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState(null);

  const submit = async (e) => {
    e.preventDefault(); setBusy(true); setErr(null);
    try {
      axios.defaults.withCredentials = true;
      axios.defaults.withXSRFToken = true;
      await axios.get('/sanctum/csrf-cookie');
      const { data } = await axios.post('/api/bookings', { service_id: selected, ...form });
      setResult(data);
    } catch (error) {
      const code = error.response?.data?.code;
      if (code === 'TIME_SLOT_UNAVAILABLE') setErr('此時段已被預約，請選擇其他時段。');
      else setErr(error.response?.data?.message || '預約失敗');
    } finally { setBusy(false); }
  };

  if (result) return (
    <div className="min-h-screen flex items-center justify-center bg-slate-50">
      <div className="text-center p-8">
        <h1 className="text-3xl font-bold text-green-700 mb-3">預約成功</h1>
        <p className="text-slate-600 mb-2">預約碼：<code className="font-mono">{result.booking_code}</code></p>
        <p className="text-slate-500 text-sm">狀態：{result.status}</p>
        <a href="/services" className="mt-4 inline-block text-indigo-600 hover:underline">← 回服務列表</a>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-slate-50 px-4 py-12">
      <div className="max-w-lg mx-auto">
        <a href="/services" className="text-xs text-slate-400 hover:text-indigo-600">← 服務列表</a>
        <h1 className="text-3xl font-bold text-slate-900 mt-2 mb-6">線上預約</h1>
        {err && <p className="text-red-600 text-sm mb-4">{err}</p>}
        <form onSubmit={submit} className="bg-white rounded-lg border border-slate-200 p-6 space-y-4">
          <label className="block text-sm"><span className="text-slate-700">選擇服務 <span className="text-red-500">*</span></span>
            <select required value={selected || ''} onChange={e => setSelected(Number(e.target.value))} className="mt-1 w-full border rounded px-3 py-2">
              <option value="">請選擇</option>
              {services.map(s => <option key={s.id} value={s.id}>{s.name} ({s.duration_minutes}min · NT${s.price})</option>)}
            </select>
          </label>
          <label className="block text-sm"><span className="text-slate-700">預約時間 <span className="text-red-500">*</span></span>
            <input type="datetime-local" required value={form.slot_start} onChange={e => setForm({...form, slot_start: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <label className="block text-sm"><span className="text-slate-700">姓名 <span className="text-red-500">*</span></span>
            <input required value={form.contact_name} onChange={e => setForm({...form, contact_name: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <label className="block text-sm"><span className="text-slate-700">電話 <span className="text-red-500">*</span></span>
            <input required value={form.contact_phone} onChange={e => setForm({...form, contact_phone: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <button type="submit" disabled={busy} className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-2 rounded font-medium">
            {busy ? '預約中...' : '送出預約'}
          </button>
        </form>
      </div>
    </div>
  );
}
