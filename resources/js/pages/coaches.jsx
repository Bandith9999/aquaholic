import { Head } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { Banner, PageHero } from '@/components/page-parts';
import { CoachGrid } from '@/components/coaches';

export default function Coaches({ coaches, content }) {
  return (
    <>
      <Head title="Our Coaches | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / Coaches" content={content.hero} />
      <section className="section coaches-sec"><div className="container">
      <CoachGrid coaches={coaches} />
      
      </div></section>
      <Banner content={content.banner} soft />
    </>
  );
}

Coaches.layout = page => <SiteLayout>{page}</SiteLayout>;
