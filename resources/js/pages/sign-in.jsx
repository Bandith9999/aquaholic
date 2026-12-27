import { Head, useForm, usePage } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { TelegramIcon } from '@/components/icons';

const GoogleLogo = () => (
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5a5.5 5.5 0 0 1-2.4 3.6v3h3.9c2.2-2.1 3.5-5.1 3.5-8.8z" />
    <path fill="#34A853" d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3a7.2 7.2 0 0 1-10.8-3.8h-4v3.1A12 12 0 0 0 12 24z" />
    <path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6h-4a12 12 0 0 0 0 10.8z" />
    <path fill="#EA4335" d="M12 4.8c1.8 0 3.3.6 4.6 1.8L20 3.2A12 12 0 0 0 1.3 6.6l4 3.1A7.2 7.2 0 0 1 12 4.8z" />
  </svg>
);
const BUTTONS = { google: ['Continue with Google', GoogleLogo], telegram: ['Continue with Telegram', TelegramIcon] };

/* Parents log in with their phone number, admins and coaches with a username. */
function LoginForm({ next }) {
  const form = useForm({ username: '', password: '', remember: false, next });
  const submit = e => { e.preventDefault(); form.post('/login', { onFinish: () => form.reset('password') }); };
  return (
    <form className="acc-login" onSubmit={submit}>
      <label className="df"><span className="df-label">Phone number or username</span>
        <input type="text" autoComplete="username" autoCapitalize="none" spellCheck="false" maxLength={60} required value={form.data.username} onChange={e => form.setData('username', e.target.value)} />
        {form.errors.username && <small className="df-error" role="alert">{form.errors.username}</small>}
      </label>
      <label className="df"><span className="df-label">Password</span>
        <input type="password" autoComplete="current-password" required value={form.data.password} onChange={e => form.setData('password', e.target.value)} />
        {form.errors.password && <small className="df-error" role="alert">{form.errors.password}</small>}
      </label>
      <label className="df-check"><input type="checkbox" checked={form.data.remember} onChange={e => form.setData('remember', e.target.checked)} /> <span>Keep me signed in</span></label>
      <button className="d-btn" type="submit" disabled={form.processing}>{form.processing ? 'Logging in…' : 'Log in'}</button>
    </form>
  );
}

/* One page for everyone. Parents sign up with Google or Telegram, then can also log in with their phone number. */
export default function SignIn({ next }) {
  const { errors, account } = usePage().props;
  const providers = account?.providers || [];
  return (
    <section className="section acc-sec">
      <Head title="Sign in | Aquaholic Swim Club" />
      <div className="acc-card">
        <h1>Sign in or sign up</h1>
        {errors.sign_in && <p className="acc-error" role="alert">{errors.sign_in}</p>}
        {/* plain links: these leave the site */}
        {providers.map(id => {
          const [label, Icon] = BUTTONS[id];
          return <a key={id} className={'acc-provider is-' + id} href={`/sign-in/${id}` + (next ? '?next=' + next : '')}><Icon /><span>{label}</span></a>;
        })}
        {providers.length > 0 && <div className="acc-or"><span>or log in</span></div>}
        <LoginForm next={next} />
      </div>
    </section>
  );
}

SignIn.layout = page => <SiteLayout>{page}</SiteLayout>;
