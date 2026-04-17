import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminProducts() {
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ name: '', slug: '', description: '', is_active: true });
  const [msg, setMsg] = useState(null);

  const load = async () => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      // Use admin orders endpoint pattern — products need a dedicated admin endpoint
      // For now, query via public /products Inertia page's server-side or direct model
      // Workaround: the crud-pages generic API /api/products doesn't exist yet.
      // We'll use a lightweight approach: query the public products API-style.
      const { data } = await axios.get('/products', { headers: { 'X-Inertia': 'true', 'X-Inertia-Version': '' } });
      // Inertia returns page component data — extract products from props
      const items = data?.props?.items || [];
      setProducts(items);
    } catch {
      // Fallback: just show empty
      setProducts([]);
    }
    setLoading(false);
  };

  useEffect(() => { load(); }, []);

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="mb-6">
          <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
          <h1 className="text-2xl font-bold text-slate-900">商品管理</h1>
          <p className="text-sm text-slate-500">{products.length} 件商品</p>
        </header>

        {msg && <div className="bg-blue-50 border border-blue-200 rounded p-3 mb-4 text-sm">{msg}</div>}

        {loading ? <p className="text-slate-400">載入中...</p> : (
          <div className="bg-white rounded-lg border border-slate-200 overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3 text-left">ID</th>
                  <th className="px-4 py-3 text-left">名稱</th>
                  <th className="px-4 py-3">slug</th>
                  <th className="px-4 py-3">規格數</th>
                  <th className="px-4 py-3">狀態</th>
                  <th className="px-4 py-3 text-right">操作</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {products.map((p) => (
                  <tr key={p.id} className="hover:bg-slate-50">
                    <td className="px-4 py-3">{p.id}</td>
                    <td className="px-4 py-3 font-medium">{p.name}</td>
                    <td className="px-4 py-3 font-mono text-xs text-slate-500">{p.slug}</td>
                    <td className="px-4 py-3 text-center">{p.variants?.length || 0}</td>
                    <td className="px-4 py-3 text-center">
                      <span className={`text-xs px-2 py-0.5 rounded ${p.is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500'}`}>
                        {p.is_active ? '上架' : '下架'}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <a href={`/products/${p.slug}`} className="text-indigo-600 hover:underline text-xs">前台預覽</a>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <p className="mt-6 text-xs text-slate-400">
          商品新增/編輯/刪除 API 目前需要 module-crud-pages 加上 Product 的 ResourceManifest 後才能啟用完整 CRUD。
          現階段可透過 artisan tinker 或 API 直接操作。
        </p>
      </div>
    </div>
  );
}
