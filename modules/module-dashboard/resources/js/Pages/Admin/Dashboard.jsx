import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminDashboard() {
  const [cards, setCards] = useState([]);
  const [loading, setLoading] = useState(true);
  const [err, setErr] = useState(null);

  useEffect(() => {
    axios.defaults.withCredentials = true;
    axios.defaults.withXSRFToken = true;
    (async () => {
      try {
        const { data } = await axios.get('/api/dashboard/stats');
        // Normalize: accept data.cards / data.items / top-level array, ignore anything else
        const raw = data?.cards ?? data?.items ?? data;
        setCards(Array.isArray(raw) ? raw : []);
      } catch (e) {
        setErr(e.response?.status === 403
          ? '此帳號沒有查看儀表板權限（需要某些 *:view permission）'
          : '讀取失敗：' + (e.response?.data?.message || e.message));
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const quickLinks = [
    { path: '/_modules',      label: '模組 runtime 檢查' },
    { path: '/_architecture', label: '專案架構總覽' },
    { path: '/admin/panel/settings', label: '系統設定' },
  ];

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-6xl mx-auto">
        <header className="mb-6">
          <h1 className="text-2xl font-bold text-slate-900">管理儀表板</h1>
          <p className="text-sm text-slate-500 mt-1">即時指標 · 透過 DashboardRegistry 註冊</p>
        </header>

        {loading ? (
          <p className="text-slate-400">載入中...</p>
        ) : err ? (
          <div className="bg-red-50 border border-red-200 rounded-lg p-4 text-red-700 text-sm">{err}</div>
        ) : cards.length === 0 ? (
          <p className="text-slate-400 italic">尚無儀表板卡片 — 其他模組可透過 <code>DashboardRegistry::registerCard()</code> 註冊</p>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            {cards.map((c) => (
              <div key={c.key} className="bg-white rounded-lg shadow-sm border border-slate-200 p-5">
                <div className="text-xs uppercase tracking-wide text-slate-500">{c.label || c.key}</div>
                <div className="text-3xl font-bold text-slate-900 mt-2">
                  {typeof c.value === 'number' ? c.value.toLocaleString() : (c.value ?? '—')}
                </div>
                {c.group && <div className="text-xs text-indigo-500 mt-2">{c.group}</div>}
              </div>
            ))}
          </div>
        )}

        <section>
          <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-3">快速導覽</h2>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
            {quickLinks.map((l) => (
              <a key={l.path} href={l.path}
                 className="bg-white border border-slate-200 rounded px-4 py-3 hover:border-indigo-300 transition">
                <div className="font-mono text-xs text-slate-400">{l.path}</div>
                <div className="text-sm text-slate-800">{l.label}</div>
              </a>
            ))}
          </div>
        </section>
      </div>
    </div>
  );
}
