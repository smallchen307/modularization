import { useEffect, useState } from 'react';
import axios from 'axios';

export default function AdminFiles() {
  const [files, setFiles] = useState([]);
  const [loading, setLoading] = useState(true);
  const [msg, setMsg] = useState(null);
  const [uploading, setUploading] = useState(false);

  const load = async () => {
    setLoading(true);
    try {
      axios.defaults.withCredentials = true;
      const { data } = await axios.get('/api/files');
      setFiles(data.items || data || []);
    } catch (err) { setMsg('載入失敗：' + (err.response?.data?.message || err.message)); }
    finally { setLoading(false); }
  };

  useEffect(() => { load(); }, []);

  const upload = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setUploading(true); setMsg(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      const fd = new FormData();
      fd.append('file', file);
      await axios.post('/api/files', fd);
      setMsg('上傳成功');
      load();
    } catch (err) { setMsg('上傳失敗：' + (err.response?.data?.message || err.message)); }
    finally { setUploading(false); }
  };

  const doDelete = async (id) => {
    if (!confirm('確定刪除？')) return;
    try { await axios.get('/sanctum/csrf-cookie'); await axios.delete(`/api/files/${id}`); load(); }
    catch (err) { setMsg('刪除失敗'); }
  };

  return (
    <div className="min-h-screen bg-slate-50 p-6">
      <div className="max-w-5xl mx-auto">
        <header className="flex items-center justify-between mb-6">
          <div>
            <a href="/_modules" className="text-xs text-slate-400 hover:text-indigo-600">← /_modules</a>
            <h1 className="text-2xl font-bold text-slate-900">檔案管理</h1>
          </div>
          <label className={`bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded cursor-pointer ${uploading ? 'opacity-50' : ''}`}>
            {uploading ? '上傳中...' : '+ 上傳檔案'}
            <input type="file" className="hidden" onChange={upload} disabled={uploading} />
          </label>
        </header>

        {msg && <div className="bg-blue-50 border border-blue-200 rounded p-3 mb-4 text-sm">{msg}</div>}

        {loading ? <p className="text-slate-400">載入中...</p> : files.length === 0 ? <p className="text-slate-400 italic">尚無檔案</p> : (
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            {files.map((f) => (
              <div key={f.id} className="bg-white rounded-lg border border-slate-200 p-3">
                <div className="aspect-square bg-slate-100 rounded flex items-center justify-center text-3xl mb-2">
                  {f.mime?.startsWith('image/') ? '🖼' : '📄'}
                </div>
                <p className="text-xs text-slate-700 truncate">{f.original_name || f.url?.split('/').pop()}</p>
                <p className="text-xs text-slate-400">{f.mime} · {f.size ? Math.round(f.size/1024)+'KB' : ''}</p>
                <div className="mt-2 flex gap-2">
                  {f.url && <a href={f.url} target="_blank" className="text-indigo-600 hover:underline text-xs">開啟</a>}
                  <button onClick={() => doDelete(f.id)} className="text-red-500 hover:underline text-xs">刪除</button>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
