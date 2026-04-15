import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import './app.css';

// Inertia page resolver — looks up a page name like "Auth/Login" first in the
// project's own Pages dir, then falls back to any module that ships
// `resources/js/Pages/<Name>.jsx`. Modules and the host project share one
// flat namespace; collisions are won by the host project (intentional).
const projectPages = import.meta.glob('./Pages/**/*.jsx');
const modulePages  = import.meta.glob('../../modules/*/resources/js/Pages/**/*.jsx');

const moduleByName = {};
for (const [path, loader] of Object.entries(modulePages)) {
  // path = ../../modules/module-foo/resources/js/Pages/Foo/Bar.jsx
  const m = path.match(/\/Pages\/(.+)\.jsx$/);
  if (m) moduleByName[m[1]] = loader;
}

createInertiaApp({
  resolve: async (name) => {
    const projectKey = `./Pages/${name}.jsx`;
    if (projectPages[projectKey]) return await projectPages[projectKey]();
    if (moduleByName[name])       return await moduleByName[name]();
    throw new Error(`Inertia page "${name}" not found in project or any installed module.`);
  },
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
});
