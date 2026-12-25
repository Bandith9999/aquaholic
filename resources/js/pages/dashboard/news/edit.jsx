import { useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Field, PhotoGrid } from '@/components/dashboard/fields';

export default function NewsEdit({ post }) {
  const form = useForm({
    title: post?.title || '', slug: post?.id || '', tag: post?.tag || '', date: post?.date || '',
    summary: post?.summary || '', body: (post?.body || []).join('\n\n'),
    photos: [post?.image, ...(post?.gallery || []).map(g => g.image)].filter(Boolean).map(image => ({ image })),
    is_published: post ? post.isPublished : true, sort_order: post?.sortOrder ?? 0,
    ...(post ? { _method: 'put' } : {}),
  });
  const d = form.data;
  const set = (k, v) => form.setData(k, v);
  const submit = e => { e.preventDefault(); form.post(post ? `/dashboard/news/${post.key}` : '/dashboard/news', { forceFormData: true }); };

  return (
    <form className="dash-form" onSubmit={submit}>
      <div className="panel">
        <Field label="Headline" error={form.errors.title}><input value={d.title} onChange={e => set('title', e.target.value)} required /></Field>
        <div className="df-grid three">
          <Field label="Topic" hint="Small label on the photo, e.g. Club update" error={form.errors.tag}><input value={d.tag} onChange={e => set('tag', e.target.value)} /></Field>
          <Field label="Date (optional)" error={form.errors.date}><input type="date" value={d.date} onChange={e => set('date', e.target.value)} /></Field>
          <Field label="Link name" hint="Used in /news#news-… (letters, numbers, dashes)" error={form.errors.slug}><input value={d.slug} onChange={e => set('slug', e.target.value)} placeholder="made from the headline" /></Field>
        </div>
        <Field label="Summary (1–2 short sentences on the card)" error={form.errors.summary}><textarea rows="2" value={d.summary} onChange={e => set('summary', e.target.value)} required /></Field>
        <Field label="Full story" hint="Leave an empty line between paragraphs" error={form.errors.body}><textarea rows="10" value={d.body} onChange={e => set('body', e.target.value)} required /></Field>
      </div>
      <div className="panel">
        <h2>Photos</h2>
        <PhotoGrid photos={d.photos} onChange={v => set('photos', v)}
          error={Object.entries(form.errors).find(([k]) => k.startsWith('photos'))?.[1]} />
      </div>
      <div className="form-bar">
        <label className="df-check"><input type="checkbox" checked={d.is_published} onChange={e => set('is_published', e.target.checked)} /> Published</label>
        {form.progress && <progress value={form.progress.percentage} max="100" />}
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : post ? 'Save post' : 'Publish post'}</button>
      </div>
    </form>
  );
}

NewsEdit.layout = page => <DashboardLayout title={page.props?.post ? 'Edit news post' : 'New news post'}>{page}</DashboardLayout>;
