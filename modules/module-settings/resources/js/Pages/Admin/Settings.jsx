import { useEffect, useState, useMemo } from 'react';
import axios from 'axios';

/**
 * Admin settings UI. Loads list via GET /admin/settings (session cookie).
 * Types: string, int, float, bool, json. Inputs are controlled and resync
 * after each save so server-side casts/normalizations are reflected.
 */
export default function AdminSettings() {
  const [settings, setSettings] = useState([]);
  const [draft, setDraft] = useState({});
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [msg, setMsg] = useState(null);

  const loadAll = async () => {
    setLoading(true);
    try {
      const { data } = await axios.get('/admin/settings');
      const items = data.items || data;
      setSettings(items);
      const next = {};
      for (const s of items) next[s.key] = coerceForEdit(s.value, s.type);
      setDraft(next);
    } catch (err) {
      setMsg('讀取失敗：' + (err.response?.data?.message || err.message));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    axios.defaults.withCredentials = true;
    axios.defaults.withXSRFToken = true;
    loadAll();
  }, []);

  const dirtyKeys = useMemo(
    () => settings.filter((s) => !sameValue(draft[s.key], s.value, s.type)).map((s) => s.key),
    [settings, draft],
  );

  const save = async () => {
    if (dirtyKeys.length === 0) return;
    setSaving(true); setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      const payload = {};
      for (const k of dirtyKeys) payload[k] = coerceForSave(draft[k], settings.find((s) => s.key === k)?.type);
      await axios.put('/admin/settings', payload);
      setMsg(`已儲存 ${dirtyKeys.length} 項`);
      await loadAll();
    } catch (err) {
      setMsg('儲存失敗：' + (err.response?.data?.message || err.message));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-3xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900 mt-2">系統設定</h1>
        </header>

        {loading ? (
          <p className="text-slate-400">載入中...</p>
        ) : settings.length === 0 ? (
          <p className="text-slate-400 italic">尚無設定項</p>
        ) : (
          <div className="bg-white rounded-lg shadow-sm border border-slate-200 divide-y">
            {settings.map((s) => (
              <SettingRow key={s.key} setting={s}
                          value={draft[s.key]}
                          onChange={(v) => setDraft({ ...draft, [s.key]: v })} />
            ))}
          </div>
        )}

        <div className="mt-6 flex items-center gap-3">
          <button onClick={save}
                  disabled={saving || dirtyKeys.length === 0}
                  className="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white px-5 py-2 rounded font-medium">
            {saving ? '儲存中...' : `儲存變更 (${dirtyKeys.length})`}
          </button>
          {msg && <span className="text-sm text-slate-600">{msg}</span>}
        </div>
      </div>
    </div>
  );
}

function SettingRow({ setting, value, onChange }) {
  const { key, type, is_public } = setting;

  return (
    <div className="p-5 grid grid-cols-1 md:grid-cols-3 gap-3">
      <div className="text-sm">
        <code className="text-slate-700">{key}</code>
        <div className="flex gap-2 mt-1">
          <span className="text-xs bg-slate-100 text-slate-600 px-1.5 rounded">{type}</span>
          {is_public && <span className="text-xs bg-green-100 text-green-700 px-1.5 rounded">public</span>}
        </div>
      </div>
      <div className="md:col-span-2">
        {type === 'bool' ? (
          <label className="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" checked={!!value} onChange={(e) => onChange(e.target.checked)} />
            <span>{value ? 'true' : 'false'}</span>
          </label>
        ) : type === 'int' || type === 'float' ? (
          <input type="number" step={type === 'float' ? 'any' : '1'}
                 value={value ?? ''}
                 onChange={(e) => onChange(e.target.value)}
                 className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />
        ) : type === 'json' ? (
          <textarea rows={4}
                    value={value ?? ''}
                    onChange={(e) => onChange(e.target.value)}
                    className="w-full font-mono text-xs border border-slate-300 rounded px-3 py-2" />
        ) : (
          <input type="text"
                 value={value ?? ''}
                 onChange={(e) => onChange(e.target.value)}
                 className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />
        )}
      </div>
    </div>
  );
}

// server value → form edit value
function coerceForEdit(serverValue, type) {
  if (type === 'bool')  return !!serverValue && serverValue !== '0' && serverValue !== 'false';
  if (type === 'int' || type === 'float') return serverValue == null ? '' : String(serverValue);
  if (type === 'json')  return typeof serverValue === 'string' ? serverValue : JSON.stringify(serverValue, null, 2);
  return serverValue ?? '';
}

// form draft → API payload
function coerceForSave(draft, type) {
  if (type === 'bool')  return draft ? '1' : '0';
  if (type === 'int')   return String(parseInt(draft, 10) || 0);
  if (type === 'float') return String(parseFloat(draft) || 0);
  if (type === 'json')  return draft;
  return String(draft ?? '');
}

function sameValue(draft, serverValue, type) {
  return coerceForSave(draft, type) === coerceForSave(coerceForEdit(serverValue, type), type);
}
