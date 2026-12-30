import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { setTelegramLink } from '@/lib/site';
import { SPLASH_LEAD, playSplashTap, prepareSplash, splashAt } from '@/lib/splash';
import { AccountMenu } from '@/components/account-menu';
import { PhoneDialog } from '@/components/phone-dialog';
import { PasswordDialog } from '@/components/dashboard/password-dialog';
import { Menu } from '@/components/dashboard/header-menus';
import { CheckIcon, ChevronDown, PinIcon, ChatIcon } from '@/components/icons';
import { SocialLinks, activeNetworks } from '@/components/social-links';

const NAV = [
  ['/', 'Home'],
  ['/about', 'About'],
  ['/programmes', 'Our programmes'],
  ['/coaches', 'Coaches'],
  ['/pricing', 'Pricing'],
  ['/news', 'News'],
  ['/contact', 'Contact'],
];

const LANGUAGES = { en: 'English', km: 'ខ្មែរ' };

function setLang(next) {
  if (next === window.AQUA_LANG) return;
  try { localStorage.setItem('aqua-lang', next); } catch (e) { /* private mode */ }
  location.reload();
}

export default function SiteLayout({ children }) {
  const { url, props } = usePage();
  const path = url.split(/[?#]/)[0];
  const user = props.auth?.user;
  const { customer } = props.account || {};
  const isSignedIn = !!(customer || user);
  const [changing, setChanging] = useState(null); // the open pop-up: 'password' or 'phone'
  const account = { customer, user, onPassword: () => { setMenuOpen(false); setChanging('password'); }, onPhone: () => { setMenuOpen(false); setChanging('phone'); } };
  const site = props.site?.content || {};
  const contact = site.contact || {};
  const social = site.social || {};
  const footer = site.footer || {};
  const socialCount = activeNetworks(social).length;
  setTelegramLink(social.telegram);
  // Khmer typed in the dashboard, for the language switch (public/assets/js/i18n.js)
  if (typeof window !== 'undefined' && window.AQUA_ADD_KM) window.AQUA_ADD_KM({ ...(props.site?.translations || {}), ...(props.translations || {}), ...(props.lessonNote ? { [props.lessonNote.en]: props.lessonNote.km } : {}) });
  useEffect(() => { window.AQUA_RETRANSLATE?.(); }, [url]);
  const [menuOpen, setMenuOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [showTop, setShowTop] = useState(false);
  const [dockOpen, setDockOpen] = useState(false);
  const toTop = useRef(null);
  const swimming = useRef(false);
  const dock = useRef(null);
  const pointer = useRef('mouse');

  // compact header, back-to-top and social dock follow the scroll
  useEffect(() => {
    prepareSplash();
    const onScroll = () => {
      const y = scrollY;
      setScrolled(s => (y > 120 ? true : y < 10 ? false : s));
      setShowTop(y > 500);
    };
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    return () => removeEventListener('scroll', onScroll);
  }, []);
  useEffect(() => { if (!scrolled) setDockOpen(false); }, [scrolled]);
  useEffect(() => setMenuOpen(false), [url]);
  useEffect(() => {
    const close = e => { if (dock.current && !dock.current.contains(e.target)) setDockOpen(false); };
    document.addEventListener('click', close);
    return () => document.removeEventListener('click', close);
  }, []);

  // A copy of the drop swims up and bursts at the top of the window. The button itself is hidden and moved
  // while the page scrolls, which would stop the swim halfway.
  const goTop = () => {
    const el = toTop.current;
    if (!swimming.current) playSplashTap();
    if (!swimming.current && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      swimming.current = true;
      const r = el.getBoundingClientRect(), top = 14; // room to swell before the pop
      const drop = el.cloneNode(true);
      drop.className = 'to-top swimming';
      drop.setAttribute('aria-hidden', 'true');
      drop.tabIndex = -1;
      Object.assign(drop.style, { left: r.left + 'px', top: r.top + 'px', right: 'auto', bottom: 'auto' });
      drop.style.setProperty('--swim-d', top - r.top + 'px');
      document.body.appendChild(drop);
      el.style.visibility = 'hidden';
      let done = false;
      const burst = e => {
        if (done || (e && e.animationName !== 'ttDropRise')) return;
        done = true;
        drop.remove();
        splashAt(r.left + r.width / 2, top + r.height / 2);
        if (scrollY < 120) scrollTo({ top: 0, behavior: 'smooth' }); // the header grows back near the top and pushes the page down a little
        let tries = 0;
        const reset = () => {
          if (scrollY > 500 && tries++ < 40) return setTimeout(reset, 100);
          el.style.visibility = '';
          swimming.current = false;
        };
        setTimeout(reset, 300);
      };
      drop.addEventListener('animationend', burst);
      setTimeout(burst, SPLASH_LEAD * 1000 + 150);
    }
    scrollTo({ top: 0, behavior: 'smooth' });
  };

  // on touch, the first tap opens the social group
  const onDockClick = e => {
    if (pointer.current !== 'mouse' && !dockOpen) { e.preventDefault(); setDockOpen(true); }
  };

  const lang = typeof window !== 'undefined' ? window.AQUA_LANG : 'en';

  return (
    <>
      <header className={'site-header' + (scrolled ? ' scrolled' : '')}>
        <div className="container nav">
          <Link className="brand" href="/" aria-label="Aquaholic Swim Club home"><img className="brand-logo" src="/assets/images/logo.png" alt="Aquaholic Swim Club & Class" width="1774" height="887" /></Link>
          <nav className={'navlinks' + (menuOpen ? ' open' : '')} id="navlinks" aria-label="Main">
            {NAV.map(([href, label]) => {
              const active = href === '/' ? path === '/' : path.startsWith(href);
              return <Link key={href} href={href} className={active ? 'active' : undefined} aria-current={active ? 'page' : undefined}>{label}</Link>;
            })}
            {/* phones only; wider screens have the language menu in the header */}
            <div className="nav-lang" role="group" aria-label="Language" data-no-i18n>
              {Object.entries(LANGUAGES).map(([code, name]) => <button key={code} type="button" lang={code} aria-pressed={lang === code} onClick={() => setLang(code)}>{name}</button>)}
            </div>
          </nav>
          <div className="nav-actions">
            <Link className="navcta" href="/book">Book a lesson</Link>
            {isSignedIn
              ? <AccountMenu {...account} />
              : <Link className="nav-signup" href="/sign-in">Log in</Link>}
            <div className="lang-switch" data-no-i18n>
              <Menu label={'Language: ' + LANGUAGES[lang]} button={<><span lang={lang}>{lang === 'km' ? LANGUAGES.km : 'EN'}</span><ChevronDown /></>}>
                {close => Object.entries(LANGUAGES).map(([code, name]) => (
                  <button key={code} type="button" lang={code} aria-pressed={lang === code} onClick={() => { close(); setLang(code); }}>{name}{lang === code && <CheckIcon />}</button>
                ))}
              </Menu>
            </div>
            <button className="burger" type="button" aria-label={menuOpen ? 'Close navigation' : 'Open navigation'} aria-expanded={menuOpen} aria-controls="navlinks" onClick={() => setMenuOpen(o => !o)}><span /><span /><span /></button>
          </div>
        </div>
      </header>

      <main>{children}</main>

      <footer className="site-footer">
        <div className="container foot-grid">
          <div className="foot-brand">
            <Link href="/" aria-label="Aquaholic Swim Club home"><img className="foot-logo" src="/assets/images/logo.png" alt="Aquaholic Swim Club & Class" width="1774" height="887" loading="lazy" /></Link>
            {footer.tagline && <p>{footer.tagline}</p>}
          </div>
          <div className="foot-col">
            <h4>Explore</h4>
            <ul className="foot-links">
              <li><Link href="/about">About us</Link></li>
              <li><Link href="/programmes">Our programmes</Link></li>
              <li><Link href="/coaches">Coaches</Link></li>
            </ul>
          </div>
          <div className="foot-col">
            <h4>Information</h4>
            <ul className="foot-links">
              <li><Link href="/pricing">Pricing</Link></li>
              <li><Link href="/news">Club news</Link></li>
              <li><Link href="/programmes#safety">Water safety</Link></li>
              <li><Link href="/contact">Contact</Link></li>
            </ul>
          </div>
          <div className="foot-col">
            <h4>Get in touch</h4>
            {contact.location && <div className="contact-line"><PinIcon /><span>{contact.location}</span></div>}
            <Link className="contact-line" href="/contact"><ChatIcon /><span>Ask a question</span></Link>
            {socialCount > 0 && <div className="socials"><SocialLinks social={social} /></div>}
          </div>
        </div>
        <div className="foot-bottom"><div className="container foot-bottom-inner"><span>© {new Date().getFullYear()} Aquaholic Swim Club. All rights reserved.</span>{footer.slogan && <span>{footer.slogan}</span>}{user && <span className="staff-links"><Link href="/dashboard">Dashboard</Link></span>}</div></div>
      </footer>

      {changing === 'phone' && customer && <PhoneDialog phone={customer.phone} asksPassword={customer.asksOldPassword} onClose={() => setChanging(null)} />}
      {changing === 'password' && <PasswordDialog showDone isParent={!!customer} asksOld={!customer || customer.asksOldPassword} onClose={() => setChanging(null)} />}

      {socialCount > 0 && (
        <nav ref={dock} className={'social-dock' + (scrolled ? ' show' : '') + (dockOpen ? ' open' : '')} aria-label="Aquaholic on social media"
          style={{ '--n': socialCount }} onPointerDown={e => { pointer.current = e.pointerType; }} onClick={onDockClick}>
          <SocialLinks social={social} dock />
        </nav>
      )}

      <button ref={toTop} className={'to-top' + (showTop ? ' show' : '')} type="button" style={{ '--n': socialCount }} aria-label="Back to top" onClick={goTop}>
        <svg className="swimmer" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path className="chev" d="M8.4 4.8 12 1.4l3.6 3.4" /><g className="body"><g className="ripples" strokeWidth="1.3"><path d="M2.8 19.6c1-.8 2.1-.8 3.1 0" /><path d="M18.1 19.6c1-.8 2.1-.8 3.1 0" /></g><circle cx="12" cy="8.7" r="1.95" fill="currentColor" stroke="none" /><path d="M9.3 11.5h5.4" /><path d="M10.2 11.5Q12 10.9 13.8 11.5L13 16.3Q12 16.8 11 16.3Z" fill="currentColor" /><path className="arm-l" d="M9.3 11.5V7.1" /><path className="arm-r" d="M14.7 11.5V7.1" /><g className="kick"><path d="M11.4 16.5l-.45 5" /><path d="M12.6 16.5l.45 5" /></g></g></svg>
        <span className="to-top-label">Back to top</span>
      </button>
    </>
  );
}
