import { useState } from 'react';
import axios from 'axios';

/**
 * 通用 Admin CRUD 表單頁 — create + edit 共用。
 * 依 ResourceManifest.fields 自動 render input 欄位。
 */
export default function ResourceForm({ resourceKey, manifest, mode, item }) {
  const fields = manifest?.fields || {};
  const isEdit = mode === 'edit';

  const initialValues = {};
  for (const [name, spec] of Object.entries(fields)) {
    if (spec.fillable === false) continue;
    initialValues[name] = (isEdit && item) ? (item[name] ?? '') : '';
  }

  const [form, setForm] = useState(initialValues);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);
  const [msg, setMsg] = useState(null);

  const set = (k, v) => setForm({ ...form, [k]: v });

  const submit = async (e) => {
    e.preventDefault();
    setSaving(true); setErrors({}); setMsg(null);
    try {
      axios.defaults.withCredentials = true;
      axios.defaults.withXSRFToken = true;
      await axios.get('/sanctum/csrf-cookie');
      if (isEdit) {
        await axios.put(`/api/${resourceKey}/${item.id}`, form);
        setMsg('已更新');
      } else {
        await axios.post(`/api/${resourceKey}`, form);
        setMsg('已建立');
        window.location.href = `/admin/panel/resources/${resourceKey}`;
      }
    } catch (err) {
      if (err.response?.status === 422) {
        setErrors(err.response.data?.errors || {});
      } else {
        setMsg('儲存失敗：' + (err.response?.data?.message || err.message));
      }
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-2xl mx-auto">
        <header className="mb-6">
          <a href={`/admin/panel/resources/${resourceKey}`} className="text-xs text-slate-400 hover:text-indigo-600">
            ← 返回 {manifest?.label || resourceKey} 列表
          </a>
          <h1 className="text-2xl font-bold text-slate-900 mt-2">
            {isEdit ? `編輯 ${manifest?.label || resourceKey} #${item?.id}` : `新增 ${manifest?.label || resourceKey}`}
          </h1>
        </header>

        <form onSubmit={submit} className="bg-white rounded-lg border border-slate-200 p-6 space-y-5">
          {Object.entries(fields).map(([name, spec]) => {
            if (spec.fillable === false) return null;
            return (
              <FieldInput key={name} name={name} spec={spec}
                          value={form[name] ?? ''}
                          onChange={(v) => set(name, v)}
                          error={errors[name]?.[0]} />
            );
          })}

          {msg && <p className="text-sm text-slate-600">{msg}</p>}

          <div className="flex gap-3 pt-2">
            <button type="submit" disabled={saving}
                    className="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white px-6 py-2 rounded font-medium">
              {saving ? '儲存中...' : (isEdit ? '更新' : '建立')}
            </button>
            <a href={`/admin/panel/resources/${resourceKey}`}
               className="px-4 py-2 border border-slate-300 rounded text-slate-700 hover:bg-slate-50">
              取消
            </a>
          </div>
        </form>
      </div>
    </div>
  );
}

function FieldInput({ name, spec, value, onChange, error }) {
  const label = name.replace(/_/g, ' ');
  const required = spec.required;
  const type = spec.type || 'string';

  let input;
  if (type === 'text' || type === 'textarea') {
    input = (
      <textarea rows={4} value={value} onChange={(e) => onChange(e.target.value)}
                className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />
    );
  } else if (type === 'boolean') {
    input = (
      <label className="inline-flex items-center gap-2">
        <input type="checkbox" checked={!!value} onChange={(e) => onChange(e.target.checked ? 1 : 0)} />
        <span className="text-sm">{value ? 'true' : 'false'}</span>
      </label>
    );
  } else if (type === 'email') {
    input = <input type="email" value={value} onChange={(e) => onChange(e.target.value)} className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />;
  } else if (type === 'number' || type === 'integer') {
    input = <input type="number" value={value} onChange={(e) => onChange(e.target.value)} className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />;
  } else {
    input = <input type="text" value={value} onChange={(e) => onChange(e.target.value)} className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />;
  }

  return (
    <div>
      <label className="block text-sm font-medium text-slate-700 mb-1">
        {label} {required && <span className="text-red-500">*</span>}
        <span className="text-xs text-slate-400 ml-2">{type}</span>
      </label>
      {input}
      {error && <p className="text-xs text-red-600 mt-1">{error}</p>}
    </div>
  );
}
