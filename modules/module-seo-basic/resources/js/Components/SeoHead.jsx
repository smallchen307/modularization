import { Head } from '@inertiajs/react';

/**
 * Renders SEO <head> tags using Inertia's Head component.
 * Props: title, description, ogImage (URL string), canonical (URL string).
 *
 * NOTE: Inertia::share('seoMeta') integration is deferred to a future stage.
 * See module.json navigation[0].note for details.
 */
export default function SeoHead({ title, description, ogImage, canonical }) {
    return (
        <Head>
            {title && <title>{title}</title>}
            {description && <meta name="description" content={description} />}
            {ogImage && <meta property="og:image" content={ogImage} />}
            {canonical && <link rel="canonical" href={canonical} />}
        </Head>
    );
}
