/* ==========================================================
   LANGUAGE: English / Khmer
   ----------------------------------------------------------
   The site is written in English. When a visitor picks ខ្មែរ,
   this file swaps each English text for its Khmer version
   from the list below (also text added later by the booking,
   news and coach scripts). The choice is remembered.

   To fix or add a translation, edit the list: the left side
   must match the English text on the page exactly, the right
   side is the Khmer. Text with no entry stays in English.

   Translations were drafted for the club and should be read
   by a native Khmer speaker before going live.
   ========================================================== */
(function () {
  'use strict';
  var KEY = 'aqua-lang';
  var lang = 'en';
  try { lang = localStorage.getItem(KEY) === 'km' ? 'km' : 'en'; } catch (e) {}
  window.AQUA_LANG = lang;
  var root = document.documentElement;
  root.lang = lang;
  if (lang === 'km') root.classList.add('km-pending'); // hide until translated, so English doesn't flash

  var KM = {
    /* ---- header, menu, footer, shared ---- */
    'Home': 'ទំព័រដើម',
    'About': 'អំពីយើង',
    'Our approach': 'វិធីសាស្ត្ររបស់យើង',
    'Lessons': 'មេរៀន',
    'Coaches': 'គ្រូបង្វឹក',
    'Pricing': 'តម្លៃ',
    'News': 'ព័ត៌មាន',
    'Contact': 'ទំនាក់ទំនង',
    'Book a lesson': 'កក់មេរៀន',
    'Main': 'ម៉ឺនុយមេ',
    'Language': 'ភាសា',
    'Open navigation': 'បើកម៉ឺនុយ',
    'Close navigation': 'បិទម៉ឺនុយ',
    'Aquaholic Swim Club home': 'ទំព័រដើម Aquaholic Swim Club',
    'Blue water and gentle waves': 'ទឹកពណ៌ខៀវ និងរលករាក់ៗ',
    'Aquaholic on Facebook': 'Aquaholic នៅលើ Facebook',
    'Aquaholic on Instagram': 'Aquaholic នៅលើ Instagram',
    'Aquaholic on TikTok': 'Aquaholic នៅលើ TikTok',
    'Aquaholic on Telegram': 'Aquaholic នៅលើ Telegram',
    'Aquaholic on social media': 'Aquaholic នៅលើបណ្ដាញសង្គម',
    'Back to top': 'ត្រឡប់ទៅខាងលើ',
    'Message on Telegram': 'ផ្ញើសារតាម Telegram',
    'Share profile': 'ចែករំលែកប្រវត្តិរូប',
    'Share': 'ចែករំលែក',
    'view': 'អ្នកមើល',
    'views': 'អ្នកមើល',
    'More than swimming. A life skill.': 'លើសពីការហែលទឹក ជាជំនាញជីវិត',
    'Explore': 'ស្វែងយល់',
    'About us': 'អំពីយើង',
    'Information': 'ព័ត៌មានបន្ថែម',
    'Club news': 'ព័ត៌មានក្លឹប',
    'Water safety': 'សុវត្ថិភាពក្នុងការហែលទឹក',
    'Get in touch': 'ទាក់ទងមកយើង',
    'Phnom Penh, Cambodia': 'ភ្នំពេញ កម្ពុជា',
    'Ask a question': 'សួរសំណួរ',
    'Aquaholic Swim Club. All rights reserved.': 'Aquaholic Swim Club រក្សាសិទ្ធិគ្រប់យ៉ាង',
    'Swimming confidence starts here.': 'ទំនុកចិត្តក្នុងការហែលទឹក ចាប់ផ្ដើមនៅទីនេះ',

    /* ---- home ---- */
    'Aquaholic Swim Club | More than swimming. A life skill.': 'Aquaholic Swim Club | លើសពីការហែលទឹក ជាជំនាញជីវិត',
    'Sunlit swimming pool': 'អាងហែលទឹកក្រោមពន្លឺថ្ងៃ',
    'More than swimming.': 'លើសពីការហែលទឹក',
    'A life skill.': 'ជាជំនាញជីវិត',
    'Build confidence, strong skills and lifelong water safety.': 'កសាងទំនុកចិត្ត ជំនាញរឹងមាំ និងសុវត្ថិភាពក្នុងការហែលទឹកពេញមួយជីវិត',
    'All ages': 'គ្រប់វ័យ',
    'Children & adults': 'កុមារ និងមនុស្សពេញវ័យ',
    'Coach-to-swimmer ratios': 'សមាមាត្រគ្រូ និងសិស្ស',
    '30–60 min': '30–60 នាទី',
    'Session lengths': 'រយៈពេលមេរៀន',
    'Built into learning': 'បញ្ចូលក្នុងការរៀន',
    'Why Aquaholic': 'ហេតុអ្វីជ្រើសរើស Aquaholic',
    'A thoughtful approach to learning.': 'វិធីសាស្ត្របង្រៀនដោយយកចិត្តទុកដាក់',
    'Support from the first enquiry to every new skill.': 'ការគាំទ្រ ចាប់ពីសំណួរដំបូង រហូតដល់គ្រប់ជំនាញថ្មី',
    'See our programmes': 'មើលកម្មវិធីហែលទឹករបស់យើង',
    'Confidence first': 'ទំនុកចិត្តជាចម្បង',
    'Comfort in the water comes first.': 'ភាពស៊ាំនឹងទឹកគឺសំខាន់បំផុត',
    'Progress with purpose': 'រីកចម្រើនដោយមានគោលដៅច្បាស់លាស់',
    'Clear goals at the right pace.': 'គោលដៅច្បាស់លាស់ តាមល្បឿនសមស្រប',
    'Safety matters': 'សុវត្ថិភាពជារឿងសំខាន់',
    'Water-safety awareness is part of learning.': 'ការយល់ដឹងពីសុវត្ថិភាពក្នុងការហែលទឹក ជាផ្នែកមួយនៃការរៀន',
    'Learn at your own pace': 'រៀនតាមសមត្ថភាពរបស់អ្នក',
    'Every swimmer starts somewhere.': 'អ្នកហែលទឹកគ្រប់រូប សុទ្ធតែមានចំណុចចាប់ផ្ដើម',
    'Swimming skills for': 'ជំនាញហែលទឹកសម្រាប់',
    'real life.': 'ជីវិតពិត',
    'Swimming is more than a sport. It is a life skill. We help swimmers of every age build confidence, technique and water safety.': 'ការហែលទឹកលើសពីកីឡា វាជាជំនាញជីវិត យើងជួយអ្នកហែលទឹកគ្រប់វ័យ កសាងទំនុកចិត្ត បច្ចេកទេស និងសុវត្ថិភាពក្នុងការហែលទឹក',
    'Lessons for children and adults': 'មេរៀនសម្រាប់កុមារ និងមនុស្សពេញវ័យ',
    'Private and small-group options': 'ជម្រើសមេរៀនឯកជន និងក្រុមតូច',
    'Focus on confidence, skills and water safety': 'ផ្ដោតលើទំនុកចិត្ត ជំនាញ និងសុវត្ថិភាពក្នុងការហែលទឹក',
    "What's new at Aquaholic.": 'មានអ្វីថ្មីនៅ Aquaholic',
    'Announcements, updates and tips.': 'សេចក្ដីប្រកាស ព័ត៌មានថ្មីៗ និងគន្លឹះ',
    'View all news': 'មើលព័ត៌មានទាំងអស់',
    'Turn on JavaScript to see the latest club news.': 'សូមបើក JavaScript ដើម្បីមើលព័ត៌មានក្លឹបថ្មីៗ',
    'Ready to begin?': 'ត្រៀមខ្លួនចាប់ផ្ដើមហើយឬនៅ?',
    "Let's find the right lesson for you.": 'តោះរកមេរៀនដែលសមស្របសម្រាប់អ្នក',
    'Tell us about the swimmer and their goals.': 'ប្រាប់យើងអំពីអ្នកហែលទឹក និងគោលដៅរបស់គាត់',
    'Make an enquiry': 'ផ្ញើសំណួរ',

    /* ---- about ---- */
    'About Aquaholic | Aquaholic Swim Club': 'អំពី Aquaholic | Aquaholic Swim Club',
    'Aquaholic / About': 'Aquaholic / អំពីយើង',
    'A swim club built around confidence.': 'ក្លឹបហែលទឹកដែលកសាងឡើងលើទំនុកចិត្ត',
    'Swimming is a skill worth learning at every age.': 'ការហែលទឹកជាជំនាញដែលគួររៀនគ្រប់វ័យ',
    'Our story': 'រឿងរ៉ាវរបស់យើង',
    'More than a lesson.': 'លើសពីមេរៀនមួយ',
    'A positive learning experience.': 'បទពិសោធន៍សិក្សាដ៏វិជ្ជមាន',
    'A team-based club that makes lessons easier to access, from first water confidence to stronger technique.': 'ក្លឹបដែលដំណើរការជាក្រុម ធ្វើឱ្យការចូលរៀនកាន់តែងាយស្រួល ចាប់ពីទំនុកចិត្តដំបូងក្នុងទឹក រហូតដល់បច្ចេកទេសកាន់តែរឹងមាំ',
    'Thoughtful instruction': 'ការបង្រៀនដោយយកចិត្តទុកដាក់',
    'Steady progress': 'ការរីកចម្រើនជាប្រចាំ',
    'Safety around water': 'សុវត្ថិភាពនៅក្នុងទឹក',
    'Explore lessons': 'ស្វែងយល់ពីមេរៀន',
    'Explore programmes': 'ស្វែងយល់ពីកម្មវិធី',
    'Based in Phnom Penh': 'មានមូលដ្ឋាននៅភ្នំពេញ',
    'A growing team of coaches': 'ក្រុមគ្រូបង្វឹកដែលកំពុងរីកធំ',
    'Our mission': 'បេសកកម្មរបស់យើង',
    'Help more people feel at home in the water.': 'ជួយឱ្យមនុស្សកាន់តែច្រើនមានអារម្មណ៍ស៊ាំ និងកក់ក្តៅក្នុងទឹក',
    'Build confidence': 'កសាងទំនុកចិត្ត',
    'Comfort and confidence in a supportive setting.': 'ភាពស្រួល និងទំនុកចិត្ត ក្នុងបរិយាកាសដែលគាំទ្រ',
    'Develop ability': 'អភិវឌ្ឍសមត្ថភាព',
    'Practical skills and better technique.': 'ជំនាញជាក់ស្ដែង និងបច្ចេកទេសកាន់តែល្អ',
    'Promote awareness': 'លើកកម្ពស់ការយល់ដឹង',
    'Safe habits as part of learning to swim.': 'ទម្លាប់សុវត្ថិភាព ជាផ្នែកមួយនៃការរៀនហែលទឹក',
    'Meet the team': 'ស្គាល់ក្រុមការងារ',
    'Get to know the people behind Aquaholic.': 'ស្វែងយល់ពីក្រុមការងារនៅពីក្រោយ Aquaholic',
    'Meet our coaches': 'ស្គាល់គ្រូបង្វឹករបស់យើង',

    /* ---- our approach ---- */
    'Our Approach & Water Safety | Aquaholic': 'វិធីសាស្ត្រ និងសុវត្ថិភាពក្នុងការហែលទឹក | Aquaholic',
    'Water surface': 'ផ្ទៃទឹក',
    'Aquaholic / Our approach': 'Aquaholic / វិធីសាស្ត្ររបស់យើង',
    'Confidence, skills and safety belong together.': 'ទំនុកចិត្ត ជំនាញ និងសុវត្ថិភាព ត្រូវដើរទន្ទឹមគ្នា',
    'Strong skills and a clear understanding of water safety.': 'ជំនាញដ៏រឹងមាំ និងការយល់ដឹងច្បាស់ពីសុវត្ថិភាពក្នុងទឹក',
    'Our principles': 'គោលការណ៍របស់យើង',
    'Learning with purpose.': 'ការរៀនដែលមានគោលដៅ',
    'Start with the swimmer': 'ចាប់ផ្ដើមពីអ្នកហែលទឹក',
    'Age, experience and goals shape where we begin.': 'អាយុ បទពិសោធន៍ និងគោលដៅ កំណត់ចំណុចដែលយើងចាប់ផ្ដើម',
    'Build step by step': 'កសាងមួយជំហានម្ដងៗ',
    'Strong foundations lead to better technique.': 'មូលដ្ឋានរឹងមាំ នាំទៅរកបច្ចេកទេសកាន់តែល្អ',
    'Keep learning': 'បន្តរៀនជានិច្ច',
    'Skills grow with practice and feedback.': 'ជំនាញរីកចម្រើនតាមរយៈការហ្វឹកហាត់ និងមតិកែលម្អ',
    'Knowing how to swim does not remove every risk.': 'ការចេះហែលទឹក មិនបានលុបបំបាត់គ្រប់ហានិភ័យទេ',
    'Lessons build skills, but never replace supervision or safe choices.': 'មេរៀនកសាងជំនាញ ប៉ុន្តែមិនអាចជំនួសការឃ្លាំមើល ឬជម្រើសប្រកបដោយសុវត្ថិភាពបានទេ',
    'Always watch children in and around water.': 'ត្រូវមើលកុមារជានិច្ច ពេលនៅក្នុងទឹក និងជុំវិញទឹក',
    'Follow pool rules and lifeguards.': 'គោរពច្បាប់អាងទឹក និងការណែនាំរបស់អ្នកជួយសង្គ្រោះ',
    'Swim in safe areas, never alone.': 'ហែលនៅកន្លែងមានសុវត្ថិភាព កុំហែលម្នាក់ឯង',
    'Never rely on swimming ability alone.': 'កុំពឹងផ្អែកតែលើសមត្ថភាពហែលទឹកតែមួយមុខ',
    "Water safety is everyone's responsibility.": 'សុវត្ថិភាពក្នុងការហែលទឹក ជាទំនួលខុសត្រូវរបស់មនុស្សគ្រប់គ្នា',
    'Start learning': 'ចាប់ផ្ដើមរៀន',
    'Build skills that stay with you.': 'កសាងជំនាញដែលនៅជាប់ជាមួយអ្នកជារៀងរហូត',
    'Enquire about lessons': 'សួរអំពីមេរៀន',

    /* ---- lessons ---- */
    'Swimming Lessons | Aquaholic Swim Club': 'មេរៀនហែលទឹក | Aquaholic Swim Club',
    'Swimming pool': 'អាងហែលទឹក',
    'Pool': 'អាងទឹក',
    'Swimmer': 'អ្នកហែលទឹក',
    'Aquaholic / Lessons': 'Aquaholic / មេរៀន',
    'Find a lesson that fits your swimmer.': 'រកមេរៀនដែលសមនឹងអ្នកហែលទឹករបស់អ្នក',
    'From first-timers to stronger technique.': 'ចាប់ពីអ្នករៀនដំបូង រហូតដល់បច្ចេកទេសកាន់តែរឹងមាំ',
    '1 swimmer': 'សិស្ស 1 នាក់',
    '2 swimmers': 'សិស្ស 2 នាក់',
    'Private lessons': 'មេរៀនឯកជន',
    'One-to-one coaching shaped around the swimmer.': 'ការបង្វឹកមួយទល់មួយ ដែលរៀបចំតាមអ្នកហែលទឹក',
    'Personal focus': 'ការយកចិត្តទុកដាក់ផ្ទាល់ខ្លួន',
    'Beginners and improvers': 'អ្នកចាប់ផ្ដើម និងអ្នកចង់កែលម្អ',
    '30, 45 or 60 minutes': '30, 45 ឬ 60 នាទី',
    'Sibling lessons': 'មេរៀនបងប្អូន',
    'Two swimmers of a similar level learn together.': 'អ្នកហែលទឹកពីរនាក់ ដែលមានកម្រិតប្រហាក់ប្រហែលគ្នា រៀនជាមួយគ្នា',
    'Shared lesson': 'មេរៀនរៀនរួមគ្នា',
    'Small, focused setting': 'បរិយាកាសតូច និងផ្ដោតអារម្មណ៍',
    'Small groups': 'ក្រុមតូច',
    'Group lessons': 'មេរៀនជាក្រុម',
    'Learn in a small group matched by ability.': 'រៀនក្នុងក្រុមតូច ដែលចាត់ក្រុមតាមសមត្ថភាព',
    'Groups of 3 or 5': 'ក្រុម 3 ឬ 5 នាក់',
    'Encouraging setting': 'បរិយាកាសលើកទឹកចិត្ត',
    'Subject to availability': 'អាស្រ័យលើភាពទំនេរ',
    'Choose the time that works best.': 'ជ្រើសរើសរយៈពេលដែលសមស្របបំផុត',
    'Pick by age, stamina and goals.': 'ជ្រើសតាមអាយុ កម្លាំង និងគោលដៅ',
    'Short: 30 minutes': 'ខ្លី៖ 30 នាទី',
    'Standard: 45 minutes': 'ស្តង់ដារ៖ 45 នាទី',
    'Full: 60 minutes': 'ពេញ៖ 60 នាទី',
    "Not sure? We'll help you choose.": 'មិនប្រាកដ? យើងនឹងជួយអ្នកជ្រើសរើស',
    'View lesson prices': 'មើលតម្លៃមេរៀន',
    "Let's talk": 'តោះពិភាក្សាគ្នា',
    'Tell us what your swimmer needs.': 'ប្រាប់យើងពីអ្វីដែលអ្នកហែលទឹករបស់អ្នកត្រូវការ',

    /* ---- programmes (lessons.html, includes our approach) ---- */
    'Our programmes': 'កម្មវិធីរបស់យើង',
    'Swimming Programmes | Aquaholic Swim Club': 'កម្មវិធីហែលទឹក | Aquaholic Swim Club',
    'Aquaholic / Programmes': 'Aquaholic / កម្មវិធីហែលទឹក',
    'Our Swimming Programmes': 'កម្មវិធីហែលទឹករបស់យើង',
    'We offer different swimming programmes to support swimmers at every age and ability level. Whether you are entering the water for the first time, learning to swim independently, improving your technique or developing essential water safety skills, we have a programme to support your goals.': 'យើងផ្ដល់ជូននូវកម្មវិធីហែលទឹកផ្សេងៗគ្នា ដើម្បីគាំទ្រអ្នកហែលទឹកគ្រប់វ័យ និងគ្រប់កម្រិតសមត្ថភាព។ មិនថាអ្នកទើបតែចាប់ផ្តើម កំពុងរៀនហែលដោយខ្លួនឯង កែលម្អបច្ចេកទេស ឬកសាងជំនាញសុវត្ថិភាពក្នុងទឹកដ៏សំខាន់ យើងមានកម្មវិធីដែលគាំទ្រគោលដៅរបស់អ្នក',
    'A programme for every stage.': 'កម្មវិធីសម្រាប់គ្រប់ដំណាក់កាល',
    'Goal': 'គោលដៅ',
    'Lessons may include:': 'មេរៀនអាចរួមមាន៖',
    'For all ages | Children, teenagers and adults': 'សម្រាប់គ្រប់វ័យ | កុមារ យុវវ័យ និងមនុស្សពេញវ័យ',
    'Water Confidence': 'ទំនុកចិត្តក្នុងទឹក',
    'For young and first-time beginner swimmers': 'សម្រាប់កុមារតូចៗ និងអ្នកទើបចាប់ផ្ដើមហែលទឹកលើកដំបូង',
    'Designed especially for young children who are new to the water. These lessons help little swimmers feel comfortable, safe and confident while exploring the pool through fun and engaging activities.': 'រចនាឡើងជាពិសេសសម្រាប់កុមារតូចៗដែលទើបស្គាល់ទឹក។ មេរៀនទាំងនេះជួយឱ្យអ្នកហែលទឹកតូចៗស៊ាំនឹងទឹក មានសុវត្ថិភាព និងមានទំនុកចិត្ត ពេលស្វែងយល់ពីអាងទឹកតាមរយៈសកម្មភាពសប្បាយៗ និងគួរឱ្យចាប់អារម្មណ៍',
    'Swimmers are introduced to basic water familiarisation skills, including:': 'អ្នកហែលទឹកនឹងបានស្គាល់ជំនាញមូលដ្ឋានក្នុងការធ្លាប់ស៊ាំនឹងទឹក រួមមាន៖',
    'Getting comfortable in the water': 'ស៊ាំនឹងទឹក',
    'Blowing bubbles and putting their face in the water': 'ផ្លុំពពុះទឹក និងដាក់មុខក្នុងទឹក',
    'Basic floating and water movement': 'ការអណ្ដែត និងចលនាក្នុងទឹកកម្រិតមូលដ្ឋាន',
    'Developing trust and confidence in the pool': 'កសាងការជឿជាក់ និងទំនុកចិត្តនៅក្នុងអាងទឹក',
    'To help young swimmers become comfortable, confident and ready to begin learning basic swimming skills.': 'ជួយឱ្យអ្នកហែលទឹកតូចៗស៊ាំនឹងទឹក មានទំនុកចិត្ត និងត្រៀមខ្លួនរួចរាល់ដើម្បីចាប់ផ្ដើមរៀនជំនាញហែលទឹកមូលដ្ឋាន',
    'Swimming Foundations': 'មូលដ្ឋានគ្រឹះនៃការហែលទឹក',
    'Designed for anyone who wants to learn how to swim, regardless of age or previous experience. These lessons focus on building essential swimming skills so swimmers can become independent and feel comfortable swimming on their own.': 'រចនាឡើងសម្រាប់អ្នកដែលចង់រៀនហែលទឹក ដោយមិនគិតពីអាយុ ឬបទពិសោធន៍ពីមុន។ មេរៀនទាំងនេះផ្ដោតលើការកសាងជំនាញហែលទឹកសំខាន់ៗ ដើម្បីឱ្យអ្នកហែលទឹកអាចហែលបានដោយខ្លួនឯង និងមានអារម្មណ៍ងាយស្រួលពេលហែលតែម្នាក់ឯង',
    'Water confidence and breathing techniques': 'ទំនុកចិត្តក្នុងទឹក និងបច្ចេកទេសដកដង្ហើម',
    'Floating and body positioning': 'ការអណ្ដែត និងការតម្រង់ទីតាំងរាងកាយ',
    'Kicking and basic arm movements': 'គោះជើង និងចលនាដៃកម្រិតមូលដ្ឋាន',
    'Basic swimming strokes': 'ក្បាច់ហែលទឹកមូលដ្ឋាន',
    'Swimming independently and safely': 'ការហែលទឹកដោយខ្លួនឯង និងប្រកបដោយសុវត្ថិភាព',
    'To help swimmers develop the skills and confidence to swim independently and enjoy swimming as a hobby, recreational activity or form of exercise.': 'ជួយឱ្យអ្នកហែលទឹកអភិវឌ្ឍជំនាញ និងទំនុកចិត្ត ដើម្បីហែលបានដោយខ្លួនឯង និងរីករាយនឹងការហែលទឹកជាចំណូលចិត្ត សកម្មភាពកម្សាន្ត ឬជាការហាត់ប្រាណ',
    'Stroke Development': 'ការអភិវឌ្ឍក្បាច់ហែល',
    'For swimmers ready to improve their technique and progress towards competition': 'សម្រាប់អ្នកហែលទឹកដែលត្រៀមខ្លួនកែលម្អបច្ចេកទេស និងឈានទៅរកការប្រកួតប្រជែង',
    'Designed for swimmers who already have basic swimming skills and want to improve their performance. These lessons focus on refining swimming strokes, developing efficiency and building the skills needed for competitive swimming.': 'រចនាឡើងសម្រាប់អ្នកហែលទឹកដែលមានជំនាញហែលទឹកមូលដ្ឋានរួចហើយ ហើយចង់បង្កើនសមត្ថភាព។ មេរៀនទាំងនេះផ្ដោតលើការកែលម្អក្បាច់ហែល ការអភិវឌ្ឍប្រសិទ្ធភាព និងការកសាងជំនាញដែលត្រូវការសម្រាប់ការហែលទឹកប្រកួតប្រជែង',
    'Training may include:': 'ការហ្វឹកហាត់អាចរួមមាន៖',
    'Improving freestyle, backstroke, breaststroke and butterfly': 'ការកែលម្អក្បាច់សេរី ក្បាច់ផ្ងារ ក្បាច់កង្កែប និងក្បាច់មេអំបៅ',
    'Stroke technique and efficiency': 'បច្ចេកទេស និងប្រសិទ្ធភាពនៃក្បាច់ហែល',
    'Starts, turns and finishes': 'ការចាប់ផ្ដើម ការបត់ត្រឡប់ និងការបញ្ចប់',
    'Endurance and speed development': 'ការអភិវឌ្ឍភាពស៊ូទ្រាំ និងល្បឿន',
    'Training structure and preparation for competition': 'រចនាសម្ព័ន្ធហ្វឹកហាត់ និងការត្រៀមខ្លួនសម្រាប់ការប្រកួត',
    'To help swimmers improve their technique, build performance and progress towards competitive swimming.': 'ជួយឱ្យអ្នកហែលទឹកកែលម្អបច្ចេកទេស បង្កើនសមត្ថភាព និងឈានទៅរកការហែលទឹកប្រកួតប្រជែង',
    'Water Safety': 'សុវត្ថិភាពក្នុងទឹក',
    'Designed for anyone who wants to develop essential water safety knowledge and practical skills. These lessons focus on understanding potential risks around water, learning how to protect yourself and knowing how to respond when someone else is in danger.': 'រចនាឡើងសម្រាប់អ្នកដែលចង់អភិវឌ្ឍចំណេះដឹង និងជំនាញអនុវត្តជាក់ស្ដែងសំខាន់ៗអំពីសុវត្ថិភាពក្នុងទឹក។ មេរៀនទាំងនេះផ្ដោតលើការយល់ដឹងពីហានិភ័យដែលអាចកើតមានជុំវិញទឹក ការរៀនការពារខ្លួន និងការយល់ដឹងពីរបៀបឆ្លើយតប នៅពេលអ្នកដទៃស្ថិតក្នុងគ្រោះថ្នាក់',
    'Understanding water hazards and recognising dangerous situations': 'ការយល់ដឹងពីគ្រោះថ្នាក់ក្នុងទឹក និងការស្គាល់ស្ថានភាពគ្រោះថ្នាក់',
    'Safe entry and exit from the water': 'ការចុះ និងឡើងពីទឹកប្រកបដោយសុវត្ថិភាព',
    'Basic self-rescue and survival skills': 'ជំនាញជួយសង្គ្រោះខ្លួនឯង និងរស់រានមានជីវិតកម្រិតមូលដ្ឋាន',
    'Floating and conserving energy in the water': 'ការអណ្ដែត និងការសន្សំកម្លាំងនៅក្នុងទឹក',
    'Understanding how to seek help and assist someone in difficulty without putting yourself at risk': 'ការយល់ដឹងពីរបៀបស្វែងរកជំនួយ និងជួយអ្នកដែលជួបការលំបាក ដោយមិនធ្វើឱ្យខ្លួនឯងប្រឈមនឹងហានិភ័យ',
    'Basic water emergency awareness and response': 'ការយល់ដឹង និងការឆ្លើយតបចំពោះអាសន្នក្នុងទឹកកម្រិតមូលដ្ឋាន',
    'To help swimmers become more aware of water-related risks, protect themselves and understand how to respond safely when others are in danger.': 'ជួយឱ្យអ្នកហែលទឹកយល់ដឹងកាន់តែច្បាស់ពីហានិភ័យទាក់ទងនឹងទឹក ការពារខ្លួនឯង និងយល់ពីរបៀបឆ្លើយតបប្រកបដោយសុវត្ថិភាព នៅពេលអ្នកដទៃស្ថិតក្នុងគ្រោះថ្នាក់',
    'Lesson formats': 'ទម្រង់មេរៀន',
    'Learn your way.': 'រៀនតាមរបៀបរបស់អ្នក',
    'Choose how you would like to learn.': 'ជ្រើសរើសរបៀបដែលអ្នកចង់រៀន',
    'Find the right programme for your swimmer.': 'ស្វែងរកកម្មវិធីដែលសមស្របសម្រាប់អ្នកហែលទឹករបស់អ្នក',

    /* ---- Laravel app ---- */
    'Dashboard': 'ផ្ទាំងគ្រប់គ្រង',
    'Log in': 'ចូលគណនី',
    'Logging in…': 'កំពុងចូល…',
    'or log in': 'ឬចូលគណនី',
    'Phone number or username': 'លេខទូរសព្ទ ឬឈ្មោះអ្នកប្រើ',
    'Finish your account': 'បំពេញគណនីរបស់អ្នក',
    'Finish your account | Aquaholic Swim Club': 'បំពេញគណនីរបស់អ្នក | Aquaholic Swim Club',
    'Next time you can log in with your phone number and password.': 'លើកក្រោយ អ្នកអាចចូលដោយប្រើលេខទូរសព្ទ និងពាក្យសម្ងាត់',
    'Change phone number': 'ប្ដូរលេខទូរសព្ទ',
    'Phone number changed.': 'បានប្ដូរលេខទូរសព្ទ',
    'Phone number': 'លេខទូរសព្ទ',
    'Confirm password': 'បញ្ជាក់ពាក្យសម្ងាត់',
    'Enter a Cambodian mobile number, for example 012 345 678.': 'សូមបញ្ចូលលេខទូរសព្ទកម្ពុជា ឧទាហរណ៍ 012 345 678',
    'This phone number is already used by another account.': 'លេខទូរសព្ទនេះត្រូវបានប្រើដោយគណនីផ្សេងរួចហើយ',
    'The two passwords do not match.': 'ពាក្យសម្ងាត់ទាំងពីរមិនដូចគ្នា',
    'Use at least 8 characters, with letters and numbers.': 'សូមប្រើយ៉ាងតិច ៨ តួ ដែលមានអក្សរ និងលេខ',
    'Too many tries. Please try again in an hour.': 'ព្យាយាមច្រើនដងពេក សូមព្យាយាមម្ដងទៀតក្នុងមួយម៉ោងទៀត',
    'Too many tries. Please try again later.': 'ព្យាយាមច្រើនដងពេក សូមព្យាយាមម្ដងទៀតនៅពេលក្រោយ',
    'Too many tries. Please try again tomorrow.': 'ព្យាយាមច្រើនដងពេក សូមព្យាយាមម្ដងទៀតនៅថ្ងៃស្អែក',
    'Forgot it? Sign out and continue with Google or Telegram.': 'ភ្លេចមែនទេ? សូមចាកចេញ រួចបន្តជាមួយ Google ឬ Telegram',
    'Parent': 'មាតាបិតា',
    'Parent or swimmer': 'មាតាបិតា ឬអ្នកហែលទឹក',
    'Parent and swimmer': 'មាតាបិតា និងអ្នកហែលទឹក',
    'Admin': 'អ្នកគ្រប់គ្រង',
    'My profile': 'ប្រវត្តិរូបរបស់ខ្ញុំ',
    'Close': 'បិទ',
    'Save': 'រក្សាទុក',
    'Saving…': 'កំពុងរក្សាទុក…',
    'Change password': 'ប្ដូរពាក្យសម្ងាត់',
    'Current password': 'ពាក្យសម្ងាត់បច្ចុប្បន្ន',
    'New password': 'ពាក្យសម្ងាត់ថ្មី',
    'New password again': 'បញ្ចូលពាក្យសម្ងាត់ថ្មីម្ដងទៀត',
    '8 or more letters and numbers': 'អក្សរ និងលេខ យ៉ាងតិច ៨ តួ',
    'Password changed.': 'បានប្ដូរពាក្យសម្ងាត់',
    'This is not your current password.': 'ពាក្យសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវ',
    'The two new passwords do not match.': 'ពាក្យសម្ងាត់ថ្មីទាំងពីរមិនដូចគ្នា',
    'Choose a password that is different from the current one.': 'សូមជ្រើសពាក្យសម្ងាត់ដែលខុសពីពាក្យសម្ងាត់បច្ចុប្បន្ន',
    'Username': 'ឈ្មោះអ្នកប្រើ',
    'Password': 'ពាក្យសម្ងាត់',
    'Keep me signed in': 'រក្សាការចូលគណនី',
    'These details do not match our records.': 'ឈ្មោះអ្នកប្រើ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ',
    'This account is disabled. Please ask an admin.': 'គណនីនេះត្រូវបានបិទ សូមសួរអ្នកគ្រប់គ្រង',
    'Sign in': 'ចូលគណនី',
    'Sign out': 'ចាកចេញ',
    'Sign in or sign up': 'ចូល ឬបង្កើតគណនី',
    'Sign in to book': 'ចូលគណនីដើម្បីកក់',
    'Continue with Google': 'បន្តជាមួយ Google',
    'Continue with Telegram': 'បន្តជាមួយ Telegram',
    'Sign in did not finish. Please try again.': 'ការចូលគណនីមិនបានបញ្ចប់ទេ សូមព្យាយាមម្ដងទៀត',
    'This account is disabled. Please contact Aquaholic.': 'គណនីនេះត្រូវបានបិទ សូមទាក់ទង Aquaholic',
    'My lessons': 'មេរៀនរបស់ខ្ញុំ',
    'Coming up': 'មេរៀនបន្ទាប់',
    'Past and cancelled': 'មេរៀនមុន និងមេរៀនដែលបានបោះបង់',
    'No lessons yet. Lessons you book while signed in show here.': 'មិនទាន់មានមេរៀនទេ មេរៀនដែលអ្នកកក់ពេលចូលគណនី នឹងបង្ហាញនៅទីនេះ',
    'Choosing your coach': 'កំពុងជ្រើសរើសគ្រូបង្វឹក',
    'Confirmed': 'បានបញ្ជាក់',
    'Finished': 'បានបញ្ចប់',
    "Coach's note": 'កំណត់សម្គាល់ពីគ្រូបង្វឹក',
    'Cancelled': 'បានបោះបង់',
    'Details': 'ព័ត៌មានលម្អិត',
    'Lesson messages on Telegram': 'សារអំពីមេរៀនតាម Telegram',
    'Not connected': 'មិនទាន់ភ្ជាប់',
    'Connect Telegram': 'ភ្ជាប់ Telegram',
    'Press START in Telegram to finish.': 'ចុច START ក្នុង Telegram ដើម្បីបញ្ចប់',
    'Connected': 'បានភ្ជាប់',
    'Messages are off. Send /start to the bot.': 'សារត្រូវបានបិទ សូមផ្ញើ /start ទៅ bot',
    'Get lesson messages on Telegram': 'ទទួលសារអំពីមេរៀនតាម Telegram',
    'Confirmations, reminders and changes.': 'ការបញ្ជាក់ ការរំលឹក និងការផ្លាស់ប្ដូរ',
    'Skip for now': 'រំលងសិន',
    'Continue': 'បន្ត',
    'Get lesson messages | Aquaholic Swim Club': 'ទទួលសារអំពីមេរៀន | Aquaholic Swim Club',
    'Disconnect': 'ផ្ដាច់',
    'Lesson details': 'ព័ត៌មានលម្អិតអំពីមេរៀន',
    'Age': 'អាយុ',
    'Not set': 'មិនទាន់កំណត់',
    'Open map': 'បើកផែនទី',
    'Sign in | Aquaholic Swim Club': 'ចូលគណនី | Aquaholic Swim Club',
    'My account': 'គណនីរបស់ខ្ញុំ',
    'My swimmers': 'អ្នកហែលទឹករបស់ខ្ញុំ',
    'My swimmers | Aquaholic Swim Club': 'អ្នកហែលទឹករបស់ខ្ញុំ | Aquaholic Swim Club',
    'No swimmers yet. Our team will add them for you.': 'មិនទាន់មានអ្នកហែលទឹកទេ ក្រុមការងាររបស់យើងនឹងបន្ថែមជូនអ្នក',
    'Next lesson': 'មេរៀនបន្ទាប់',
    'Lesson history': 'ប្រវត្តិមេរៀន',
    'Finished lessons will show here.': 'មេរៀនដែលបានបញ្ចប់នឹងបង្ហាញនៅទីនេះ',
    'No note yet': 'មិនទាន់មានកំណត់សម្គាល់',
    'Show all lessons': 'បង្ហាញមេរៀនទាំងអស់',
    'Now at': 'ឥឡូវនេះ',
    'Me': 'ខ្ញុំ',
    'My child': 'កូនរបស់ខ្ញុំ',
    'Notes (optional)': 'កំណត់សម្គាល់ (មិនចាំបាច់)',
    'Who is swimming?': 'តើអ្នកណាហែលទឹក?',
    'Another child': 'កូនម្នាក់ទៀត',
    'Your age (optional)': 'អាយុរបស់អ្នក (មិនចាំបាច់)',
    "Swimmer's name": 'ឈ្មោះអ្នកហែលទឹក',
    'Edit': 'កែប្រែ',
    'Remove': 'លុប',
    'Cancel': 'បោះបង់',
    'My lessons | Aquaholic Swim Club': 'មេរៀនរបស់ខ្ញុំ | Aquaholic Swim Club',
    'Coach profiles will appear here soon.': 'ប្រវត្តិរូបគ្រូបង្វឹកនឹងបង្ហាញនៅទីនេះឆាប់ៗ',

    /* ---- coaches ---- */
    'Our Coaches | Aquaholic Swim Club': 'គ្រូបង្វឹករបស់យើង | Aquaholic Swim Club',
    'Aquaholic / Coaches': 'Aquaholic / គ្រូបង្វឹក',
    'A team behind every swimmer.': 'ក្រុមការងារនៅពីក្រោយអ្នកហែលទឹកគ្រប់រូប',
    'Meet the coaches of Aquaholic.': 'ស្គាល់គ្រូបង្វឹករបស់ Aquaholic',
    'Turn on JavaScript to see our coaches.': 'សូមបើក JavaScript ដើម្បីមើលគ្រូបង្វឹករបស់យើង',
    'Work with our team': 'ធ្វើការជាមួយក្រុមរបស់យើង',
    "We'll help you find the right coach.": 'យើងនឹងជួយអ្នករកគ្រូបង្វឹកដែលសមស្រប',
    'Contact Aquaholic': 'ទាក់ទង Aquaholic',
    // coach names
    'Manith': 'ម៉ានីត',
    'Somavattey': 'សុម៉ាវត្តី',
    'Puch': 'ប៉ុច',
    'Imra': 'អ៊ីមរ៉ា',
    'Founder': 'ស្ថាបនិក',
    'Swimming coach': 'គ្រូបង្វឹកហែលទឹក',
    'View profile': 'ព័ត៌មានបន្ថែម',
    'Close profile': 'បិទប្រវត្តិរូប',
    'Close news': 'បិទព័ត៌មាន',
    'Previous': 'មុន',
    'Next': 'បន្ទាប់',
    'Experience': 'បទពិសោធន៍',
    'Background': 'ប្រវត្តិ',
    'Qualifications': 'គុណវុឌ្ឍិ',
    'Certificates': 'វិញ្ញាបនបត្រ',
    'Certificate': 'វិញ្ញាបនបត្រ',
    'Photo': 'រូបថត',
    'In action': 'ពេលកំពុងបង្វឹក',
    'Profile coming soon': 'ប្រវត្តិរូបនឹងមកដល់ឆាប់ៗ',
    'Other profiles': 'ប្រវត្តិរូបផ្សេងទៀត',
    'Image viewer': 'កម្មវិធីមើលរូបភាព',
    'Close image': 'បិទរូបភាព',
    'Previous image': 'រូបភាពមុន',
    'Next image': 'រូបភាពបន្ទាប់',

    /* ---- pricing ---- */
    'Pricing | Aquaholic Swim Club': 'តម្លៃ | Aquaholic Swim Club',
    'Show prices for': 'បង្ហាញតម្លៃសម្រាប់',
    'Aquaholic / Pricing': 'Aquaholic / តម្លៃ',
    'Clear options for your swimming goals.': 'ជម្រើសច្បាស់លាស់ សម្រាប់គោលដៅហែលទឹករបស់អ្នក',
    'Pick a session length and group size. Prices in US dollars.': 'ជ្រើសរើសរយៈពេល និងទំហំក្រុម',
    'Lesson prices': 'តម្លៃមេរៀន',
    'Single session': 'មួយវគ្គ',
    '10-session package': 'កញ្ចប់ 10 វគ្គ',
    'save up to $20': 'សន្សំបានរហូតដល់ $20',
    'Private': 'ឯកជន',
    'Sibling': 'បងប្អូន',
    'Small group': 'ក្រុមតូច',
    'Group': 'ក្រុម',
    'save $10': 'សន្សំ $10',
    'save $15': 'សន្សំ $15',
    'save $20': 'សន្សំ $20',
    'one swimmer': 'សិស្សម្នាក់',
    'Packages are valid for three months.': 'កញ្ចប់មានសុពលភាពរយៈពេលបីខែ',
    'Coach, pool and group are confirmed before you buy. Venue fees may vary.': 'គ្រូបង្វឹក អាងទឹក និងក្រុម នឹងត្រូវបញ្ជាក់មុនពេលអ្នកទិញ ថ្លៃទីកន្លែងអាចប្រែប្រួល',
    'Need help choosing?': 'ត្រូវការជំនួយក្នុងការជ្រើសរើស?',
    'Ask us which option suits your swimmer.': 'សួរយើងថាជម្រើសណាសមនឹងអ្នកហែលទឹករបស់អ្នក',
    'Ask about pricing': 'សួរអំពីតម្លៃ',

    /* ---- news ---- */
    'Club News | Aquaholic Swim Club': 'ព័ត៌មានក្លឹប | Aquaholic Swim Club',
    'Filter news by topic': 'ច្រោះព័ត៌មានតាមប្រធានបទ',
    'Search news': 'ស្វែងរកព័ត៌មាន',
    'Aquaholic / News': 'Aquaholic / ព័ត៌មាន',
    "Aquaholic's News": 'ព័ត៌មាន Aquaholic',
    'Announcements, club updates and helpful tips for swimmers and families.': 'សេចក្ដីប្រកាស ព័ត៌មានក្លឹប និងគន្លឹះមានប្រយោជន៍ សម្រាប់អ្នកហែលទឹក និងគ្រួសារ',
    'Load more news': 'បង្ហាញព័ត៌មានបន្ថែម',
    'Read more': 'អានបន្ថែម',
    'Latest': 'ថ្មីបំផុត',
    'Read the full story': 'អានអត្ថបទពេញ',
    'News from the club will appear here soon.': 'ព័ត៌មានពីក្លឹបនឹងបង្ហាញនៅទីនេះឆាប់ៗ',
    'All': 'ទាំងអស់',
    'Show all news': 'បង្ហាញព័ត៌មានទាំងអស់',
    'Copy link': 'ចម្លងតំណ',
    'Link copied': 'បានចម្លងតំណ',
    'Copy the address bar link': 'សូមចម្លងតំណពីរបារអាសយដ្ឋាន',
    // news posts (assets/js/news-data.js)
    'Club update': 'ព័ត៌មានថ្មីពីក្លឹប',
    'Coaching': 'ការបង្វឹក',
    'Swimmers training in a pool': 'អ្នកហែលទឹកកំពុងហ្វឹកហាត់ក្នុងអាង',
    'Swimmer in the water': 'អ្នកហែលទឹកក្នុងទឹក',
    'Swimmer practising freestyle': 'អ្នកហែលទឹកកំពុងហាត់ហែលសេរី',
    'Now welcoming new swimmers': 'ឥឡូវនេះ ទទួលអ្នកហែលទឹកថ្មី',
    'Children and adults can enquire about private, sibling and small-group lessons.': 'កុមារ និងមនុស្សពេញវ័យ អាចសួរព័ត៌មានអំពីមេរៀនឯកជន មេរៀនបងប្អូន និងមេរៀនក្រុមតូច',
    'Aquaholic Swim Club is welcoming enquiries from new swimmers in Phnom Penh, for children and adults alike.': 'Aquaholic Swim Club កំពុងទទួលសំណួរពីអ្នកហែលទឹកថ្មីនៅភ្នំពេញ ទាំងកុមារ និងមនុស្សពេញវ័យ',
    'Choose from private lessons, sibling lessons or small groups. Tell us a little about the swimmer, such as their age, current confidence in the water and what they would like to achieve, and we will suggest a suitable option.': 'ជ្រើសរើសពីមេរៀនឯកជន មេរៀនបងប្អូន ឬក្រុមតូច ប្រាប់យើងបន្តិចអំពីអ្នកហែលទឹក ដូចជាអាយុ ទំនុកចិត្តក្នុងទឹកបច្ចុប្បន្ន និងអ្វីដែលគាត់ចង់សម្រេចបាន ហើយយើងនឹងណែនាំជម្រើសដែលសមស្រប',
    'Send an enquiry from our Contact page or message us on Telegram.': 'ផ្ញើសំណួរពីទំព័រទំនាក់ទំនងរបស់យើង ឬផ្ញើសារមកយើងតាម Telegram',
    'Everyday water-safety habits': 'ទម្លាប់សុវត្ថិភាពក្នុងការហែលទឹកប្រចាំថ្ងៃ',
    'Small habits help build safer confidence around water for the whole family.': 'ទម្លាប់តូចៗ ជួយកសាងទំនុកចិត្តប្រកបដោយសុវត្ថិភាពនៅក្នុងទឹក សម្រាប់គ្រួសារទាំងមូល',
    'Water safety is part of every Aquaholic lesson, and a few everyday habits make a real difference outside lessons too.': 'សុវត្ថិភាពក្នុងការហែលទឹក ជាផ្នែកមួយនៃគ្រប់មេរៀនរបស់ Aquaholic ហើយទម្លាប់ប្រចាំថ្ងៃមួយចំនួន ក៏ធ្វើឱ្យមានភាពខុសគ្នាពិតប្រាកដនៅក្រៅមេរៀនផងដែរ',
    "Swim in supervised areas, stay within arm's reach of young or new swimmers, and agree simple rules before getting in the water.": 'ហែលទឹកនៅកន្លែងដែលមានការឃ្លាំមើល នៅជិតល្មមអាចចាប់ដល់អ្នកហែលទឹកតូចៗ ឬអ្នកទើបរៀន ហើយព្រមព្រៀងគ្នាលើច្បាប់សាមញ្ញៗ មុនពេលចុះទឹក',
    'Confidence grows step by step. Practising calm breathing and floating in lessons helps swimmers feel more in control around water.': 'ទំនុកចិត្តរីកចម្រើនមួយជំហានម្ដងៗ ការហាត់ដកដង្ហើមឱ្យស្ងប់ និងការអណ្ដែតក្នុងមេរៀន ជួយឱ្យអ្នកហែលទឹកគ្រប់គ្រងខ្លួនបានល្អជាងមុននៅជុំវិញទឹក',
    'How we help swimmers progress': 'របៀបដែលយើងជួយអ្នកហែលទឹកឱ្យរីកចម្រើន',
    'Clear goals let each swimmer build skills step by step, at their own pace.': 'គោលដៅច្បាស់លាស់ ជួយឱ្យអ្នកហែលទឹកម្នាក់ៗ កសាងជំនាញមួយជំហានម្ដងៗ តាមល្បឿនរបស់ខ្លួន',
    'Every swimmer starts somewhere. Our coaches set clear, achievable goals so progress feels positive and structured.': 'អ្នកហែលទឹកគ្រប់រូបសុទ្ធតែមានចំណុចចាប់ផ្ដើម គ្រូបង្វឹករបស់យើងកំណត់គោលដៅច្បាស់លាស់ និងអាចសម្រេចបាន ដើម្បីឱ្យការរីកចម្រើនមានភាពវិជ្ជមាន និងមានរបៀប',
    'Lessons focus on confidence first, then build technique, movement and water-safety skills as the swimmer is ready.': 'មេរៀនផ្ដោតលើទំនុកចិត្តជាមុន បន្ទាប់មកកសាងបច្ចេកទេស ចលនា និងជំនាញសុវត្ថិភាពក្នុងការហែលទឹក នៅពេលអ្នកហែលទឹកត្រៀមខ្លួនរួច',
    'Read more about how we teach on our Approach page.': 'អានបន្ថែមអំពីរបៀបដែលយើងបង្រៀន នៅលើទំព័រវិធីសាស្ត្ររបស់យើង',

    /* ---- contact ---- */
    'Contact | Aquaholic Swim Club': 'ទំនាក់ទំនង | Aquaholic Swim Club',
    'Aquaholic / Contact': 'Aquaholic / ទំនាក់ទំនង',
    'Tell us about your swimmer.': 'ប្រាប់យើងអំពីអ្នកហែលទឹករបស់អ្នក',
    "Share a few details and we'll suggest a lesson.": 'ចែករំលែកព័ត៌មានបន្តិច ហើយយើងនឹងណែនាំមេរៀនដែលសមស្រប',
    "Let's connect": 'តោះភ្ជាប់ទំនាក់ទំនង',
    "We'd love to hear from you.": 'យើងរីករាយនឹងទទួលដំណឹងពីអ្នក',
    'Location': 'ទីតាំង',
    'How it works': 'របៀបដំណើរការ',
    'Send your details': 'ផ្ញើព័ត៌មានរបស់អ្នក',
    'Get a lesson suggestion': 'ទទួលការណែនាំមេរៀន',
    'Confirm venue and time': 'បញ្ជាក់ទីកន្លែង និងម៉ោង',
    'Lesson enquiry': 'សំណួរអំពីមេរៀន',
    'Community questions': 'សំណួរពីសហគមន៍',
    'Show all questions': 'បង្ហាញសំណួរទាំងអស់',
    'Your question': 'សំណួររបស់អ្នក',
    'What would you like to know?': 'តើអ្នកចង់ដឹងអ្វី?',
    'Send question': 'ផ្ញើសំណួរ',
    'We may show it below with our answer, never with your name.': 'យើងអាចបង្ហាញសំណួរនេះខាងក្រោមជាមួយចម្លើយ ដោយមិនបង្ហាញឈ្មោះអ្នកទេ',
    'Your question is submitted': 'សំណួររបស់អ្នកត្រូវបានផ្ញើរួចហើយ',
    'Our team will review and answer it. Thank you!': 'ក្រុមការងាររបស់យើងនឹងពិនិត្យ និងឆ្លើយសំណួរនេះ។ សូមអរគុណ!',
    'OK': 'យល់ព្រម',
    'Your question could not be sent. Please try again.': 'មិនអាចផ្ញើសំណួររបស់អ្នកបានទេ សូមព្យាយាមម្ដងទៀត',
    'Beginner / new to swimming': 'អ្នកចាប់ផ្ដើម / ទើបរៀនហែលទឹក',
    'Some water confidence': 'មានទំនុកចិត្តក្នុងទឹកខ្លះ',
    'Can swim independently': 'អាចហែលទឹកដោយខ្លួនឯង',
    'Looking to improve technique': 'ចង់កែលម្អបច្ចេកទេស',
    'Not sure yet': 'មិនទាន់ប្រាកដ',
    'Private 1:1': 'ឯកជន 1:1',
    'Sibling 1:2': 'បងប្អូន 1:2',
    'Small group 1:3': 'ក្រុមតូច 1:3',
    'Group 1:5': 'ក្រុម 1:5',
    'Nothing is stored.': 'មិនមានទិន្នន័យណាត្រូវបានរក្សាទុកទេ',

    /* ---- book a lesson ---- */
    'Book a Lesson | Aquaholic Swim Club': 'កក់មេរៀន | Aquaholic Swim Club',
    'Lesson type': 'ប្រភេទមេរៀន',
    'Session length': 'រយៈពេលមេរៀន',
    'Previous month': 'ខែមុន',
    'Next month': 'ខែបន្ទាប់',
    'e.g. 7 years old': 'ឧ. អាយុ 7 ឆ្នាំ',
    'Level, goals or questions': 'កម្រិត គោលដៅ ឬសំណួរ',
    'Aquaholic / Book a lesson': 'Aquaholic / កក់មេរៀន',
    'Book a lesson.': 'កក់មេរៀន',
    'Pick a time and coach to book your lesson.': 'ជ្រើសរើសម៉ោង និងគ្រូបង្វឹក ដើម្បីកក់មេរៀនរបស់អ្នក',
    'Choose your lesson': 'ជ្រើសរើសមេរៀន',
    'Pick a date': 'ជ្រើសរើសកាលបរិច្ឆេទ',
    'Mon': 'ច', 'Tue': 'អ', 'Wed': 'ពុ', 'Thu': 'ព្រ', 'Fri': 'សុ', 'Sat': 'ស', 'Sun': 'អា',
    'Times available': 'មានម៉ោងទំនេរ',
    'Pick a time': 'ជ្រើសរើសម៉ោង',
    'Choose a coach': 'ជ្រើសរើសគ្រូបង្វឹក',
    'Your booking': 'ការកក់របស់អ្នក',
    'Lesson': 'មេរៀន',
    'Length': 'រយៈពេល',
    'Date': 'កាលបរិច្ឆេទ',
    'Time': 'ម៉ោង',
    'Coach': 'គ្រូបង្វឹក',
    'Total price': 'តម្លៃសរុប',
    'Your name': 'ឈ្មោះរបស់អ្នក',
    'Phone / Telegram': 'លេខទូរសព្ទ / Telegram',
    "Swimmer's age": 'អាយុអ្នកហែលទឹក',
    'Notes': 'កំណត់សម្គាល់',
    'Location (optional)': 'ទីតាំង (មិនចាំបាច់)',
    'Previous location': 'ទីតាំងមុន',
    'Google Maps link': 'តំណ Google Maps',
    'Pool name or Google Maps link': 'ឈ្មោះអាង ឬតំណ Google Maps',
    'Book this lesson': 'កក់មេរៀននេះ',
    'Sending…': 'កំពុងផ្ញើ…',
    'Next you pay by ABA or any bank app. Your lesson is confirmed after that.': 'បន្ទាប់មកអ្នកបង់ប្រាក់តាម ABA ឬកម្មវិធីធនាគារណាមួយ។ មេរៀនរបស់អ្នកនឹងត្រូវបានបញ្ជាក់បន្ទាប់ពីនោះ',
    'Pay for your lesson': 'បង់ប្រាក់សម្រាប់មេរៀនរបស់អ្នក',
    'Pay to book': 'បង់ប្រាក់ដើម្បីកក់',
    'Not paid': 'មិនទាន់បង់ប្រាក់',
    'Not paid yet': 'មិនទាន់បង់ប្រាក់',
    'Checking payment': 'កំពុងពិនិត្យការបង់ប្រាក់',
    'We are checking your payment': 'យើងកំពុងពិនិត្យការបង់ប្រាក់របស់អ្នក',
    'We are already checking your payment.': 'យើងកំពុងពិនិត្យការបង់ប្រាក់របស់អ្នករួចហើយ',
    'Payment received': 'បានទទួលការបង់ប្រាក់',
    'Thank you! We received your payment.': 'អរគុណ! យើងបានទទួលការបង់ប្រាក់របស់អ្នក',
    'Your coach is no longer free at this time. We will choose another coach and tell you.': 'គ្រូបង្វឹករបស់អ្នកមិនទំនេរនៅម៉ោងនេះទៀតទេ យើងនឹងជ្រើសរើសគ្រូផ្សេង ហើយប្រាប់អ្នក',
    'Someone from the club will check your receipt soon. You do not need to pay again.': 'ក្លឹបនឹងពិនិត្យបង្កាន់ដៃរបស់អ្នកឆាប់ៗ អ្នកមិនចាំបាច់បង់ម្ដងទៀតទេ',
    'We keep this time for you only after you pay. You can also pay later in My lessons.': 'យើងរក្សាម៉ោងនេះទុកសម្រាប់អ្នក តែបន្ទាប់ពីអ្នកបង់ប្រាក់ប៉ុណ្ណោះ។ អ្នកក៏អាចបង់ពេលក្រោយនៅក្នុង «មេរៀនរបស់ខ្ញុំ»',
    'Not booked yet. Pay to confirm this time.': 'មិនទាន់កក់រួចទេ សូមបង់ប្រាក់ដើម្បីបញ្ជាក់ម៉ោងនេះ',
    'This time was taken. Please book another time. Already paid? Send your receipt.': 'ម៉ោងនេះមានគេកក់ហើយ សូមកក់ម៉ោងផ្សេង។ បានបង់ហើយ? សូមផ្ញើបង្កាន់ដៃ',
    'This time was just taken, so please do not pay. Book another time.': 'ម៉ោងនេះទើបតែមានគេកក់ សូមកុំបង់ប្រាក់។ សូមកក់ម៉ោងផ្សេង',
    'Open ABA to pay': 'បើក ABA ដើម្បីបង់ប្រាក់',
    'Scan with ABA or any bank app, or tap the button.': 'ស្កេនដោយ ABA ឬកម្មវិធីធនាគារណាមួយ ឬចុចប៊ូតុង',
    'Send this amount to our ABA account.': 'សូមផ្ញើចំនួននេះទៅគណនី ABA របស់យើង',
    'After you pay, send your receipt': 'បន្ទាប់ពីបង់ប្រាក់ សូមផ្ញើបង្កាន់ដៃ',
    'Already paid? Send your receipt': 'បានបង់ហើយ? សូមផ្ញើបង្កាន់ដៃ',
    'Choose the screenshot': 'ជ្រើសរើសរូបថតអេក្រង់',
    'Change picture': 'ប្ដូររូបភាព',
    'Receipt': 'បង្កាន់ដៃ',
    'Paid': 'បានបង់',
    'Paid by': 'អ្នកបង់ប្រាក់',
    'Bank transaction': 'ប្រតិបត្តិការធនាគារ',
    'Paid on': 'ថ្ងៃបង់ប្រាក់',
    'Transaction': 'លេខប្រតិបត្តិការ',
    'Send receipt': 'ផ្ញើបង្កាន់ដៃ',
    'Checking your receipt…': 'កំពុងពិនិត្យបង្កាន់ដៃ…',
    'This can take up to a minute. Please keep this page open.': 'អាចចំណាយពេលរហូតដល់មួយនាទី សូមកុំបិទទំព័រនេះ',
    'Your receipt could not be sent. Please try again.': 'មិនអាចផ្ញើបង្កាន់ដៃបានទេ សូមព្យាយាមម្ដងទៀត',
    'Please wait a minute and try again.': 'សូមរង់ចាំមួយនាទី ហើយព្យាយាមម្ដងទៀត',
    'Please send a clear picture of the receipt (JPG or PNG).': 'សូមផ្ញើរូបបង្កាន់ដៃឱ្យច្បាស់ (JPG ឬ PNG)',
    'This picture is too large. Please send one under 8 MB.': 'រូបភាពនេះធំពេក សូមផ្ញើរូបដែលតូចជាង 8 MB',
    'This lesson was cancelled.': 'មេរៀននេះត្រូវបានលុបចោល',
    'This lesson is already paid.': 'មេរៀននេះបានបង់ប្រាក់រួចហើយ',
    'This receipt was already used. Please send the receipt of this payment.': 'បង្កាន់ដៃនេះត្រូវបានប្រើរួចហើយ សូមផ្ញើបង្កាន់ដៃនៃការបង់ប្រាក់នេះ',
    'We could not see a payment receipt in this picture. Please send a clear screenshot of the receipt.': 'យើងមើលមិនឃើញបង្កាន់ដៃបង់ប្រាក់ក្នុងរូបនេះទេ សូមផ្ញើរូបថតអេក្រង់បង្កាន់ដៃឱ្យច្បាស់',
    'This payment is not completed yet. Please send the receipt after it is paid.': 'ការបង់ប្រាក់នេះមិនទាន់រួចរាល់ទេ សូមផ្ញើបង្កាន់ដៃបន្ទាប់ពីបង់រួច',
    'This payment was sent to another account.': 'ការបង់ប្រាក់នេះត្រូវបានផ្ញើទៅគណនីផ្សេង',
    'The amount on this receipt is not the price of this lesson.': 'ចំនួនទឹកប្រាក់លើបង្កាន់ដៃនេះមិនត្រូវនឹងតម្លៃមេរៀននេះទេ',
    'You can see it in My lessons.': 'អ្នកអាចមើលវានៅក្នុង «មេរៀនរបស់ខ្ញុំ»',
    'This time was just taken. Please choose another time.': 'ម៉ោងនេះទើបតែមានគេកក់ សូមជ្រើសរើសម៉ោងផ្សេង',
    'Lesson confirmed': 'មេរៀនត្រូវបានបញ្ជាក់',
    'Your booking could not be sent. Please try again.': 'មិនអាចផ្ញើការកក់របស់អ្នកបានទេ សូមព្យាយាមម្ដងទៀត',
    'Ref': 'លេខយោង',
    'When': 'ពេលវេលា',
    'Turn on JavaScript to book online, or message us on': 'សូមបើក JavaScript ដើម្បីកក់តាមអ៊ីនធឺណិត ឬផ្ញើសារមកយើងតាម',
    'Choose a date first': 'សូមជ្រើសរើសកាលបរិច្ឆេទជាមុនសិន',
    'No free times on this day.': 'គ្មានម៉ោងទំនេរនៅថ្ងៃនេះទេ',
    'No coach schedules have been added yet.': 'មិនទាន់មានកាលវិភាគគ្រូបង្វឹកនៅឡើយទេ'
  };

  // text in a particular place that needs a different translation
  var CONTEXT = [
    ['.coach-modal', 'About', 'អំពីគ្រូ'],
    ['[data-done="when"]', /^(.+), (\d\d:\d\d) with (.+)$/, function (m, a, t, b) { return dateKm(a) + ', ' + t + ' ជាមួយ ' + nm(b); }]
  ];

  // text built from pieces (numbers, names), matched by pattern
  var min = function (n) { return n + ' នាទី'; };
  var nm = function (n) { return KM[n] || n; }; // a name, in Khmer when listed above
  // dates: month and day names (dates are written in English first, e.g. 'Wed, 23 Dec 2026')
  var MONTHS = ['មករា','កុម្ភៈ','មីនា','មេសា','ឧសភា','មិថុនា','កក្កដា','សីហា','កញ្ញា','តុលា','វិច្ឆិកា','ធ្នូ'];
  var MNAMES = ['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'];
  var DAYS = { mon: 'ច័ន្ទ', tue: 'អង្គារ', wed: 'ពុធ', thu: 'ព្រហស្បតិ៍', fri: 'សុក្រ', sat: 'សៅរ៍', sun: 'អាទិត្យ' };
  var DATE_WORD = /^(?:(?:Mon|Tue|Wed|Thu|Fri|Sat|Sun)[a-z]*|(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*|\d{1,4})$/;
  function isDate(s) { var w = s.replace(/,/g, ' ').trim().split(/\s+/); return w.length > 1 && w.every(function (x) { return DATE_WORD.test(x); }) && /[A-Za-z]/.test(s); }
  function dateKm(s) {
    return s.replace(/[A-Za-z]+/g, function (w) {
      var k = w.slice(0, 3).toLowerCase(), m = MNAMES.indexOf(k);
      if (m > -1) return MONTHS[m];
      return DAYS[k] ? (w.length > 3 ? 'ថ្ងៃ' : '') + DAYS[k] : w;
    });
  }
  var RULES = [
    [/^Age (\d+)$/, function (m, n) { return 'អាយុ ' + n + ' ឆ្នាំ'; }],
    [/^(\d+) min$/, function (m, n) { return min(n); }],
    [/^(\d+) minutes$/, function (m, n) { return min(n); }],
    [/^1 coach : (\d+) swimmers?$/, function (m, n) { return 'គ្រូ 1 : សិស្ស ' + n; }],
    [/^\$(\d+) per swimmer$/, function (m, n) { return '$' + n + ' ក្នុងម្នាក់'; }],
    [/^(\d+) coach(es)?$/, function (m, n) { return 'គ្រូ ' + n + ' នាក់'; }],
    [/^(.+), times available$/, function (m, d) { return dateKm(d) + ', មានម៉ោងទំនេរ'; }],
    [/^(.+), no times$/, function (m, d) { return dateKm(d) + ', គ្មានម៉ោងទំនេរ'; }],
    [/^total for (\d+) swimmers$/, function (m, n) { return 'សរុបសម្រាប់សិស្ស ' + n + ' នាក់'; }],
    [/^save \$(\d+)$/, function (m, n) { return 'សន្សំ $' + n; }],
    [/^save up to \$(\d+)$/, function (m, n) { return 'សន្សំបានរហូតដល់ $' + n; }],
    [/^(.+) (1:\d+)(?: · (\d+) min)?$/, function (m, n, r, len) { return (EXTRA[n] || KM[n] || n) + ' ' + r + (len ? ' · ' + min(len) : ''); }],
    [/^Read: (.+)$/, function (m, t) { return 'អាន៖ ' + (KM[t] || t); }],
    [/^Previous profile: (.+)$/, function (m, n) { return 'ប្រវត្តិរូបមុន៖ ' + nm(n); }],
    [/^Next profile: (.+)$/, function (m, n) { return 'ប្រវត្តិរូបបន្ទាប់៖ ' + nm(n); }],
    [/^(.+), (.+)\. View profile$/, function (m, n, r) { return nm(n) + ', ' + (KM[r] || r) + ' ព័ត៌មានបន្ថែម'; }],
    [/^(.+), (Founder|Swimming coach)$/, function (m, n, r) { return nm(n) + ', ' + KM[r]; }],
    [/^(.+) – view larger$/, function (m, t) { return (KM[t] || t) + ' – មើលធំ'; }],
    [/^(.+)’s experience, certificates and photos will be added here\.$/, function (m, n) { return 'បទពិសោធន៍ វិញ្ញាបនបត្រ និងរូបថតរបស់ ' + nm(n) + ' នឹងត្រូវបន្ថែមនៅទីនេះ'; }],
    [/^(?:Showing (\d+) of )?(\d+) posts?(?: in (.+?))?(?: matching “(.*)”)?$/, function (m, a, b, topic, q) {
      return (a ? 'បង្ហាញ ' + a + ' ក្នុងចំណោម ' : '') + b + ' អត្ថបទ' + (topic ? ' ក្នុង ' + (KM[topic] || topic) : '') + (q ? ' ដែលត្រូវនឹង “' + q + '”' : '');
    }]
  ];

  // Khmer typed in the dashboard for editable page text (added by the React app); used before the list above
  var EXTRA = {};

  function tr(text, el) {
    var k = text.replace(/\s+/g, ' ').trim();
    if (!k || !/[A-Za-z]/.test(k)) return null;
    if (Object.prototype.hasOwnProperty.call(EXTRA, k)) return EXTRA[k];
    for (var i = 0; i < CONTEXT.length; i++) {
      var c = CONTEXT[i];
      if (el && el.closest && el.closest(c[0])) {
        if (typeof c[1] === 'string' ? c[1] === k : c[1].test(k)) return typeof c[1] === 'string' ? c[2] : k.replace(c[1], c[2]);
      }
    }
    if (Object.prototype.hasOwnProperty.call(KM, k)) return KM[k];
    for (var j = 0; j < RULES.length; j++) if (RULES[j][0].test(k)) return k.replace(RULES[j][0], RULES[j][1]);
    if (isDate(k)) return dateKm(k);
    return null;
  }

  // ។ is used only in body paragraphs: page intros (.lead), news articles and coach bios.
  // Titles, subtitles, card descriptions, notes, buttons and labels stay without it.
  var BODY = '.lead, .nm-text p, .news-lead-excerpt, .cm-about p';
  // Sentences inside these longer paragraphs need ។ in the middle too:
  var PARA = {
    'Aquaholic Swim Club. All rights reserved.': 'Aquaholic Swim Club។ រក្សាសិទ្ធិគ្រប់យ៉ាង។',
    'Swimming is more than a sport. It is a life skill. We help swimmers of every age build confidence, technique and water safety.': 'ការហែលទឹកលើសពីកីឡា។ វាជាជំនាញជីវិត។ យើងជួយអ្នកហែលទឹកគ្រប់វ័យ កសាងទំនុកចិត្ត បច្ចេកទេស និងសុវត្ថិភាពក្នុងការហែលទឹក។',
    'Coach, pool and group are confirmed before you buy. Venue fees may vary.': 'គ្រូបង្វឹក អាងទឹក និងក្រុម នឹងត្រូវបញ្ជាក់មុនពេលអ្នកទិញ។ ថ្លៃទីកន្លែងអាចប្រែប្រួល។',
    'Choose from private lessons, sibling lessons or small groups. Tell us a little about the swimmer, such as their age, current confidence in the water and what they would like to achieve, and we will suggest a suitable option.': 'ជ្រើសរើសពីមេរៀនឯកជន មេរៀនបងប្អូន ឬក្រុមតូច។ ប្រាប់យើងបន្តិចអំពីអ្នកហែលទឹក ដូចជាអាយុ ទំនុកចិត្តក្នុងទឹកបច្ចុប្បន្ន និងអ្វីដែលគាត់ចង់សម្រេចបាន ហើយយើងនឹងណែនាំជម្រើសដែលសមស្រប។',
    'Confidence grows step by step. Practising calm breathing and floating in lessons helps swimmers feel more in control around water.': 'ទំនុកចិត្តរីកចម្រើនមួយជំហានម្ដងៗ។ ការហាត់ដកដង្ហើមឱ្យស្ងប់ និងការអណ្ដែតក្នុងមេរៀន ជួយឱ្យអ្នកហែលទឹកគ្រប់គ្រងខ្លួនបានល្អជាងមុននៅជុំវិញទឹក។',
    'Every swimmer starts somewhere. Our coaches set clear, achievable goals so progress feels positive and structured.': 'អ្នកហែលទឹកគ្រប់រូបសុទ្ធតែមានចំណុចចាប់ផ្ដើម។ គ្រូបង្វឹករបស់យើងកំណត់គោលដៅច្បាស់លាស់ និងអាចសម្រេចបាន ដើម្បីឱ្យការរីកចម្រើនមានភាពវិជ្ជមាន និងមានរបៀប។'
  };
  function fullStop(en, km, el) {
    if (!el.closest || !el.closest(BODY)) return km;
    var k = en.replace(/\s+/g, ' ').trim();
    if (Object.prototype.hasOwnProperty.call(PARA, k)) return PARA[k];
    if (!/\.$/.test(k) || /[។?!]$/.test(km)) return km;
    return km.replace(/\s*$/, '') + '។';
  }

  var SKIP = /^(SCRIPT|STYLE|NOSCRIPT|TEXTAREA|svg|SVG|CODE)$/;
  var ATTRS = ['placeholder', 'aria-label', 'alt', 'title'];
  function skipped(el) { return el && el.closest && el.closest('[data-no-i18n],[translate="no"]'); }
  function doText(n) {
    var p = n.parentElement;
    if (!p || SKIP.test(p.nodeName) || skipped(p)) return;
    var t = tr(n.nodeValue, p);
    if (t != null) {
      t = fullStop(n.nodeValue, t, p);
      var v = n.nodeValue;
      n.nodeValue = v.match(/^\s*/)[0] + t + v.match(/\s*$/)[0];
    }
  }
  function doAttrs(el) {
    if (skipped(el)) return;
    for (var i = 0; i < ATTRS.length; i++) {
      var a = ATTRS[i];
      if (el.hasAttribute(a)) { var t = tr(el.getAttribute(a), el); if (t != null) el.setAttribute(a, t); }
    }
  }
  function walk(node) {
    if (node.nodeType === 3) return doText(node);
    if (node.nodeType !== 1 || SKIP.test(node.nodeName)) return;
    doAttrs(node);
    var w = document.createTreeWalker(node, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        // text boxes: translate the hint (placeholder), never what was typed
        if (n.nodeType === 1 && n.nodeName === 'TEXTAREA') { doAttrs(n); return NodeFilter.FILTER_REJECT; }
        return n.nodeType === 1 && SKIP.test(n.nodeName) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
      }
    });
    var n;
    while ((n = w.nextNode())) { if (n.nodeType === 3) doText(n); else doAttrs(n); }
  }

  function setLang(next) {
    try { localStorage.setItem(KEY, next); } catch (e) {}
    location.reload();
  }

  // page titles are translated by the React app (resources/js/app.jsx)
  window.AQUA_TR = function (text) { return lang === 'km' ? tr(text) : null; };
  // the dashboard shows the current Khmer for a text, whatever language is chosen
  window.AQUA_KM_OF = function (text) { return text ? tr(text) : null; };
  // editable page text: { english: khmer } from the dashboard
  window.AQUA_ADD_KM = function (map) {
    for (var en in map) {
      if (!Object.prototype.hasOwnProperty.call(map, en)) continue;
      var k = en.replace(/\s+/g, ' ').trim();
      if (k && map[en]) EXTRA[k] = map[en];
    }
  };
  window.AQUA_RETRANSLATE = function () { if (lang === 'km' && document.body) walk(document.body); };

  function start() {
    // the EN / ខ្មែរ switch is handled by the React layout (site-layout.jsx)
    if (lang !== 'km') return;
    var t = tr(document.title); if (t) document.title = t;
    walk(document.body);
    root.classList.remove('km-pending');
    // translate whatever the booking, news and coach scripts add later
    new MutationObserver(function (list) {
      list.forEach(function (m) {
        if (m.type === 'childList') m.addedNodes.forEach(walk);
        else if (m.type === 'characterData') doText(m.target);
        else if (m.type === 'attributes') doAttrs(m.target);
      });
    }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
  setTimeout(function () { root.classList.remove('km-pending'); }, 2000); // never stay hidden
})();
