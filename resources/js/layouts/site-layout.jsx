import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { setTelegramUser, telegramHi } from '@/lib/site';
import { playSplashTap, prepareSplash, splashAt } from '@/lib/splash';
import { FacebookIcon, InstagramIcon, PinIcon, ChatIcon, TelegramIcon, TikTokIcon } from '@/components/icons';

const NAV = [
  ['/', 'Home'],
  ['/about', 'About'],
  ['/programmes', 'Our programmes'],
  ['/coaches', 'Coaches'],
  ['/pricing', 'Pricing'],
  ['/news', 'News'],
  ['/contact', 'Contact'],
];

const external = link => (link ? { target: '_blank', rel: 'noopener' } : {});

function setLang(next) {
  if (next === window.AQUA_LANG) return;
  try { localStorage.setItem('aqua-lang', next); } catch (e) { /* private mode */ }
  location.reload();
}

export default function SiteLayout({ children }) {
  const { url, props } = usePage();
  const path = url.split(/[?#]/)[0];
  const user = props.auth?.user;
  const site = props.site?.content || {};
  const contact = site.contact || {};
  const social = site.social || {};
  const footer = site.footer || {};
  setTelegramUser(contact.telegram);
  // Khmer typed in the dashboard, for the language switch (public/assets/js/i18n.js)
  if (typeof window !== 'undefined' && window.AQUA_ADD_KM) window.AQUA_ADD_KM({ ...(props.site?.translations || {}), ...(props.translations || {}) });
  useEffect(() => { window.AQUA_RETRANSLATE?.(); }, [url]);
  const [menuOpen, setMenuOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [showTop, setShowTop] = useState(false);
  const [dockOpen, setDockOpen] = useState(false);
  const toTop = useRef(null);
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

  // the drop swims up, then bursts at the top of the window
  const goTop = () => {
    const el = toTop.current;
    if (!el.classList.contains('swimming')) playSplashTap();
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!calm && !el.classList.contains('swimming')) {
      const r = el.getBoundingClientRect();
      el.style.setProperty('--swim-d', -(r.top - 2) + 'px');
      el.classList.add('swimming');
      let done = false;
      const burst = e => {
        if (done || (e && (e.target !== el || e.animationName !== 'ttDropRise'))) return;
        done = true;
        el.removeEventListener('animationend', burst);
        splashAt(r.left + r.width / 2, 2 + r.height * 0.45);
        el.style.transition = 'none';
        el.style.visibility = 'hidden';
        el.classList.remove('swimming');
        void el.offsetWidth;
        let tries = 0;
        const reset = () => {
          if (scrollY > 500 && tries++ < 40) return setTimeout(reset, 100);
          el.style.transition = ''; el.style.visibility = '';
        };
        setTimeout(reset, 300);
      };
      el.addEventListener('animationend', burst);
      setTimeout(burst, 820);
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
          </nav>
          <div className="nav-actions">
            <Link className="navcta" href="/book">Book a lesson</Link>
            <div className="lang-switch" role="group" aria-label="Language" data-no-i18n>
              <button type="button" lang="en" aria-pressed={lang === 'en'} onClick={() => setLang('en')}>EN</button>
              <button type="button" lang="km" aria-pressed={lang === 'km'} onClick={() => setLang('km')}>ខ្មែរ</button>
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
              <li><Link href="/contact">Contact & booking</Link></li>
            </ul>
          </div>
          <div className="foot-col">
            <h4>Get in touch</h4>
            {contact.location && <div className="contact-line"><PinIcon /><span>{contact.location}</span></div>}
            <Link className="contact-line" href="/contact"><ChatIcon /><span>Send an enquiry</span></Link>
            <div className="socials">
              <a href={social.facebook || '#'} {...external(social.facebook)} aria-label="Aquaholic on Facebook"><FacebookIcon /></a>
              <a href={social.instagram || '#'} {...external(social.instagram)} aria-label="Aquaholic on Instagram"><InstagramIcon /></a>
              <a href={social.tiktok || '#'} {...external(social.tiktok)} aria-label="Aquaholic on TikTok"><TikTokIcon /></a>
              <a href={telegramHi()} target="_blank" rel="noopener" aria-label="Aquaholic on Telegram"><TelegramIcon /></a>
            </div>
          </div>
        </div>
        <div className="foot-bottom"><div className="container foot-bottom-inner"><span>© {new Date().getFullYear()} Aquaholic Swim Club. All rights reserved.</span>{footer.slogan && <span>{footer.slogan}</span>}<span className="staff-links"><Link href={user ? '/dashboard' : '/login'}>{user ? 'Dashboard' : 'Log in'}</Link></span></div></div>
      </footer>

      <nav ref={dock} className={'social-dock' + (scrolled ? ' show' : '') + (dockOpen ? ' open' : '')} aria-label="Aquaholic on social media"
        onPointerDown={e => { pointer.current = e.pointerType; }} onClick={onDockClick}>
        <a className="sd-fb" data-label="Facebook" href={social.facebook || '#'} {...external(social.facebook)} aria-label="Aquaholic on Facebook"><FacebookIcon /></a>
        <a className="sd-ig" data-label="Instagram" href={social.instagram || '#'} {...external(social.instagram)} aria-label="Aquaholic on Instagram"><InstagramIcon /></a>
        <a className="sd-tt" data-label="TikTok" href={social.tiktok || '#'} {...external(social.tiktok)} aria-label="Aquaholic on TikTok"><TikTokIcon /></a>
        <a className="sd-tg" data-label="Telegram" href={telegramHi()} target="_blank" rel="noopener" aria-label="Aquaholic on Telegram"><TelegramIcon /></a>
      </nav>

      <button ref={toTop} className={'to-top' + (showTop ? ' show' : '')} type="button" aria-label="Back to top" onClick={goTop}>
        <svg className="swimmer" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path className="chev" d="M8.4 4.8 12 1.4l3.6 3.4" /><g className="body"><g className="ripples" strokeWidth="1.3"><path d="M2.8 19.6c1-.8 2.1-.8 3.1 0" /><path d="M18.1 19.6c1-.8 2.1-.8 3.1 0" /></g><circle cx="12" cy="8.7" r="1.95" fill="currentColor" stroke="none" /><path d="M9.3 11.5h5.4" /><path d="M10.2 11.5Q12 10.9 13.8 11.5L13 16.3Q12 16.8 11 16.3Z" fill="currentColor" /><path className="arm-l" d="M9.3 11.5V7.1" /><path className="arm-r" d="M14.7 11.5V7.1" /><g className="kick"><path d="M11.4 16.5l-.45 5" /><path d="M12.6 16.5l.45 5" /></g></g></svg>
        <span className="to-top-label">Back to top</span>
      </button>
    </>
  );
}
