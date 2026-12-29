import { Head, useForm } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { Field } from '@/components/dashboard/fields';

/* After the first sign in with Google or Telegram: a phone number and password to log in with next time. */
export default function AccountSetup({ phone }) {
  const form = useForm({ phone: phone || '', password: '', password_confirmation: '' });
  const submit = e => { e.preventDefault(); form.post('/account/setup', { onError: () => form.reset('password', 'password_confirmation') }); };
  const bind = name => ({ value: form.data[name], onChange: e => form.setData(name, e.target.value), required: true });
  return (
    <section className="section acc-sec">
      <Head title="Finish your account | Aquaholic Swim Club" />
      <div className="acc-card">
        <h1>Finish your account</h1>
        <p>Next time you can log in with your phone number and password.</p>
        <form className="acc-login" onSubmit={submit}>
          <Field label="Phone number" error={form.errors.phone}><input type="tel" autoComplete="tel" placeholder="012 345 678" maxLength={30} {...bind('phone')} /></Field>
          <Field label="Password" hint="8 or more letters and numbers" error={form.errors.password}><input type="password" autoComplete="new-password" minLength={8} {...bind('password')} /></Field>
          <Field label="Confirm password"><input type="password" autoComplete="new-password" minLength={8} {...bind('password_confirmation')} /></Field>
          <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Saving…' : 'Save'}</button>
        </form>
      </div>
    </section>
  );
}

AccountSetup.layout = page => <SiteLayout>{page}</SiteLayout>;
