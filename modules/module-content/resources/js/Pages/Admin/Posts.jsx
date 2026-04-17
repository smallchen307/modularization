import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminPosts() {
  const [items, setItems] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ title: '', slug: '', excerpt: '', body: '', status: 'draft' });
  const [msg, setMsg] = useState(null);

  const load = async (p = 1) => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      const { data } = await axios.get('/admin/posts', { params: { page: p, per_page: 20 } });
      setItems(data.items || []); setTotal(data.total || 0); setPage(data.page || p);
    } catch (err) { setMsg('載入失敗'); }
    finally { setLoading(false); }
  };

  useEffect(() => { load(); }, []);

  const startCreate = () => { setEditing('new'); setForm({ title: '', slug: '', excerpt: '', body: '<p></p>', status: 'draft' }); };
  const startEdit = (item) => { setEditing(item.id); setForm({ title: item.title, slug: item.slug, excerpt: item.excerpt || '', body: item.body || '', status: item.status }); };
  const cancel = () => setEditing(null);

  const save = async () => {
    setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      if (editing === 'new') {
        await axios.post('/admin/posts', form);
        setMsg('已建立');
      } else {
        await axios.put(`/admin/posts/${editing}`, form);
        setMsg('已更新');
      }
      setEditing(null); load(page);
    } catch (err) { setMsg('儲存失敗：' + (err.response?.data?.message || err.message)); }
  };

  const doDelete = async (id) => {
    if (!confirm('確定刪除？')) return;
    try { await axios.get('/sanctum/csrf-cookie'); await axios.delete(`/admin/posts/${id}`); load(page); }
    catch (err) { setMsg('刪除失敗'); }
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="flex items-center justify-between mb-6">
          <div>
            <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
            <h1 className="text-2xl font-bold text-slate-900">文章管理</h1>
            <p className="text-sm text-slate-500">共 {total} 篇</p>
          </div>
          <button onClick={startCreate} className="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded">+ 新增文章</button>
        </header>

        {msg && <div className="bg-blue-50 border border-blue-200 rounded p-3 mb-4 text-sm text-blue-700">{msg}</div>}

        {editing !== null && (
          <div className="bg-white rounded-lg border border-slate-200 p-6 mb-6 space-y-4">
            <h3 className="font-semibold">{editing === 'new' ? '新增文章' : `編輯 #${editing}`}</h3>
            <div className="grid grid-cols-2 gap-4">
              <label className="block text-sm"><span className="text-slate-700">標題</span>
                <input value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} className="mt-1 w-full border rounded px-3 py-2" /></label>
              <label className="block text-sm"><span className="text-slate-700">Slug</span>
                <input value={form.slug} onChange={(e) => setForm({ ...form, slug: e.target.value })} className="mt-1 w-full border rounded px-3 py-2" /></label>
            </div>
            <label className="block text-sm"><span className="text-slate-700">摘要</span>
              <input value={form.excerpt} onChange={(e) => setForm({ ...form, excerpt: e.target.value })} className="mt-1 w-full border rounded px-3 py-2" /></label>
            <label className="block text-sm"><span className="text-slate-700">內文 (HTML)</span>
              <textarea rows={6} value={form.body} onChange={(e) => setForm({ ...form, body: e.target.value })} className="mt-1 w-full border rounded px-3 py-2 font-mono text-xs" /></label>
            <label className="block text-sm"><span className="text-slate-700">狀態</span>
              <select value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })} className="mt-1 border rounded px-3 py-2">
                <option value="draft">Draft</option><option value="published">Published</option><option value="archived">Archived</option>
              </select></label>
            <div className="flex gap-3">
              <button onClick={save} className="bg-indigo-600 text-white px-5 py-2 rounded">儲存</button>
              <button onClick={cancel} className="border border-slate-300 px-4 py-2 rounded">取消</button>
            </div>
          </div>
        )}

        {loading ? <p className="text-slate-400">載入中...</p> : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th className="px-4 py-3 text-left">ID</th><th className="px-4 py-3 text-left">標題</th><th className="px-4 py-3">slug</th><th className="px-4 py-3">狀態</th><th className="px-4 py-3">發布日</th><th className="px-4 py-3 text-right">操作</th></tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {items.map((p) => (
                  <tr key={p.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">{p.id}</td>
                    <td className="px-4 py-3 font-medium">{p.title}</td>
                    <td className="px-4 py-3 text-slate-500 font-mono text-xs">{p.slug}</td>
                    <td className="px-4 py-3 text-center">
                      <span className={`text-xs px-2 py-0.5 rounded ${p.status === 'published' ? 'bg-green-100 text-green-700' : p.status === 'archived' ? 'bg-slate-100 text-slate-500' : 'bg-amber-100 text-amber-700'}`}>{p.status}</span>
                    </td>
                    <td className="px-4 py-3 text-slate-500 text-xs">{p.published_at?.slice(0, 10) || '—'}</td>
                    <td className="px-4 py-3 text-right space-x-2">
                      <button onClick={() => startEdit(p)} className="text-indigo-600 hover:underline text-xs">編輯</button>
                      <button onClick={() => doDelete(p.id)} className="text-red-500 hover:underline text-xs">刪除</button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
