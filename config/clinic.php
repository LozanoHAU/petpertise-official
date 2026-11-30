<?php

/*
 * Clinic settings used by the booking page, emails and reminders.
 * Change hours, phone number and services here. No code changes needed.
 * Set APP_TIMEZONE=Asia/Manila in .env so "past slot" and reminder logic use Manila time.
 */
return [
    'name' => 'Mabalacat Pet Clinic',
    'address' => 'PELCO Mabalacat, beside Puregold Mabalacat, MacArthur Highway, Mabalacat, Pampanga',
    'phone' => '(0919) 256-1124',
    'phone_link' => '+639192561124',
    'hours_label' => 'Monday to Saturday: 8:00 AM – 5:00 PM',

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
