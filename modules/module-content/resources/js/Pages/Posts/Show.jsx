export default function PostsShow({ post, related = [] }) {
  const fmt = (iso) => iso ? new Date(iso).toLocaleDateString('zh-TW', { year: 'numeric', month: 'long', day: 'numeric' }) : '';

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-3xl mx-auto px-6 py-4 text-sm">
          <a href="/posts" className="text-slate-500 hover:text-indigo-600">← 返回文章列表</a>
        </div>
      </header>

      <article className="max-w-3xl mx-auto px-6 py-12 bg-white">
        {post.category && (
          <a href={`/posts?category_id=${post.category.id}`}
             className="inline-block text-xs text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded mb-4">
            {post.category.name}
          </a>
        )}
        <h1 className="text-4xl font-bold text-slate-900 mb-3">{post.title}</h1>
        <p className="text-sm text-slate-400 mb-8">{fmt(post.published_at)}</p>

        {post.excerpt && (
          <p className="text-lg text-slate-600 border-l-4 border-indigo-200 pl-4 mb-8">
            {post.excerpt}
          </p>
        )}

        <div className="prose prose-slate max-w-none"
             dangerouslySetInnerHTML={{ __html: post.body }} />
      </article>

      {related.length > 0 && (
        <section className="max-w-3xl mx-auto px-6 pb-16">
          <h2 className="text-sm uppercase tracking-widest text-slate-500 mb-4">相關文章</h2>
          <ul className="space-y-3">
            {related.map((p) => (
              <li key={p.id}>
                <a href={`/posts/${p.slug}`}
                   className="block bg-white rounded border border-slate-200 p-4 hover:border-indigo-300 transition">
                  <div className="font-medium text-slate-900">{p.title}</div>
                  {p.excerpt && <div className="text-sm text-slate-500 mt-1">{p.excerpt}</div>}
                </a>
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  );
}
