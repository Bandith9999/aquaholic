import { Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { fmtDay } from '@/components/dashboard/fields';

export default function NewsIndex({ posts }) {
  const remove = p => { if (confirm(`Delete “${p.title}”?`)) router.delete(`/dashboard/news/${p.id}`, { preserveScroll: true }); };
  return (
    <div className="panel">
      {posts.length ? (
        <table className="d-table">
          <thead><tr><th /><th>Title</th><th>Topic</th><th>Date</th><th>Status</th><th /></tr></thead>
          <tbody>{posts.map(p => (
            <tr key={p.id}>
              <td className="thumb-cell">{p.image && <img src={p.image} alt="" />}</td>
              <td><b>{p.title}</b></td><td>{p.tag}</td><td>{p.date ? fmtDay(p.date) : <span className="muted">no date</span>}</td>
              <td>{p.isPublished ? 'Published' : <span className="muted">Draft</span>}</td>
              <td className="right nowrap">
                <Link className="d-btn ghost small" href={`/dashboard/news/${p.id}/edit`}>Edit</Link>{' '}
                <a className="d-btn ghost small" href={`/news#news-${p.slug}`} target="_blank" rel="noopener">View ↗</a>{' '}
                <button type="button" className="d-btn ghost small danger" onClick={() => remove(p)}>Delete</button>
              </td>
            </tr>
          ))}</tbody>
        </table>
      ) : <p className="muted">No news yet.</p>}
    </div>
  );
}

NewsIndex.layout = page => <DashboardLayout title="News" actions={<Link className="d-btn" href="/dashboard/news/create">+ New post</Link>}>{page}</DashboardLayout>;
