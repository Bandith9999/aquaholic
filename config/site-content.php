<?php

/*
|--------------------------------------------------------------------------
| Editable website content
|--------------------------------------------------------------------------
| Every page an admin can edit under Dashboard → Website pages, with its
| sections and fields. The defaults are the original website text: the site
| shows them until an admin saves a change.
|
| Field types:
|   text / textarea   English + Khmer text
|   lines             English + Khmer, one list item per line
|   plain / url       one value, not translated (a username, a link)
|   image             one picture (upload, or the default)
|   images            several pictures in order (e.g. the home slideshow)
|   list              repeatable items, each with its own fields
*/

$text = fn (string $label, string $default = '') => ['type' => 'text', 'label' => $label, 'default' => $default];
$area = fn (string $label, string $default = '') => ['type' => 'textarea', 'label' => $label, 'default' => $default];
$lines = fn (string $label, array $default = []) => ['type' => 'lines', 'label' => $label, 'default' => implode("\n", $default)];
$image = fn (string $label, string $default = '') => ['type' => 'image', 'label' => $label, 'default' => $default];
$photo = fn (string $id, int $width = 1000, int $quality = 85) => 'https://images.unsplash.com/photo-'.$id.'?auto=format&fit=crop&w='.$width.'&q='.$quality;

$hero = fn (string $title, string $intro) => [
    'label' => 'Top of the page',
    'fields' => ['title' => $text('Heading', $title), 'text' => $area('Text under the heading', $intro)],
];
$banner = fn (string $eyebrow, string $title, string $button, string $intro = '') => [
    'label' => 'Banner at the bottom',
    'fields' => [
        'eyebrow' => $text('Small label', $eyebrow),
        'title' => $text('Heading', $title),
        'text' => $text('Text (optional)', $intro),
        'button' => $text('Button', $button),
        'telegram_button' => $text('Telegram button', 'Message on Telegram'),
    ],
];

return [
    'site' => [
        'label' => 'Header & footer',
        'description' => 'Contact details, social links and footer text used on every page.',
        'sections' => [
            'contact' => [
                'label' => 'Contact details',
                'fields' => [
                    'location' => $text('Location', 'Phnom Penh, Cambodia'),
                ],
            ],
            'social' => [
                'label' => 'Social media links',
                'hint' => 'These links are used for every social icon and button on the website. Leave one empty to hide it.',
                'fields' => [
                    'facebook' => ['type' => 'url', 'label' => 'Facebook page link', 'default' => ''],
                    'instagram' => ['type' => 'url', 'label' => 'Instagram link', 'default' => ''],
                    'tiktok' => ['type' => 'url', 'label' => 'TikTok link', 'default' => ''],
                    'telegram' => ['type' => 'url', 'label' => 'Telegram link', 'default' => 'https://t.me/aquaholicswimclub'],
                ],
            ],
            'footer' => [
                'label' => 'Footer',
                'fields' => [
                    'tagline' => $text('Line under the logo', 'More than swimming. A life skill.'),
                    'slogan' => $text('Line at the very bottom', 'Swimming confidence starts here.'),
                ],
            ],
        ],
    ],

    'home' => [
        'label' => 'Home',
        'sections' => [
            'hero' => [
                'label' => 'Slideshow and heading',
                'fields' => [
                    'slides' => ['type' => 'images', 'label' => 'Slideshow pictures', 'default' => [
                        $photo('1530549387789-4c1017266635', 1800, 80), $photo('1560090995-01632a28895b', 1800, 80), $photo('1519315901367-f34ff9154487', 1800, 80),
                    ]],
                    'title' => $text('Heading', 'More than swimming.'),
                    'highlight' => $text('Highlighted end of the heading', 'A life skill.'),
                    'text' => $text('Text under the heading', 'Build confidence, strong skills and lifelong water safety.'),
                    'button' => $text('Main button', 'Book a lesson'),
                    'second_button' => $text('Second button', 'Explore lessons'),
                ],
            ],
            'facts' => [
                'label' => 'Facts strip',
                'fields' => [
                    'items' => ['type' => 'list', 'label' => 'Facts', 'item' => 'fact', 'fields' => [
                        'title' => $text('Fact'), 'text' => $text('Small text'),
                    ], 'default' => [
                        ['title' => 'All ages', 'text' => 'Children & adults'],
                        ['title' => '1:1 – 1:5', 'text' => 'Coach-to-swimmer ratios'],
                        ['title' => '30–60 min', 'text' => 'Session lengths'],
                        ['title' => 'Water safety', 'text' => 'Built into learning'],
                    ]],
                ],
            ],
            'why' => [
                'label' => 'Why Aquaholic',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Why Aquaholic'),
                    'title' => $text('Heading', 'A thoughtful approach to learning.'),
                    'text' => $text('Text', 'Support from the first enquiry to every new skill.'),
                    'button' => $text('Button', 'See our programmes'),
                    'items' => ['type' => 'list', 'label' => 'Reasons', 'item' => 'reason', 'fields' => [
                        'title' => $text('Title'), 'text' => $text('Text'),
                    ], 'default' => [
                        ['title' => 'Confidence first', 'text' => 'Comfort in the water comes first.'],
                        ['title' => 'Progress with purpose', 'text' => 'Clear goals at the right pace.'],
                        ['title' => 'Safety matters', 'text' => 'Water-safety awareness is part of learning.'],
                    ]],
                ],
            ],
            'welcome' => [
                'label' => 'Swimming skills for real life',
                'fields' => [
                    'image' => $image('Picture', $photo('1576013551627-0cc20b96c2a7', 1100)),
                    'badge_title' => $text('Badge on the picture: title', 'Learn at your own pace'),
                    'badge_text' => $text('Badge on the picture: text', 'Every swimmer starts somewhere.'),
                    'title' => $text('Heading', 'Swimming skills for'),
                    'highlight' => $text('Highlighted end of the heading', 'real life.'),
                    'text' => $area('Text', 'Swimming is more than a sport. It is a life skill. We help swimmers of every age build confidence, technique and water safety.'),
                    'points' => $lines('Points', ['Lessons for children and adults', 'Private and small-group options', 'Focus on confidence, skills and water safety']),
                ],
            ],
            'news' => [
                'label' => 'Club news heading',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Club news'),
                    'title' => $text('Heading', "What's new at Aquaholic."),
                    'text' => $text('Text', 'Announcements, updates and tips.'),
                    'button' => $text('Button', 'View all news'),
                ],
            ],
            'banner' => $banner('Ready to begin?', "Let's find the right lesson for you.", 'Make an enquiry', 'Tell us about the swimmer and their goals.'),
        ],
    ],

    'about' => [
        'label' => 'About',
        'sections' => [
            'hero' => $hero('A swim club built around confidence.', 'Swimming is a skill worth learning at every age.'),
            'story' => [
                'label' => 'Our story',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Our story'),
                    'title' => $text('Heading', 'More than a lesson.'),
                    'highlight' => $text('Second line of the heading', 'A positive learning experience.'),
                    'text' => $area('Text', 'A team-based club that makes lessons easier to access, from first water confidence to stronger technique.'),
                    'points' => $lines('Points', ['Thoughtful instruction', 'Steady progress', 'Safety around water']),
                    'button' => $text('Button', 'Explore lessons'),
                    'link' => $text('Link next to the button', 'See our programmes'),
                    'image' => $image('Picture', $photo('1500375592092-40eb2168fd21', 1100)),
                    'badge_title' => $text('Badge on the picture: title', 'Based in Phnom Penh'),
                    'badge_text' => $text('Badge on the picture: text', 'A growing team of coaches'),
                ],
            ],
            'mission' => [
                'label' => 'Our mission',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Our mission'),
                    'title' => $text('Heading', 'Help more people feel at home in the water.'),
                    'points' => $lines('Mission points', ['Build confidence', 'Develop ability', 'Promote awareness']),
                ],
            ],
            'banner' => $banner('Meet the team', 'Get to know the people behind Aquaholic.', 'Meet our coaches'),
        ],
    ],

    'programmes' => [
        'label' => 'Our programmes',
        'sections' => [
            'hero' => $hero('Our Swimming Programmes', 'We offer different swimming programmes to support swimmers at every age and ability level. Whether you are entering the water for the first time, learning to swim independently, improving your technique or developing essential water safety skills, we have a programme to support your goals.'),
            'programmes' => [
                'label' => 'Programmes',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Our programmes'),
                    'title' => $text('Heading', 'A programme for every stage.'),
                    'items' => ['type' => 'list', 'label' => 'Programmes', 'item' => 'programme', 'fields' => [
                        'title' => $text('Name'),
                        'audience' => $text('Who it is for'),
                        'text' => $area('Description'),
                        'label' => $text('Line before the list'),
                        'points' => $lines('What swimmers learn'),
                        'goal' => $area('Goal'),
                    ], 'default' => [
                        [
                            'title' => 'Water Confidence',
                            'audience' => 'For young and first-time beginner swimmers',
                            'text' => 'Designed especially for young children who are new to the water. These lessons help little swimmers feel comfortable, safe and confident while exploring the pool through fun and engaging activities.',
                            'label' => 'Swimmers are introduced to basic water familiarisation skills, including:',
                            'points' => "Getting comfortable in the water\nBlowing bubbles and putting their face in the water\nBasic floating and water movement\nDeveloping trust and confidence in the pool",
                            'goal' => 'To help young swimmers become comfortable, confident and ready to begin learning basic swimming skills.',
                        ],
                        [
                            'title' => 'Swimming Foundations',
                            'audience' => 'For all ages | Children, teenagers and adults',
                            'text' => 'Designed for anyone who wants to learn how to swim, regardless of age or previous experience. These lessons focus on building essential swimming skills so swimmers can become independent and feel comfortable swimming on their own.',
                            'label' => 'Lessons may include:',
                            'points' => "Water confidence and breathing techniques\nFloating and body positioning\nKicking and basic arm movements\nBasic swimming strokes\nSwimming independently and safely",
                            'goal' => 'To help swimmers develop the skills and confidence to swim independently and enjoy swimming as a hobby, recreational activity or form of exercise.',
                        ],
                        [
                            'title' => 'Stroke Development',
                            'audience' => 'For swimmers ready to improve their technique and progress towards competition',
                            'text' => 'Designed for swimmers who already have basic swimming skills and want to improve their performance. These lessons focus on refining swimming strokes, developing efficiency and building the skills needed for competitive swimming.',
                            'label' => 'Training may include:',
                            'points' => "Improving freestyle, backstroke, breaststroke and butterfly\nStroke technique and efficiency\nStarts, turns and finishes\nEndurance and speed development\nTraining structure and preparation for competition",
                            'goal' => 'To help swimmers improve their technique, build performance and progress towards competitive swimming.',
                        ],
                        [
                            'title' => 'Water Safety',
                            'audience' => 'For all ages | Children, teenagers and adults',
                            'text' => 'Designed for anyone who wants to develop essential water safety knowledge and practical skills. These lessons focus on understanding potential risks around water, learning how to protect yourself and knowing how to respond when someone else is in danger.',
                            'label' => 'Lessons may include:',
                            'points' => "Understanding water hazards and recognising dangerous situations\nSafe entry and exit from the water\nBasic self-rescue and survival skills\nFloating and conserving energy in the water\nUnderstanding how to seek help and assist someone in difficulty without putting yourself at risk\nBasic water emergency awareness and response",
                            'goal' => 'To help swimmers become more aware of water-related risks, protect themselves and understand how to respond safely when others are in danger.',
                        ],
                    ]],
                ],
            ],
            'formats' => [
                'label' => 'Lesson formats',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Lesson formats'),
                    'title' => $text('Heading', 'Learn your way.'),
                    'text' => $text('Text', 'Choose how you would like to learn.'),
                    'items' => ['type' => 'list', 'label' => 'Formats', 'item' => 'format', 'fields' => [
                        'image' => $image('Picture'),
                        'tag' => $text('Label on the picture'),
                        'title' => $text('Name'),
                        'text' => $text('Description'),
                        'points' => $lines('Points'),
                    ], 'default' => [
                        ['image' => $photo('1530549387789-4c1017266635', 900, 80), 'tag' => '1 swimmer', 'title' => 'Private lessons', 'text' => 'One-to-one coaching shaped around the swimmer.', 'points' => "Personal focus\nBeginners and improvers\n30, 45 or 60 minutes"],
                        ['image' => $photo('1560090995-01632a28895b', 900, 80), 'tag' => '2 swimmers', 'title' => 'Sibling lessons', 'text' => 'Two swimmers of a similar level learn together.', 'points' => "Shared lesson\nSmall, focused setting\n30, 45 or 60 minutes"],
                        ['image' => $photo('1519315901367-f34ff9154487', 900, 80), 'tag' => 'Small groups', 'title' => 'Group lessons', 'text' => 'Learn in a small group matched by ability.', 'points' => "Groups of 3 or 5\nEncouraging setting\nSubject to availability"],
                    ]],
                ],
            ],
            'lengths' => [
                'label' => 'Session lengths',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Session lengths'),
                    'title' => $text('Heading', 'Choose the time that works best.'),
                    'text' => $text('Text', 'Pick by age, stamina and goals.'),
                    'points' => $lines('Points', ['Short: 30 minutes', 'Standard: 45 minutes', 'Full: 60 minutes']),
                    'note' => $text('Line after the list', "Not sure? We'll help you choose."),
                    'button' => $text('Button', 'View lesson prices'),
                    'image' => $image('Picture', $photo('1576013551627-0cc20b96c2a7')),
                ],
            ],
            'safety' => [
                'label' => 'Water safety',
                'fields' => [
                    'eyebrow' => $text('Small label', 'Water safety'),
                    'title' => $text('Heading', 'Knowing how to swim does not remove every risk.'),
                    'text' => $text('Text', 'Lessons build skills, but never replace supervision or safe choices.'),
                    'tips' => $lines('Safety tips', ['Always watch children in and around water.', 'Follow pool rules and lifeguards.', 'Swim in safe areas, never alone.', 'Never rely on swimming ability alone.']),
                    'note' => $text('Line after the tips', "Water safety is everyone's responsibility."),
                    'image' => $image('Picture', $photo('1500375592092-40eb2168fd21')),
                ],
            ],
            'banner' => $banner("Let's talk", 'Find the right programme for your swimmer.', 'Make an enquiry'),
        ],
    ],

    'coaches' => [
        'label' => 'Coaches',
        'description' => 'The coach profiles themselves are edited under Coaches.',
        'sections' => [
            'hero' => $hero('A team behind every swimmer.', 'Meet the coaches of Aquaholic.'),
            'banner' => $banner('Work with our team', "We'll help you find the right coach.", 'Contact Aquaholic'),
        ],
    ],

    'pricing' => [
        'label' => 'Pricing',
        'description' => 'The prices themselves are edited under Lessons & prices.',
        'sections' => [
            'hero' => $hero('Clear options for your swimming goals.', 'Pick a session length and group size. Prices in US dollars.'),
            'prices' => [
                'label' => 'Price table',
                'fields' => [
                    'title' => $text('Heading', 'Lesson prices'),
                    'text' => $text('Text under the heading', 'Per swimmer, in US dollars.'),
                    'package_note' => $text('Note shown with package prices', 'Packages are valid for three months.'),
                    'note' => $text('Note under the prices', 'Coach, pool and group are confirmed before you buy. Venue fees may vary.'),
                ],
            ],
            'banner' => $banner('Need help choosing?', 'Ask us which option suits your swimmer.', 'Ask about pricing'),
        ],
    ],

    'news' => [
        'label' => 'News',
        'description' => 'The news posts themselves are edited under News.',
        'sections' => [
            'hero' => $hero("Aquaholic's News", 'Announcements, club updates and helpful tips for swimmers and families.'),
            'banner' => $banner('Ready to begin?', "Let's find the right lesson for you.", 'Make an enquiry', 'Tell us about the swimmer and their goals.'),
        ],
    ],

    'contact' => [
        'label' => 'Contact',
        'sections' => [
            'hero' => $hero('Tell us about your swimmer.', "Share a few details and we'll suggest a lesson."),
            'side' => [
                'label' => 'Next to the form',
                'fields' => [
                    'eyebrow' => $text('Small label', "Let's connect"),
                    'title' => $text('Heading', "We'd love to hear from you."),
                    'steps_title' => $text('Steps heading', 'How it works'),
                    'steps' => $lines('Steps', ['Send your details', 'Get a lesson suggestion', 'Confirm venue and time']),
                    'form_title' => $text('Form heading', 'Lesson enquiry'),
                ],
            ],
        ],
    ],

    'book' => [
        'label' => 'Book a lesson',
        'sections' => [
            'hero' => $hero('Book a lesson.', 'Pick a time and coach, then send your request.'),
        ],
    ],
];
