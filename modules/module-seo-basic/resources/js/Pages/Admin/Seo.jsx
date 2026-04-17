import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminSeo() {
  const [routes, setRoutes] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ title: '', description: '', og_image: '' });
  const [msg, setMsg] = useState(null);

  const commonRoutes = ['/', '/posts', '/faq', '/products', '/services', '/contact'];

  useEffect(() => {
    setRoutes(commonRoutes.map(r => ({ routeKey: r, loaded: false })));
    setLoading(false);
  }, []);

  const loadMeta = async (routeKey) => {
    try {
      axios.defaults.withCredentials = true;
      const { data } = await axios.get(`/api/seo/${encodeURIComponent(routeKey)}`);
      return data.item || data;
    } catch { return null; }
  };

  const startEdit = async (routeKey) => {
    const meta = await loadMeta(routeKey);
    setForm({ title: meta?.title || '', description: meta?.description || '', og_image_file_id: meta?.og_image_file_id || '', canonical_url: meta?.canonical_url || '' });
    setEditing(routeKey);
  };

  const save = async () => {
    setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      await axios.put(`/api/seo/${encodeURIComponent(editing)}`, form);
      setMsg('已儲存');
      setEditing(null);
    } catch (err) { setMsg('儲存失敗：' + (err.response?.data?.message || err.message)); }
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-3xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">SEO Meta 管理</h1>
          <p className="text-sm text-slate-500">依路由設定 title / description / og:image</p>
        </header>

        {msg && <div className="bg-blue-50 border border-blue-200 rounded p-3 mb-4 text-sm">{msg}</div>}

        {editing && (
          <div className="bg-white rounded-lg border border-slate-200 p-6 mb-6 space-y-4">
            <h3 className="font-semibold">編輯 SEO: <code>{editing}</code></h3>
            <label className="block text-sm"><span className="text-slate-700">Title</span>
              <input value={form.title} onChange={e => setForm({...form, title: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
            <label className="block text-sm"><span className="text-slate-700">Description</span>
              <textarea rows={3} value={form.description} onChange={e => setForm({...form, description: e.target.value})} className="mt-1 w-full border rounded px-3 py-2" /></label>
            <label className="block text-sm"><span className="text-slate-700">OG Image File ID</span>
              <input value={form.og_image_file_id} onChange={e => setForm({...form, og_image_file_id: e.target.value})} placeholder="file ID（/api/files 上傳後取得）" className="mt-1 w-full border rounded px-3 py-2" /></label>
            <label className="block text-sm"><span className="text-slate-700">Canonical URL</span>
              <input value={form.canonical_url} onChange={e => setForm({...form, canonical_url: e.target.value})} placeholder="https://..." className="mt-1 w-full border rounded px-3 py-2" /></label>
            <div className="flex gap-3">
              <button onClick={save} className="bg-indigo-600 text-white px-5 py-2 rounded">儲存</button>
              <button onClick={() => setEditing(null)} className="border border-slate-300 px-4 py-2 rounded">取消</button>
            </div>
          </div>
        )}

        <div className="bg-white rounded-lg border border-slate-200 divide-y">
          {commonRoutes.map(r => (
            <div key={r} className="px-5 py-3 flex items-center justify-between hover:bg-slate-50">
              <code className="text-sm font-mono text-slate-700">{r}</code>
              <button onClick={() => startEdit(r)} className="text-indigo-600 hover:underline text-sm">編輯 SEO</button>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
