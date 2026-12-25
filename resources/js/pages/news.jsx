import { Head } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';
import { Banner, PageHero } from '@/components/page-parts';
import { NewsArchive } from '@/components/news';

export default function News({ posts, content }) {
  return (
    <>
      <Head title="Club News | Aquaholic Swim Club" />
      <PageHero crumb="Aquaholic / News" content={content.hero} className="news-hero" />
      <section className="section news-archive"><div className="container">
        <NewsArchive posts={posts} />
        
      </div></section>
      <Banner content={content.banner} soft />
    </>
  );
}

News.layout = page => <SiteLayout>{page}</SiteLayout>;
