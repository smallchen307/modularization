import { useState } from 'react';
import axios from 'axios';

/**
 * 動態表單公開提交頁 — 讀 FormDefinition + FormField 後渲染欄位並 POST。
 */
export default function FormPublic({ definition, fields = [] }) {
  const [form, setForm] = useState(() => {
    const init = {};
    fields.forEach(f => { init[f.field_key] = ''; });
    return init;
  });
  const [sent, setSent] = useState(false);
  const [busy, setBusy] = useState(false);
  const [errors, setErrors] = useState({});

  const submit = async (e) => {
    e.preventDefault(); setBusy(true); setErrors({});
    try {
      // form-builder 與 module-form 是兩套系統。form-builder 的 submit
      // 需要專用 endpoint（目前僅有 admin list: GET /admin/form-definitions/{id}/submissions）。
      // 若 module-form 也安裝且有同 slug 的 Form，可走 /forms/{slug}/submit。
      // 否則 fallback 到通用 event-based 路徑。
      await axios.post(`/forms/${definition.form_key}/submit`, form);
      setSent(true);
    } catch (err) {
      if (err.response?.status === 404) {
        setErrors({ _: ['此動態表單尚未接線 submit endpoint。若同時安裝 module-form 且 slug 相符可直接送出；否則需要開發者加裝 form-builder 的 submit 路由。'] });
      } else if (err.response?.status === 422) {
        setErrors(err.response.data?.errors || {});
      } else {
        setErrors({ _: [err.response?.data?.message || '送出失敗'] });
      }
    } finally { setBusy(false); }
  };

  if (sent) return (
    <div className="min-h-screen flex items-center justify-center bg-slate-50">
      <div className="text-center p-8">
        <h1 className="text-3xl font-bold text-green-700 mb-3">已送出</h1>
        <p className="text-slate-600">{definition?.description || '感謝您的提交。'}</p>
        <a href="/" className="mt-4 inline-block text-indigo-600 hover:underline">← 回首頁</a>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-slate-50 px-4 py-12">
      <div className="max-w-lg mx-auto">
        <a href="/" className="text-xs text-slate-400 hover:text-indigo-600">← 首頁</a>
        <h1 className="text-3xl font-bold text-slate-900 mt-2 mb-2">{definition?.name || 'Form'}</h1>
        {definition?.description && <p className="text-slate-600 mb-6">{definition.description}</p>}
        {errors._ && <p className="text-red-600 text-sm mb-4">{errors._[0]}</p>}
        <form onSubmit={submit} className="bg-white rounded-lg border border-slate-200 p-6 space-y-4">
          {fields.map((f) => (
            <label key={f.field_key} className="block text-sm">
              <span className="text-slate-700">{f.label}{f.is_required && <span className="text-red-500"> *</span>}</span>
              {f.type === 'textarea' ? (
                <textarea rows={4} required={f.is_required} value={form[f.field_key] || ''} onChange={e => setForm({...form, [f.field_key]: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" />
              ) : f.type === 'select' ? (
                <select required={f.is_required} value={form[f.field_key] || ''} onChange={e => setForm({...form, [f.field_key]: e.target.value})} className="mt-1 w-full border rounded px-3 py-2">
                  <option value="">請選擇</option>
                  {(f.options || []).map(o => <option key={o.value} value={o.value}>{o.label}</option>)}
                </select>
              ) : (
                <input type={f.type === 'email' ? 'email' : 'text'} required={f.is_required} value={form[f.field_key] || ''} onChange={e => setForm({...form, [f.field_key]: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" />
              )}
              {errors[f.field_key] && <p className="text-xs text-red-600 mt-1">{errors[f.field_key][0]}</p>}
            </label>
          ))}
          <button type="submit" disabled={busy} className="w-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white py-2 rounded font-medium">
            {busy ? '送出中...' : '送出'}
          </button>
        </form>
      </div>
    </div>
  );
}
