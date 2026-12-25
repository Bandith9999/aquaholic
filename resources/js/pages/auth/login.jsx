import { Head, Link, useForm } from '@inertiajs/react';

export default function Login() {
  const form = useForm({ email: '', password: '', remember: false });
  const submit = e => { e.preventDefault(); form.post('/login', { onFinish: () => form.reset('password') }); };

  return (
    <div className="auth-page" data-no-i18n>
      <Head title="Log in | Aquaholic" />
      <form className="auth-card" onSubmit={submit}>
        <Link href="/" className="auth-logo" aria-label="Back to the website"><img src="/assets/images/logo.png" alt="Aquaholic Swim Club" /></Link>
        <h1>Log in</h1>
        <p>For Aquaholic admins and coaches.</p>
        <label className="df"><span className="df-label">Username or email</span>
          <input type="text" autoComplete="username" autoCapitalize="none" spellCheck="false" required autoFocus value={form.data.email} onChange={e => form.setData('email', e.target.value)} />
          {form.errors.email && <small className="df-error">{form.errors.email}</small>}
        </label>
        <label className="df"><span className="df-label">Password</span>
          <input type="password" autoComplete="current-password" required value={form.data.password} onChange={e => form.setData('password', e.target.value)} />
          {form.errors.password && <small className="df-error">{form.errors.password}</small>}
        </label>
        <label className="df-check"><input type="checkbox" checked={form.data.remember} onChange={e => form.setData('remember', e.target.checked)} /> Keep me signed in</label>
        <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Logging in…' : 'Log in'}</button>
        <p className="auth-help">Forgot your password? Ask an admin to set a new one.</p>
        <p className="auth-help"><Link href="/">← Back to the website</Link></p>
      </form>
    </div>
  );
}
