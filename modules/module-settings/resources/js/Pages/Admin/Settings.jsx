import { useEffect, useState } from 'react';
import axios from 'axios';

/**
 * Admin settings UI. Loads list via GET /admin/settings (JSON API, same
 * session). PUT /admin/settings to save bulk updates.
 */
export default function AdminSettings() {
  const [settings, setSettings] = useState([]);
  const [dirty, setDirty] = useState({});
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [msg, setMsg] = useState(null);

  useEffect(() => {
    axios.defaults.withCredentials = true;
    axios.defaults.withXSRFToken = true;
    (async () => {
      try {
        const { data } = await axios.get('/admin/settings');
        setSettings(data.items || data);
      } catch (err) {
        setMsg('讀取失敗：' + (err.response?.data?.message || err.message));
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const onChange = (key, value) => setDirty({ ...dirty, [key]: value });

  const save = async () => {
    if (Object.keys(dirty).length === 0) return;
    setSaving(true); setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.put('/admin/settings', dirty);
      setMsg(`已儲存 ${Object.keys(dirty).length} 項變更`);
      // reload to reflect canonical values
      const { data } = await axios.get('/admin/settings');
      setSettings(data.items || data);
      setDirty({});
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
              <div key={s.key} className="p-5 grid grid-cols-1 md:grid-cols-3 gap-3">
                <div className="text-sm">
                  <code className="text-slate-700">{s.key}</code>
                  <div className="flex gap-2 mt-1">
                    <span className="text-xs text-slate-400">{s.type}</span>
                    {s.is_public && <span className="text-xs bg-green-100 text-green-700 px-1.5 rounded">public</span>}
                  </div>
                </div>
                <div className="md:col-span-2">
                  {s.type === 'bool' ? (
                    <input type="checkbox"
                           defaultChecked={s.value === '1' || s.value === 'true'}
                           onChange={(e) => onChange(s.key, e.target.checked ? '1' : '0')} />
                  ) : (
                    <input type={s.type === 'int' || s.type === 'float' ? 'number' : 'text'}
                           defaultValue={s.value}
                           onChange={(e) => onChange(s.key, e.target.value)}
                           className="w-full border border-slate-300 rounded px-3 py-2 text-sm" />
                  )}
                </div>
              </div>
            ))}
          </div>
        )}

        <div className="mt-6 flex items-center gap-3">
          <button onClick={save}
                  disabled={saving || Object.keys(dirty).length === 0}
                  className="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white px-5 py-2 rounded font-medium">
            {saving ? '儲存中...' : `儲存變更 (${Object.keys(dirty).length})`}
          </button>
          {msg && <span className="text-sm text-slate-600">{msg}</span>}
        </div>
      </div>
    </div>
  );
}
