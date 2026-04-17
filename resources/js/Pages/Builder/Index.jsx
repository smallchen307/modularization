import { useState, useMemo, useCallback } from 'react';
import axios from 'axios';

/**
 * Builder Web 控制台 — Phase 2 §3 六步標準流程：
 *   Step 1: 選網站類型
 *   Step 2: 選預設包（含 feature packs / modules / managed objects 等）
 *   Step 3: 插入額外模組
 *   Step 4: Build 前預覽
 *   Step 5: 建立專案
 *   Step 6: 建立完成
 */
export default function BuilderIndex({ presets = {}, catalog = {}, descriptions = {} }) {
  const [step, setStep] = useState(1);
  const [selectedPreset, setSelectedPreset] = useState(null);
  const [extraModules, setExtraModules] = useState({});
  const [resolved, setResolved] = useState(null);
  const [buildConfig, setBuildConfig] = useState({ name: 'my-project', path: '', bootstrap: true, admin_email: 'admin@example.com', admin_password: 'password' });
  const [buildResult, setBuildResult] = useState(null);
  const [building, setBuilding] = useState(false);

  const presetList = useMemo(() => Object.entries(presets).filter(([k]) => k !== 'minimal').map(([key, val]) => ({ key, ...val })), [presets]);
  const preset = selectedPreset ? presets[selectedPreset] : null;

  const allSelectedModules = useMemo(() => {
    const base = preset?.modules || [];
    const extras = Object.entries(extraModules).filter(([, v]) => v).map(([k]) => k);
    return [...new Set([...base, ...extras])];
  }, [preset, extraModules]);

  const doResolve = useCallback(async (modules) => {
    try {
      axios.defaults.withCredentials = true;
      axios.defaults.withXSRFToken = true;
      await axios.get('/sanctum/csrf-cookie');
      const { data } = await axios.post('/__builder/resolve', { modules });
      setResolved(data);
    } catch (err) {
      setResolved({ resolved: modules, auto_added: [], total: modules.length, errors: [err.message] });
    }
  }, []);

  const doBuild = async () => {
    setBuilding(true);
    setBuildResult(null);
    try {
      await axios.get('/sanctum/csrf-cookie');
      const { data } = await axios.post('/__builder/build', {
        preset: selectedPreset,
        modules: allSelectedModules,
        path: buildConfig.path || buildConfig.name,
        name: buildConfig.name,
        bootstrap: buildConfig.bootstrap,
        admin_email: buildConfig.admin_email,
        admin_password: buildConfig.admin_password,
      });
      setBuildResult(data);
      if (data.ok) setStep(6);
    } catch (err) {
      setBuildResult({ ok: false, error: err.response?.data?.error || err.message, output: '' });
    } finally {
      setBuilding(false);
    }
  };

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="bg-white border-b border-slate-200">
        <div className="max-w-5xl mx-auto px-6 py-5 flex items-center justify-between">
          <div>
            <h1 className="text-xl font-bold text-slate-900">Builder 控制台</h1>
            <p className="text-xs text-slate-500">選網站類型 → 套預設包 → 插入額外模組 → 預覽 → 建立</p>
          </div>
          <StepIndicator current={step} />
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-6 py-8">
        {step === 1 && (
          <Step1 presets={presetList} onSelect={(key) => { setSelectedPreset(key); setExtraModules({}); setResolved(null); setStep(2); }} />
        )}
        {step === 2 && preset && (
          <Step2 preset={preset} presetKey={selectedPreset} descriptions={descriptions}
                 onBack={() => setStep(1)}
                 onNext={() => { doResolve(allSelectedModules); setStep(3); }} />
        )}
        {step === 3 && preset && (
          <Step3 preset={preset} catalog={catalog} descriptions={descriptions}
                 extraModules={extraModules} resolved={resolved}
                 onToggle={(code) => {
                   const next = { ...extraModules, [code]: !extraModules[code] };
                   setExtraModules(next);
                   const all = [...new Set([...(preset.modules || []), ...Object.entries(next).filter(([,v])=>v).map(([k])=>k)])];
                   doResolve(all);
                 }}
                 onBack={() => setStep(2)}
                 onNext={() => setStep(4)} />
        )}
        {step === 4 && preset && (
          <Step4 preset={preset} presetKey={selectedPreset} resolved={resolved}
                 allModules={allSelectedModules} descriptions={descriptions}
                 onBack={() => setStep(3)} onNext={() => setStep(5)} />
        )}
        {step === 5 && (
          <Step5 config={buildConfig} onChange={setBuildConfig}
                 building={building} buildResult={buildResult}
                 onBack={() => setStep(4)} onBuild={doBuild} />
        )}
        {step === 6 && buildResult && (
          <Step6 result={buildResult} config={buildConfig} presetKey={selectedPreset} />
        )}
      </main>
    </div>
  );
}

function StepIndicator({ current }) {
  const labels = ['類型', '預設包', '模組', '預覽', '建立', '完成'];
  return (
    <div className="flex gap-1">
      {labels.map((l, i) => (
        <span key={i} className={`text-xs px-2 py-1 rounded ${i + 1 === current ? 'bg-indigo-600 text-white' : i + 1 < current ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-400'}`}>
          {i + 1}. {l}
        </span>
      ))}
    </div>
  );
}

// ── Step 1 ──
function Step1({ presets, onSelect }) {
  const typeIcons = { 'brand-site': '🏢', blog: '📝', shop: '🛒', 'booking-service': '📅', member: '👤', admin: '⚙️', automation: '🔄' };
  return (
    <div>
      <h2 className="text-2xl font-bold text-slate-900 mb-2">Step 1：選網站類型</h2>
      <p className="text-slate-600 mb-6">你要做的是哪一類網站？</p>
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        {presets.map((p) => (
          <button key={p.key} onClick={() => onSelect(p.key)}
                  className="text-left bg-white rounded-lg border border-slate-200 p-5 hover:border-indigo-400 hover:shadow-md transition">
            <div className="text-3xl mb-3">{typeIcons[p.website_type] || '📦'}</div>
            <h3 className="font-semibold text-slate-900">{p.website_type}</h3>
            <p className="text-sm text-slate-600 mt-1">{p.description}</p>
            <div className="mt-3 flex gap-2 flex-wrap">
              {(p.feature_packs || []).map((fp) => (
                <span key={fp.key} className="text-xs bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded">{fp.label}</span>
              ))}
            </div>
            <p className="text-xs text-slate-400 mt-2">{p.modules?.length || 0} modules</p>
          </button>
        ))}
      </div>
    </div>
  );
}

// ── Step 2 ──
function Step2({ preset, presetKey, descriptions, onBack, onNext }) {
  return (
    <div>
      <h2 className="text-2xl font-bold text-slate-900 mb-2">Step 2：預設包詳情</h2>
      <p className="text-slate-600 mb-6">
        <span className="font-mono text-indigo-600">{presetKey}</span> · {preset.description}
      </p>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-2">功能包</h3>
          {(preset.feature_packs || []).map((fp) => (
            <div key={fp.key} className="bg-white rounded border border-slate-200 p-3 mb-2">
              <div className="font-medium text-slate-800">{fp.label}</div>
              <div className="text-xs text-slate-500">{fp.description}</div>
              <div className="flex flex-wrap gap-1 mt-1">{fp.modules.map((m) => <code key={m} className="text-xs bg-slate-100 px-1 rounded">{m}</code>)}</div>
            </div>
          ))}
        </div>
        <div>
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-2">預設模組 ({preset.modules?.length})</h3>
          <ul className="space-y-1 mb-4">
            {(preset.modules || []).map((m) => (
              <li key={m} className="text-sm flex items-center gap-2">
                <span className="w-2 h-2 bg-indigo-500 rounded-full inline-block" />
                <code className="font-mono">{m}</code>
                {descriptions[m] && <span className="text-xs text-slate-400">— {descriptions[m]}</span>}
              </li>
            ))}
          </ul>
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-2">標的物</h3>
          <ul className="space-y-1">
            {(preset.managed_objects || []).map((o) => (
              <li key={o.key} className="text-sm">
                <span className="font-medium">{o.label}</span>
                <span className="text-xs text-slate-400 ml-2">{o.key}</span>
                {o.planned && <span className="text-xs bg-amber-100 text-amber-700 px-1 ml-1 rounded">規劃中</span>}
              </li>
            ))}
          </ul>
        </div>
      </div>

      <div className="mt-6 flex gap-3">
        <button onClick={onBack} className="px-4 py-2 border border-slate-300 rounded text-slate-700 hover:bg-slate-50">← 上一步</button>
        <button onClick={onNext} className="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-medium">下一步 →</button>
      </div>
    </div>
  );
}

// ── Step 3 ──
function Step3({ preset, catalog, descriptions, extraModules, resolved, onToggle, onBack, onNext }) {
  const presetSet = new Set(preset.modules || []);
  const optional = preset.optional_modules || [];
  const remaining = Object.keys(catalog).filter((c) => !presetSet.has(c) && !optional.includes(c));

  return (
    <div>
      <h2 className="text-2xl font-bold text-slate-900 mb-2">Step 3：插入額外模組</h2>
      <p className="text-slate-600 mb-6">預設包已勾選；你可以加裝推薦或其他模組。</p>

      {optional.length > 0 && (
        <div className="mb-6">
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-2">推薦加裝</h3>
          <div className="flex flex-wrap gap-2">
            {optional.map((m) => (
              <label key={m} className={`flex items-center gap-2 px-3 py-2 rounded border cursor-pointer text-sm ${extraModules[m] ? 'bg-indigo-50 border-indigo-300' : 'bg-white border-slate-200 hover:border-indigo-200'}`}>
                <input type="checkbox" checked={!!extraModules[m]} onChange={() => onToggle(m)} />
                <span className="font-mono">{m}</span>
                {descriptions[m] && <span className="text-xs text-slate-400">{descriptions[m]}</span>}
              </label>
            ))}
          </div>
        </div>
      )}

      {remaining.length > 0 && (
        <details className="mb-6">
          <summary className="text-sm text-slate-500 cursor-pointer hover:text-slate-700">其他可用模組 ({remaining.length})</summary>
          <div className="flex flex-wrap gap-2 mt-2">
            {remaining.map((m) => (
              <label key={m} className={`flex items-center gap-2 px-3 py-2 rounded border cursor-pointer text-sm ${extraModules[m] ? 'bg-indigo-50 border-indigo-300' : 'bg-white border-slate-200'}`}>
                <input type="checkbox" checked={!!extraModules[m]} onChange={() => onToggle(m)} />
                <span className="font-mono">{m}</span>
              </label>
            ))}
          </div>
        </details>
      )}

      {resolved && (
        <div className="bg-slate-100 rounded p-4 text-sm mb-6">
          <div className="font-medium text-slate-800">依賴解析：{resolved.total} 模組（含自動帶入 {resolved.auto_added?.length || 0}）</div>
          {resolved.auto_added?.length > 0 && (
            <p className="text-xs text-slate-500 mt-1">Auto: {resolved.auto_added.join(', ')}</p>
          )}
          {resolved.errors?.length > 0 && (
            <p className="text-xs text-red-600 mt-1">{resolved.errors.join('; ')}</p>
          )}
        </div>
      )}

      <div className="flex gap-3">
        <button onClick={onBack} className="px-4 py-2 border border-slate-300 rounded text-slate-700 hover:bg-slate-50">← 上一步</button>
        <button onClick={onNext} className="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-medium">下一步 →</button>
      </div>
    </div>
  );
}

// ── Step 4 ──
function Step4({ preset, presetKey, resolved, allModules, descriptions, onBack, onNext }) {
  return (
    <div>
      <h2 className="text-2xl font-bold text-slate-900 mb-2">Step 4：Build 前預覽</h2>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div className="bg-white rounded-lg border border-slate-200 p-5">
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-3">專案摘要</h3>
          <dl className="space-y-2 text-sm">
            <DL label="Website Type" value={preset.website_type} />
            <DL label="Preset" value={presetKey} />
            <DL label="Modules" value={`${resolved?.total ?? allModules.length} 個`} />
            <DL label="Feature Packs" value={(preset.feature_packs || []).map((fp) => fp.label).join(', ') || '(none)'} />
          </dl>
        </div>

        <div className="bg-white rounded-lg border border-slate-200 p-5">
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-3">入口 & 標的物</h3>
          <p className="text-xs text-slate-500 mb-2">Public entries:</p>
          <ul className="space-y-0.5 mb-3">
            {(preset.public_entries || []).map((e, i) => (
              <li key={i} className="text-sm">
                <code className={`font-mono ${e.planned ? 'text-slate-400' : 'text-indigo-600'}`}>{e.path}</code>
                <span className="text-xs text-slate-400 ml-1">{e.label}</span>
              </li>
            ))}
          </ul>
          <p className="text-xs text-slate-500 mb-2">Admin entries:</p>
          <ul className="space-y-0.5">
            {(preset.admin_entries || []).map((e, i) => (
              <li key={i} className="text-sm">
                <code className={`font-mono ${e.planned ? 'text-slate-400' : 'text-indigo-600'}`}>{e.path}</code>
                <span className="text-xs text-slate-400 ml-1">{e.label}</span>
              </li>
            ))}
          </ul>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div className="bg-white rounded-lg border border-slate-200 p-5">
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-3">Seed Data</h3>
          <ul className="space-y-1 text-sm">
            {(preset.seeders || []).map((s, i) => (
              <li key={i} className={s.planned ? 'text-slate-400' : ''}>
                {s.planned ? '⊘' : '▸'} {s.creates}
              </li>
            ))}
          </ul>
          <p className="text-xs text-slate-500 mt-2">+ admin@example.com 帳號（自動建立）</p>
        </div>

        <div className="bg-white rounded-lg border border-slate-200 p-5">
          <h3 className="text-sm uppercase tracking-widest text-slate-500 mb-3">驗收 Checklist</h3>
          <ol className="list-decimal list-inside space-y-1 text-sm">
            {(preset.acceptance || []).map((a, i) => (
              <li key={i} className={a.planned ? 'text-slate-400' : ''}>
                {a.step} → <span className="text-slate-500">{a.expected}</span>
              </li>
            ))}
          </ol>
        </div>
      </div>

      <div className="flex gap-3">
        <button onClick={onBack} className="px-4 py-2 border border-slate-300 rounded text-slate-700 hover:bg-slate-50">← 上一步</button>
        <button onClick={onNext} className="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-medium">設定並建立 →</button>
      </div>
    </div>
  );
}

// ── Step 5 ──
function Step5({ config, onChange, building, buildResult, onBack, onBuild }) {
  const set = (k, v) => onChange({ ...config, [k]: v });
  return (
    <div>
      <h2 className="text-2xl font-bold text-slate-900 mb-2">Step 5：建立專案</h2>
      <div className="max-w-lg space-y-4 mb-6">
        <Field label="專案名稱" value={config.name} onChange={(v) => set('name', v)} />
        <Field label="目標路徑（相對或絕對）" value={config.path} onChange={(v) => set('path', v)}
               placeholder={config.name || 'my-project'} />
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={config.bootstrap} onChange={(e) => set('bootstrap', e.target.checked)} />
          Bootstrap（composer install + npm build + migrate + seed + admin）
        </label>
        <Field label="Admin Email" value={config.admin_email} onChange={(v) => set('admin_email', v)} />
        <Field label="Admin Password" value={config.admin_password} onChange={(v) => set('admin_password', v)} type="password" />
      </div>

      {buildResult && !buildResult.ok && (
        <div className="bg-red-50 border border-red-200 rounded p-4 mb-4 text-sm text-red-700">
          <p className="font-semibold">建立失敗</p>
          <p>{buildResult.error}</p>
          {buildResult.output && <pre className="mt-2 text-xs bg-red-100 p-2 rounded overflow-x-auto whitespace-pre-wrap">{buildResult.output}</pre>}
        </div>
      )}

      <div className="flex gap-3">
        <button onClick={onBack} className="px-4 py-2 border border-slate-300 rounded text-slate-700 hover:bg-slate-50">← 上一步</button>
        <button onClick={onBuild} disabled={building}
                className="px-8 py-3 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded-lg font-bold text-lg shadow">
          {building ? '建立中...' : '🚀 建立專案'}
        </button>
      </div>
    </div>
  );
}

// ── Step 6 ──
function Step6({ result, config, presetKey }) {
  const port = 8090;
  return (
    <div>
      <h2 className="text-2xl font-bold text-green-700 mb-4">✅ 專案建立完成</h2>

      <div className="bg-white rounded-lg border border-slate-200 p-6 mb-6 max-w-lg">
        <dl className="space-y-2 text-sm">
          <DL label="專案路徑" value={result.target} />
          <DL label="Preset" value={presetKey} />
          <DL label="Admin" value={`${config.admin_email} / ${config.admin_password}`} />
        </dl>
      </div>

      <div className="bg-slate-100 rounded p-4 mb-6">
        <p className="text-sm font-medium text-slate-800 mb-2">下一步：</p>
        <pre className="text-xs text-slate-700 whitespace-pre-wrap">
{`cd ${result.target}
php artisan serve --port=${port}

# 然後打開：
# http://127.0.0.1:${port}/          首頁
# http://127.0.0.1:${port}/login     登入
# http://127.0.0.1:${port}/_modules  模組檢查
# http://127.0.0.1:${port}/_architecture  架構總覽`}
        </pre>
      </div>

      {result.output && (
        <details className="mb-6">
          <summary className="text-sm text-slate-500 cursor-pointer hover:text-slate-700">Build Log</summary>
          <pre className="mt-2 text-xs bg-slate-100 p-3 rounded overflow-x-auto whitespace-pre-wrap max-h-96">{result.output}</pre>
        </details>
      )}
    </div>
  );
}

// ── 共用元件 ──
function DL({ label, value }) {
  return (
    <div className="flex justify-between">
      <dt className="text-slate-500">{label}</dt>
      <dd className="font-mono text-slate-900">{value}</dd>
    </div>
  );
}

function Field({ label, value, onChange, placeholder = '', type = 'text' }) {
  return (
    <label className="block text-sm">
      <span className="text-slate-700">{label}</span>
      <input type={type} value={value} onChange={(e) => onChange(e.target.value)}
             placeholder={placeholder}
             className="mt-1 block w-full border border-slate-300 rounded px-3 py-2" />
    </label>
  );
}
