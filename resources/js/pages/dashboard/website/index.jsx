import { Link } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';

const saved = iso => (iso ? 'Last saved ' + new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Showing the original text');

export default function WebsitePages({ pages }) {
  return (
    <>
      <p className="muted">Edit the text and pictures on each page of the website, in English and Khmer. News posts, coach profiles and prices have their own pages in the menu.</p>
      <div className="site-pages">
        {pages.map(p => (
          <article className="panel site-page" key={p.key}>
            <div className="site-page-head">
              <h2>{p.label}</h2>
              <span className="muted small">{saved(p.updated)}</span>
            </div>
            {p.description && <p className="muted">{p.description}</p>}
            <p className="site-page-sections">{p.sections.join(' · ')}</p>
            <div className="row-actions">
              <Link className="d-btn" href={`/dashboard/website/${p.key}`}>Edit</Link>
              <a className="d-btn ghost" href={p.url} target="_blank" rel="noopener">View ↗</a>
            </div>
          </article>
        ))}
      </div>
    </>
  );
}

WebsitePages.layout = page => <DashboardLayout title="Website pages">{page}</DashboardLayout>;
