import { useState } from 'react';
import axios from 'axios';

export default function Checkout() {
  const [form, setForm] = useState({ recipient_name: '', recipient_phone: '', address_line: '', note: '' });
  const [result, setResult] = useState(null);
  const [busy, setBusy] = useState(false);
  const [err, setErr] = useState(null);

  const submit = async (e) => {
    e.preventDefault(); setBusy(true); setErr(null);
    try {
      axios.defaults.withCredentials = true;
      axios.defaults.withXSRFToken = true;
      await axios.get('/sanctum/csrf-cookie');
      const { data } = await axios.post('/api/checkout', form);
      setResult(data);
    } catch (error) { setErr(error.response?.data?.message || '結帳失敗'); }
    finally { setBusy(false); }
  };

  if (result) return (
    <div className="min-h-screen flex items-center justify-center bg-slate-50">
      <div className="text-center p-8 max-w-md">
        <h1 className="text-3xl font-bold text-green-700 mb-3">訂單已建立</h1>
        <p className="text-slate-600 mb-2">訂單編號：<code className="font-mono">{result.order_code}</code></p>
        <p className="text-slate-600 mb-4">金額：NT$ {result.total}</p>
        <p className="text-sm text-slate-500">請依指示完成付款（測試環境模擬）。</p>
        <a href="/" className="mt-4 inline-block text-indigo-600 hover:underline">← 回首頁</a>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-slate-50 px-4 py-12">
      <div className="max-w-lg mx-auto">
        <a href="/cart" className="text-xs text-slate-400 hover:text-indigo-600">← 回購物車</a>
        <h1 className="text-3xl font-bold text-slate-900 mt-2 mb-6">結帳</h1>
        {err && <p className="text-red-600 text-sm mb-4">{err}</p>}
        <form onSubmit={submit} className="bg-white rounded-lg border border-slate-200 p-6 space-y-4">
          <label className="block text-sm"><span className="text-slate-700">收件人 <span className="text-red-500">*</span></span>
            <input required value={form.recipient_name} onChange={e => setForm({...form, recipient_name: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <label className="block text-sm"><span className="text-slate-700">電話 <span className="text-red-500">*</span></span>
            <input required value={form.recipient_phone} onChange={e => setForm({...form, recipient_phone: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <label className="block text-sm"><span className="text-slate-700">地址 <span className="text-red-500">*</span></span>
            <input required value={form.address_line} onChange={e => setForm({...form, address_line: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <label className="block text-sm"><span className="text-slate-700">備註</span>
            <textarea rows={2} value={form.note} onChange={e => setForm({...form, note: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
          <button type="submit" disabled={busy} className="w-full bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white py-3 rounded font-bold text-lg">
            {busy ? '處理中...' : '確認結帳'}
          </button>
        </form>
      </div>
    </div>
  );
}
