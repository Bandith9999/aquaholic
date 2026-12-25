import { useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { Field, ImageList, ImagePicker } from '@/components/dashboard/fields';

export default function NewsEdit({ post }) {
  const isUpload = post?.image?.startsWith('/uploads/');
  const form = useForm({
    title: post?.title || '', slug: post?.id || '', tag: post?.tag || '', date: post?.date || '',
    summary: post?.summary || '', body: (post?.body || []).join('\n\n'), alt: post?.alt || '',
    image_url: post && !isUpload ? post.image || '' : '', image_file: null,
    gallery: post?.gallery || [], new_gallery: [],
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
        <p className="muted">The main photo shows on the news cards. Extra photos appear in the story, where readers can browse them.</p>
        <div className="df-grid">
          <ImagePicker wide label="Main photo" current={isUpload ? post.image : d.image_url || null} file={d.image_file} error={form.errors.image_file} onFile={f => set('image_file', f)} />
          <div>
            <Field label="…or use a photo link" error={form.errors.image_url}><input type="url" value={d.image_url} onChange={e => set('image_url', e.target.value)} placeholder="https://" /></Field>
            <Field label="Photo description (for screen readers)" error={form.errors.alt}><input value={d.alt} onChange={e => set('alt', e.target.value)} /></Field>
          </div>
        </div>
        <ImageList name="gallery" label="More photos" textKey="caption" items={d.gallery} newItems={d.new_gallery}
          onItems={v => set('gallery', v)} onNew={v => set('new_gallery', v)} errors={form.errors} />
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
