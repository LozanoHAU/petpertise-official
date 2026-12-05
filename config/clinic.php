<?php

/*
 * EVERYTHING THAT BELONGS TO ONE CLINIC LIVES IN THIS FILE.
 *
 * To set the system up for a different clinic:
 *   1. Edit the values below (name, logo text, address, map pin, phone, socials, colours, page text, services).
 *   2. Replace the pictures in public/images/clinic/ (same file names, or change the paths below).
 *   3. Run `php artisan config:clear`.
 * No other code changes are needed. "Petpertise" is the product name and only shows as "Powered by Petpertise".
 *
 * Opening hours shown on the site come from the database (Staff > Profile > Slot settings), so they
 * always match the booking calendar. The 'open_days' / 'opens' / 'closes' values further down are only
 * the starting default before staff save their own hours.
 * Set APP_TIMEZONE in .env (e.g. Asia/Manila) so "past slot" and reminder logic use the clinic's local time.
 */
return [
    // ---------------------------------------------------------------- Identity
    'name' => 'Mabalacat Pet Clinic',          // full name: page titles, emails, headings
    'short_name' => 'Mabalacat Pet Clinic',    // starts every SMS ("<short_name>: your booking..."), keep it short
    'city' => 'Mabalacat',                     // used in phrases like "right in the heart of Mabalacat"
    'lead_vet' => 'Dr. Vet',                   // head veterinarian, shown on the home page

    // Logo shown in the top bar: an image (the mark) plus two lines of text beside it.
    'logo' => 'images/clinic/logo-mark.png',
    'logo_title' => 'Mabalacat',
    'logo_subtitle' => 'Pet Clinic',

    // Brand colours (any CSS colour). primary = blue sections and links, accent = red buttons and highlights.
    'colors' => [
        'primary' => '#2581cb',
        'accent' => '#ff2525',
    ],

    // ---------------------------------------------------------------- Location
    'address' => 'PELCO Mabalacat, beside Puregold Mabalacat, MacArthur Highway, Mabalacat, Pampanga',
    'address_short' => 'MacArthur Hwy, Mabalacat City, Pampanga',
    // Where the map pin and "Get Directions" point.
    // 'query' = the clinic's name exactly as it is listed on Google Maps, plus the town. Google then pins its own
    //           listing for the clinic, so directions end at the right door. Set it to null to use lat/lng instead.
    // 'lat' / 'lng' = fallback pin (decimal degrees; right-click the clinic in Google Maps to copy them).
    'map' => [
        'query' => 'Mabalacat Pet Clinic, Mabalacat, Pampanga',
        'lat' => 15.2189594,   // Google's listing for Mabalacat Pet Clinic (MacArthur Hwy, Cherry Street side)
        'lng' => 120.5758626,
        'zoom' => 18,
    ],

    // ---------------------------------------------------------------- Contact
    'phone' => '(0919) 256-1124',
    'phone_link' => '+639192561124',
    'facebook' => 'https://www.facebook.com/petclinic07',
    'facebook_label' => 'facebook.com/petclinic07',
    'messenger' => 'https://m.me/petclinic07',  // "Send us a Message" button. null hides it.
    // Footer "Social Connections". Only the ones listed here are shown, e.g. 'Instagram' => 'https://instagram.com/...'.
    'socials' => [
        'Facebook' => 'https://www.facebook.com/petclinic07',
    ],

    // ---------------------------------------------------------------- Home page text and pictures
    'home' => [
        'tagline' => 'Loving care your pets deserve, right in the heart of Mabalacat!',
        'hero_title' => 'Here At Mabalacat Pet Veterinary Clinic',
        'hero_image' => 'images/clinic/hero-pets.png',

        'highlights' => [
            ['title' => 'Led by Dr. Vet,', 'text' => 'delivering compassionate, personalized treatment tailored to your pet\'s exact needs.', 'image' => 'images/clinic/highlight-1.jpg'],
            ['title' => 'Everything under one roof', 'text' => '— from consultations and vaccinations to grooming and surgical care.', 'image' => 'images/clinic/highlight-2.jpg'],
            ['title' => 'Convenient access', 'text' => 'to care whenever your pet needs immediate attention or routine check-ups.', 'image' => 'images/clinic/highlight-3.jpg'],
        ],

        'story_title' => 'You Can Count On US',
        'story' => [
            'At Mabalacat Pet Clinic, your pet\'s health and happiness are our top priorities. Led by our attentive team, we offer gentle, professional care in a warm and friendly environment. Whether it\'s a routine physical exam, protective immunization, or an urgent medical concern, we are here to support your pet every step of the way.',
            'Mabalacat Pet Clinic incorporates top-tier veterinary technologies with a seasoned professional to handle everything from routine check-ups to surgical needs.',
        ],
        'storefront_image' => 'images/clinic/storefront.jpg',
        'storefront_title' => 'Visit Our Clinic',
        'storefront_text' => 'Stop by today to meet our caring team and ensure your furry companion receives the best possible care.',

        'offers' => [
            ['title' => 'Comprehensive Health Consultations', 'text' => 'Thorough physical assessments to catch ailments early—treating skin issues, viral infections, ear mites, parvovirus, and injuries'],
            ['title' => 'Vital Vaccinations & Deworming', 'text' => 'Protect your furry companions against severe diseases with safe, routine immunization and parasite control.'],
            ['title' => 'Pampering Pet Grooming', 'text' => 'Keep your pet fresh and healthy with expert baths, hair trims, and nail clipping'],
            ['title' => 'Professional Veterinary Surgery', 'text' => 'Dependable surgical procedures performed with precision, care, and a gentle touch'],
        ],
        'beyond' => [
            'title' => 'Need Laboratory Tests or Specialty Medications? We\'ve Got You Covered!',
            'text' => 'Your pet\'s health journey doesn\'t stop here! Whenever your pet needs advanced diagnostic imaging, full lab panels, or hard-to-find maintenance medicine, we guide you every step of the way.',
            'points' => ['Seamless Diagnostic Network', 'Hassle-Free Prescriptions', 'Continuity of Care'],
            'note' => '* Our priority is getting your pet the exact care they need as efficiently as possible',
        ],
    ],

    // Footer text under "At <clinic name>,"
    'footer_blurb' => 'From routine wellness checkups, vaccinations, and professional grooming to advanced laboratory diagnostics and veterinary surgical procedures, our experienced team is committed to keeping your furry family members healthy and happy!',

    // ISO weekdays: 1 = Monday ... 7 = Sunday
    'open_days' => [1, 2, 3, 4, 5, 6],
    'opens' => '08:00',
    'closes' => '17:00',
    'breaks' => [['12:00', '13:00']], // no slots start inside these windows
    'slot_minutes' => 30,
    'booking_window_weeks' => 8,       // how far ahead owners can book
    'closed_dates' => [],              // holidays, e.g. '2026-12-25'
    'cancellation_hours' => 24,

    'symptoms' => [
        'Lethargy / low energy',
        'Loss of appetite',
        'Vomiting',
        'Diarrhea',
        'Coughing or sneezing',
        'Skin itching or hair loss',
        'Eye or ear discharge',
        'Limping',
        'Increased thirst or urination',
        'Wounds or swelling',
    ],

    /*
     * Services owners can book. Key = URL slug (/book/{slug}).
     * 'category' must match a category title on the Services page.
     * Everything except the Wellness Exam is placeholder wording. Edit freely.
     * Each booking reserves ONE time slot (the arrival time); 'duration' is only shown to the owner.
     */
    'services' => [
        'comprehensive-wellness-exam' => [
            'title' => 'Comprehensive Wellness Exam',
            'category' => 'Consultations & Treatments',
            'duration' => '30 Minutes',
            'description' => 'Our gold-standard clinical check-up involves a meticulous nose-to-tail physiological examination of your companion animal. Our experienced veterinarians will review key markers of physical health and discuss your pet\'s routine behavior, vaccinations, customized nutrition plans, and optimal parasite prevention protocols while addressing any unique concerns you may have.',
            'includes' => [
                'Complete nose-to-tail physical evaluation of major organ systems',
                'Precise weight and current body-condition review',
                'Full vaccination status assessment and scheduling',
                'Tailored parasite-prevention and screening guidance',
                'Customized nutrition, activity level, and lifestyle recommendations',
                'Personalized longitudinal pet wellness and care plan',
            ],
            'note' => 'Exam fees vary based on your companion\'s breed, age, clinical history, and any necessary diagnostics. A tailored treatment quote is provided at the time of visit prior to diagnostic steps.',
            'about' => 'The comprehensive wellness exam is the cornerstone of proactive healthcare. During the 30-minute block, our medical team conducts a systematic clinical screening. It provides an essential baseline for tracking changes in your companion\'s health profile over time, preventing minor symptoms from developing into costly chronic problems.',
            'prepare' => [
                'Bring previous vaccination records and physical booklets',
                'Have a complete list of current medications and food brand names',
                'Note down any recent changes in appetite, activity, or sleep',
                'Arrive 10 minutes early to allow comfortable weighing and transition',
            ],
        ],
        'sick-pet-consultation' => [
            'title' => 'Sick Pet Consultation',
            'category' => 'Consultations & Treatments',
            'duration' => '30 Minutes',
            'description' => 'A focused consultation for pets showing signs of illness such as lethargy, appetite loss, skin itching, digestive issues, or discharge. Our veterinarians will examine your pet, discuss the likely causes, and start a treatment plan.',
            'includes' => [
                'Focused physical examination based on your pet\'s symptoms',
                'Review of recent changes in diet, behavior, and environment',
                'On-site treatment protocols where applicable',
                'Referral to partner labs or imaging centers if deeper testing is needed',
                'Clear written prescription and home-care instructions',
            ],
            'note' => 'Consultation and treatment fees depend on your pet\'s condition and any diagnostics required. A quote is provided at the time of visit.',
            'about' => 'This visit is for non-emergency illness. Fill in the symptom checklist when booking so the veterinarian can prepare before you arrive.',
            'prepare' => [
                'Note when the symptoms started and how often they happen',
                'Bring a sample or photo of anything unusual (stool, discharge, skin)',
                'Bring a list of current medications and food brands',
                'Arrive 10 minutes early',
            ],
        ],
        'vaccination' => [
            'title' => 'Vaccination',
            'category' => 'Preventative & Immunization Care',
            'duration' => '30 Minutes',
            'description' => 'Core and optional vaccines scheduled around your pet\'s age and lifestyle. Every visit includes a quick health check before the vaccine and an updated vaccination card afterward.',
            'includes' => [
                'Pre-vaccination health check',
                'Core and optional vaccines based on age and lifestyle',
                'Official pet vaccination card issued after the visit',
                'Next-due-date scheduling and reminders',
            ],
            'note' => 'Vaccine prices depend on the vaccine type and your pet\'s weight. A quote is provided at the time of visit.',
            'about' => 'Vaccination protects your pet from serious, preventable diseases. Staff record each vaccine in your pet\'s record so due dates are tracked for you.',
            'prepare' => [
                'Bring your pet\'s vaccination card or booklet',
                'Make sure your pet is healthy on the day of the visit',
                'Avoid grooming right before; wait about 3 days after vaccination',
                'Arrive 10 minutes early',
            ],
        ],
        'deworming-parasite-prevention' => [
            'title' => 'Deworming & Parasite Prevention',
            'category' => 'Preventative & Immunization Care',
            'duration' => '30 Minutes',
            'description' => 'Routine deworming and protection against fleas, ticks, and heartworm, matched to your pet\'s age, weight, and lifestyle.',
            'includes' => [
                'Weight check to set the correct dose',
                'Routine deworming',
                'Flea, tick, and heartworm prevention guidance',
                'Updated parasite-prevention schedule',
            ],
            'note' => 'Prices depend on your pet\'s weight and the products used.',
            'about' => 'Regular parasite prevention keeps your pet comfortable and protects your household.',
            'prepare' => [
                'Bring the date and product of the last deworming, if known',
                'Note any scratching, scooting, or visible parasites',
                'Arrive 10 minutes early',
            ],
        ],
        'surgery-consultation' => [
            'title' => 'Surgery Consultation & Pre-op Assessment',
            'category' => 'Veterinary Surgery',
            'duration' => '30 Minutes',
            'description' => 'Meet our veterinarians to discuss spay, neuter, or soft-tissue surgery, and get a pre-operative assessment. The surgery date is arranged with the clinic during or after this visit.',
            'includes' => [
                'Pre-operative physical assessment',
                'Discussion of the procedure, risks, and recovery',
                'Fasting and preparation instructions',
                'Post-operative care guidance',
            ],
            'note' => 'Surgery fees depend on the procedure, your pet\'s size, and any pre-operative tests. A quote is provided at the time of visit.',
            'about' => 'This booking is for the consultation only. The surgery itself is scheduled with the clinic afterward.',
            'prepare' => [
                'Bring your pet\'s vaccination records',
                'Tell us about any past surgeries, allergies, or medications',
                'Arrive 10 minutes early',
            ],
        ],
        'grooming-drop-off' => [
            'title' => 'Professional Pet Grooming',
            'category' => 'Professional Pet Grooming',
            'duration' => 'Drop-off time',
            'description' => 'Refreshing baths, breed-appropriate hair trims, nail clipping, and gentle ear cleaning. Your booked slot is your drop-off time; staff will tell you when to pick up.',
            'includes' => [
                'Bath and blow-dry',
                'Breed-appropriate hair trim',
                'Nail clipping',
                'Gentle ear cleaning',
            ],
            'note' => 'Grooming prices depend on your pet\'s size, coat, and condition. A quote is provided at drop-off.',
            'about' => 'Best scheduled before vaccination, or about 3 days after. Your booked slot is the drop-off time.',
            'prepare' => [
                'Let your pet relieve itself before the visit',
                'Tell staff about skin sensitivities or behavior concerns',
                'Arrive 10 minutes early',
            ],
        ],
    ],

    /*
     * Services staff can tick when recording a service transaction (Staff > Service Transactions).
     * PLACEHOLDER LIST: replace with the clinic's real services and prices.
     * 'price' is only the starting value shown when the service is ticked (null = staff type it).
     * Staff can change the price on every transaction, and a saved transaction keeps its own price,
     * so editing this list never changes old records. Staff can also add an "other service" line.
     */
    'price_list' => [
        ['name' => 'Consultation', 'price' => null],
        ['name' => 'Treatment', 'price' => null],
        ['name' => 'Vaccination', 'price' => null],
        ['name' => 'Deworming', 'price' => null],
        ['name' => 'Flea & tick treatment', 'price' => null],
        ['name' => 'Grooming: Bathing', 'price' => null],
        ['name' => 'Grooming: Hair trimming', 'price' => null],
        ['name' => 'Grooming: Nail trimming', 'price' => null],
        ['name' => 'Grooming: Ear cleaning', 'price' => null],
        ['name' => 'Surgery', 'price' => null],
    ],
];
