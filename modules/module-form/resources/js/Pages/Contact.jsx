import { useState } from 'react';
import axios from 'axios';

export default function Contact({ formSlug = 'contact' }) {
  const [form, setForm] = useState({ name: '', email: '', phone: '', message: '' });
  const [sent, setSent] = useState(false);
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);

  const submit = async (e) => {
    e.preventDefault(); setBusy(true); setErrors({});
    try {
      await axios.post(`/forms/${formSlug}/submit`, form);
      setSent(true);
    } catch (err) {
      if (err.response?.status === 422) setErrors(err.response.data?.errors || {});
      else setErrors({ _global: [err.response?.data?.message || '送出失敗'] });
    } finally { setBusy(false); }
  };

  if (sent) return (
    <div className="min-h-screen flex items-center justify-center bg-slate-50">
      <div className="text-center p-8">
        <h1 className="text-3xl font-bold text-green-700 mb-3">已送出</h1>
        <p className="text-slate-600">感謝您的來信，我們會盡快回覆。</p>
        <a href="/" className="mt-4 inline-block text-indigo-600 hover:underline">← 回首頁</a>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-slate-50 px-4 py-12">
      <div className="max-w-lg mx-auto">
        <a href="/" className="text-xs text-slate-400 hover:text-indigo-600">← 首頁</a>
        <h1 className="text-3xl font-bold text-slate-900 mt-2 mb-6">聯絡我們</h1>
        {errors._global && <p className="text-red-600 text-sm mb-4">{errors._global[0]}</p>}
        <form onSubmit={submit} className="bg-white rounded-lg border border-slate-200 p-6 space-y-4">
          {[
            { name: 'name', label: '姓名', type: 'text', required: true },
            { name: 'email', label: 'Email', type: 'email', required: true },
            { name: 'phone', label: '電話', type: 'text' },
          ].map(f => (
            <label key={f.name} className="block text-sm">
              <span className="text-slate-700">{f.label}{f.required && <span className="text-red-500"> *</span>}</span>
              <input type={f.type} required={f.required} value={form[f.name]} onChange={e => setForm({...form, [f.name]: e.target.value})}
                     className="mt-1 block w-full border border-slate-300 rounded px-3 py-2" />
              {errors[f.name] && <p className="text-xs text-red-600 mt-1">{errors[f.name][0]}</p>}
            </label>
          ))}
          <label className="block text-sm">
            <span className="text-slate-700">需求說明 <span className="text-red-500">*</span></span>
            <textarea rows={4} required value={form.message} onChange={e => setForm({...form, message: e.target.value})}
                      className="mt-1 block w-full border border-slate-300 rounded px-3 py-2" />
          </label>
          <button type="submit" disabled={busy} className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-2 rounded font-medium">
            {busy ? '送出中...' : '送出'}
          </button>
        </form>
      </div>
    </div>
  );
}
