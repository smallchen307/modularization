import { useState } from 'react';

export default function FaqIndex({ categories = [], faqs = [] }) {
  const [openId, setOpenId] = useState(null);

  const grouped = categories.length
    ? categories.map((cat) => ({
        ...cat,
        items: faqs.filter((f) => f.category_id === cat.id),
      }))
    : [{ id: null, name: '', items: faqs }];

  const toggle = (id) => setOpenId((cur) => (cur === id ? null : id));

  return (
    <div className="min-h-screen bg-gray-50 px-4 py-12">
      <div className="max-w-3xl mx-auto">
        <h1 className="text-3xl font-bold text-gray-900 mb-8">常見問題</h1>

        {faqs.length === 0 && (
          <p className="text-gray-500">目前沒有 FAQ 項目。</p>
        )}

        {grouped.map((group) => (
          <section key={group.id ?? 'uncategorized'} className="mb-8">
            {group.name && (
              <h2 className="text-xl font-semibold text-gray-800 mb-3 border-b pb-2">{group.name}</h2>
            )}

            <div className="bg-white rounded-lg shadow divide-y">
              {group.items.map((faq) => {
                const open = openId === faq.id;
                return (
                  <div key={faq.id}>
                    <button
                      type="button"
                      onClick={() => toggle(faq.id)}
                      aria-expanded={open}
                      className="w-full text-left px-5 py-4 flex items-center justify-between hover:bg-gray-50"
                    >
                      <span className="font-medium text-gray-900">{faq.question}</span>
                      <span className="text-gray-400 ml-3">{open ? '−' : '+'}</span>
                    </button>
                    {open && (
                      <div
                        className="px-5 pb-5 text-gray-700 prose max-w-none"
                        dangerouslySetInnerHTML={{ __html: faq.answer }}
                      />
                    )}
                  </div>
                );
              })}
            </div>
          </section>
        ))}
      </div>
    </div>
  );
}
