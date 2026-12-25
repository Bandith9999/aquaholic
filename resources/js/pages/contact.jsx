import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { postJson, telegramHi, telegramUrl } from '@/lib/site';
import { asLines } from '@/components/page-parts';
import SiteLayout from '@/layouts/site-layout';
import { PageHero } from '@/components/page-parts';

export default function Contact({ content }) {
  const [sent, setSent] = useState(false);
  const side = content.side;
  const { props } = usePage();
  const location = props.site?.content?.contact?.location;
  const telegram = props.site?.content?.contact?.telegram;
  // open Telegram inside the tap (popup blockers), then save a copy for the club
  const send = e => {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    const lines = ['Hello Aquaholic! I would like to enquire about swimming lessons.'];
    for (const [key, value] of data.entries()) if (value) lines.push(key + ': ' + value);
    window.open(telegramUrl(lines.join('\n')), '_blank', 'noopener');
    postJson('/enquiries', {
      name: data.get('Parent or contact name'), contact: data.get('Contact detail'), swimmer_age: data.get('Swimmer age'),
      level: data.get('Current level'), lesson_type: data.get('Lesson preference'), session_length: data.get('Session length'),
      message: data.get('Additional details'),
    }).then(r => { if (r.ok) setSent(true); }).catch(() => {});
  };

  return (
    <>
      <Head title="Contact & Booking | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / Contact" content={content.hero} />
      <section className="section contact-sec"><div className="container contact-layout">
      <div className="contact-side">
      {side.eyebrow && <div className="eyebrow">{side.eyebrow}</div>}{side.title && <h2 className="h-oneline">{side.title}</h2>}
      <a className="contact-card cc-link" href={telegramHi()} target="_blank" rel="noopener"><span className="cc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M22 2 11 13" /><path d="M22 2 15 22l-4-9-9-4 20-7z" /></svg></span><span className="cc-text"><small>Telegram</small><b>{'@' + telegram}</b></span><span className="cc-go" aria-hidden="true">↗</span></a>
      <div className="contact-card"><span className="cc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" /></svg></span><span className="cc-text"><small>Location</small><b>{location}</b></span></div>
      {asLines(side.steps).length > 0 && <div className="contact-steps">{side.steps_title && <h3>{side.steps_title}</h3>}<ol>{asLines(side.steps).map((step, i) => <li key={i}><b>{step}</b></li>)}</ol></div>}
      </div>
      <form className="form-card enquiry" onSubmit={send}>
      <div className="form-head"><span className="fh-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /><path d="M8 9h8M8 13h5" /></svg></span><h3>{side.form_title}</h3></div>
      <fieldset><legend>About you</legend><div className="form-grid"><div className="field"><label htmlFor="name">Your name <span className="req" aria-hidden="true">*</span></label><input id="name" name="Parent or contact name" required placeholder="Name" autoComplete="name" /></div><div className="field"><label htmlFor="phone">Phone / Telegram</label><input id="phone" name="Contact detail" placeholder="Your preferred contact" autoComplete="tel" /></div></div></fieldset>
      <fieldset><legend>About the swimmer</legend><div className="form-grid"><div className="field"><label htmlFor="age">Swimmer's age</label><input id="age" name="Swimmer age" placeholder="e.g. 7 years old" /></div><div className="field"><label htmlFor="level">Current swimming level</label><select id="level" name="Current level"><option value="">Please select</option><option>Beginner / new to swimming</option><option>Some water confidence</option><option>Can swim independently</option><option>Looking to improve technique</option><option>Adult learner</option><option>Not sure yet</option></select></div></div></fieldset>
      <fieldset><legend>Lesson details</legend><div className="field"><span className="field-label" id="typeLbl">Lesson type</span><div role="radiogroup" aria-labelledby="typeLbl"><div className="choice-row"><label className="choice"><input type="radio" name="Lesson preference" value="Private 1:1" id="type0" /><span>Private 1:1</span></label><label className="choice"><input type="radio" name="Lesson preference" value="Sibling 1:2" id="type1" /><span>Sibling 1:2</span></label><label className="choice"><input type="radio" name="Lesson preference" value="Small group 1:3" id="type2" /><span>Small group 1:3</span></label><label className="choice"><input type="radio" name="Lesson preference" value="Group 1:5" id="type3" /><span>Group 1:5</span></label><label className="choice"><input type="radio" name="Lesson preference" value="Need advice" id="type4" /><span>Need advice</span></label></div></div></div><div className="field"><span className="field-label" id="lenLbl">Session length</span><div role="radiogroup" aria-labelledby="lenLbl"><div className="choice-row"><label className="choice"><input type="radio" name="Session length" value="30 minutes" id="len0" /><span>30 minutes</span></label><label className="choice"><input type="radio" name="Session length" value="45 minutes" id="len1" /><span>45 minutes</span></label><label className="choice"><input type="radio" name="Session length" value="60 minutes" id="len2" /><span>60 minutes</span></label><label className="choice"><input type="radio" name="Session length" value="Need advice" id="len3" /><span>Need advice</span></label></div></div></div><div className="field"><label htmlFor="message">Anything else we should know?</label><textarea id="message" name="Additional details" placeholder="Your goals, preferred days or questions..."></textarea></div></fieldset>
      <div className="form-foot"><button className="btn" type="submit">Continue to Telegram ↗</button><p className="notice">{sent ? 'Thank you. Your enquiry has been saved.' : 'Your details are saved so our team can follow up.'}</p></div>
      </form></div></section>
    </>
  );
}

Contact.layout = page => <SiteLayout>{page}</SiteLayout>;
