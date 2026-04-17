import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminWorkflows() {
  const [workflows, setWorkflows] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    axios.defaults.withCredentials = true;
    axios.get('/admin/panel/workflows/api').then(({data}) => setWorkflows(data.items || [])).catch(() => {}).finally(() => setLoading(false));
  }, []);

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">工作流狀態總覽</h1>
          <p className="text-sm text-slate-500">已在 WorkflowRegistry 註冊的狀態機</p>
        </header>
        {loading ? <p className="text-slate-400">載入中...</p> : workflows.length === 0 ? (
          <p className="text-slate-400 italic">尚未註冊任何 workflow。可在 AppServiceProvider 或模組的 boot() 裡呼叫 WorkflowRegistry::register()。</p>
        ) : (
          <div className="space-y-4">
            {workflows.map((w) => (
              <div key={w.key} className="bg-white rounded-lg border border-slate-200 p-5">
                <h3 className="font-semibold text-slate-900 font-mono">{w.key}</h3>
                <p className="text-xs text-slate-500 mt-1">state_field: {w.state_field} · initial: {w.initial_state}</p>
                <div className="mt-3">
                  <p className="text-xs uppercase tracking-wide text-slate-500 mb-1">Transitions</p>
                  <div className="space-y-1">
                    {(w.transitions || []).map((t, i) => (
                      <div key={i} className="text-sm font-mono text-slate-700">
                        {Array.isArray(t.from) ? t.from.join('|') : t.from} → <span className="text-indigo-600">{t.to}</span>
                        {t.label && <span className="text-xs text-slate-400 ml-2">({t.label})</span>}
                        {t.permission && <span className="text-xs bg-amber-100 text-amber-700 px-1 ml-1 rounded">需 {t.permission}</span>}
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
