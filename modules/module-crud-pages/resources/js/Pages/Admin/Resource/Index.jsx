import { useEffect, useState } from 'react';
import axios from 'axios';

/**
 * 通用 Admin CRUD 列表頁 — 由 ResourceManifest 驅動。
 * 任何在 ResourceRegistry 註冊的 resource 都能自動取得此頁。
 */
export default function ResourceIndex({ resourceKey, manifest }) {
  const [items, setItems] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);

  const fields = manifest?.fields || {};
  const visibleFields = Object.entries(fields).filter(([, spec]) => spec.type !== 'text');
  const perPage = manifest?.perPage || 20;

  const load = async (p = 1) => {
    setLoading(true); setMsg(null);
    try {
      axios.defaults.withCredentials = true;
      axios.defaults.withXSRFToken = true;
      const { data } = await axios.get(`/api/${resourceKey}`, { params: { page: p, per_page: perPage } });
      setItems(data.items || []);
      setTotal(data.total || 0);
      setPage(data.page || p);
      setLastPage(Math.ceil((data.total || 0) / perPage) || 1);
    } catch (err) {
      setMsg('載入失敗：' + (err.response?.data?.message || err.message));
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); }, []);

  const doDelete = async (id) => {
    if (!confirm('確定刪除？')) return;
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.delete(`/api/${resourceKey}/${id}`);
      load(page);
    } catch (err) {
      setMsg('刪除失敗：' + (err.response?.data?.message || err.message));
    }
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-6xl mx-auto">
        <header className="flex items-center justify-between mb-6">
          <div>
            <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
            <h1 className="text-2xl font-bold text-slate-900">{manifest?.label || resourceKey} 管理</h1>
            <p className="text-sm text-slate-500">共 {total} 筆</p>
          </div>
          <a href={`/admin/panel/resources/${resourceKey}/create`}
             className="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded font-medium">
            + 新增
          </a>
        </header>

        {msg && <div className="bg-red-50 border border-red-200 rounded p-3 mb-4 text-sm text-red-700">{msg}</div>}

        {loading ? (
          <p className="text-slate-400">載入中...</p>
        ) : items.length === 0 ? (
          <p className="text-slate-400 italic">尚無資料</p>
        ) : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-3 text-left">ID</th>
                  {visibleFields.map(([name, spec]) => (
                    <th key={name} className="px-4 py-3 text-left">{name}</th>
                  ))}
                  <th className="px-4 py-3 text-right">操作</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((item) => (
                  <tr key={item.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3 text-slate-700">{item.id}</td>
                    {visibleFields.map(([name]) => (
                      <td key={name} className="px-4 py-3 text-slate-700 max-w-xs truncate">
                        {renderCell(item[name], fields[name]?.type)}
                      </td>
                    ))}
                    <td className="px-4 py-3 text-right space-x-2">
                      <a href={`/admin/panel/resources/${resourceKey}/${item.id}/edit`}
                         className="text-indigo-600 hover:underline text-xs">編輯</a>
                      <button onClick={() => doDelete(item.id)}
                              className="text-red-500 hover:underline text-xs">刪除</button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {lastPage > 1 && (
          <nav className="flex justify-center gap-2 mt-6 text-sm">
            {page > 1 && <button onClick={() => load(page - 1)} className="px-3 py-1 border rounded hover:bg-slate-100">← 上一頁</button>}
            <span className="px-3 py-1 text-slate-500">第 {page} / {lastPage} 頁</span>
            {page < lastPage && <button onClick={() => load(page + 1)} className="px-3 py-1 border rounded hover:bg-slate-100">下一頁 →</button>}
          </nav>
        )}
      </div>
    </div>
  );
}

function renderCell(value, type) {
  if (value === null || value === undefined) return '—';
  if (type === 'boolean' || typeof value === 'boolean') return value ? '✓' : '✗';
  if (typeof value === 'object') return JSON.stringify(value).slice(0, 60);
  return String(value).slice(0, 100);
}
