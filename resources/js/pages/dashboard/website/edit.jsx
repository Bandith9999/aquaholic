import { Link, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/dashboard-layout';
import { ContentField, toFormContent } from '@/components/dashboard/content-fields';

export default function WebsitePageEdit({ page, sections, content }) {
  const form = useForm({ content: toFormContent(sections, content), _method: 'put' });
  const errors = form.errors;
  const errorList = Object.values(errors);
  const setField = (section, field, value) => form.setData('content', {
    ...form.data.content, [section]: { ...form.data.content[section], [field]: value },
  });
  const submit = e => {
    e.preventDefault();
    form.post(`/dashboard/website/${page.key}`, {
      forceFormData: true, preserveScroll: true,
      // uploaded pictures now have their saved address: start again from what the server stored
      onSuccess: next => form.setData('content', toFormContent(next.props.sections, next.props.content)),
    });
  };

  return (
    <form className="dash-form" onSubmit={submit}>
      <p className="muted">
        {page.description ? page.description + ' ' : ''}
        Change the English and the Khmer together: the website shows the Khmer when a visitor picks ខ្មែរ.
        {' '}<Link href="/dashboard/website">← All website pages</Link>
      </p>
      {errorList.length > 0 && (
        <div className="panel cf-errors" role="alert">
          <b>Please check these and save again:</b>
          <ul>{[...new Set(errorList)].map(msg => <li key={msg}>{msg}</li>)}</ul>
        </div>
      )}
      <nav className="cf-sections" aria-label="Sections on this page">
        {sections.map(section => <a key={section.key} href={'#section-' + section.key}>{section.label}</a>)}
      </nav>
      {sections.map(section => (
        <section className="panel cf-section" id={'section-' + section.key} key={section.key}>
          <h2>{section.label}</h2>
          {section.hint && <p className="df-hint">{section.hint}</p>}
          {section.fields.map(field => (
            <ContentField key={field.key} field={field} value={form.data.content[section.key][field.key]} errors={errors}
              path={`content.${section.key}.${field.key}`} onChange={v => setField(section.key, field.key, v)} />
          ))}
        </section>
      ))}
      <div className="form-bar">
        {form.isDirty && <span className="muted">Unsaved changes</span>}
        {form.progress && <progress value={form.progress.percentage} max="100" />}
        <a className="d-btn ghost" href={page.url} target="_blank" rel="noopener">View page ↗</a>
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save ' + page.label}</button>
      </div>
    </form>
  );
}

WebsitePageEdit.layout = page => <DashboardLayout title={'Edit: ' + (page.props?.page?.label ?? '')}>{page}</DashboardLayout>;
