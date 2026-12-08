<?php

namespace Database\Seeders;

use App\Models\FrontendSetting;
use Illuminate\Database\Seeder;

/**
 * Frontend setting seeder — seeds baseline institutional, RBAC, or reference records.
 *
 * @author Renatus Bernardo
 */
class FrontendSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        FrontendSetting::setValue('footer.branding', [
            'about_text' => 'Maarifazone connects learners with expert instructors through engaging online and blended learning experiences.',
            'tagline' => 'Inspiring learning for every stage of life.',
            'copyright' => '© ' . date('Y') . ' Maarifazone. All rights reserved.',
        ]);

        FrontendSetting::setValue('footer.contact', [
            'email' => 'info@maarifa23.com',
            'phone' => '+255 700 000 000',
            'address' => 'Dar es Salaam, Tanzania',
            'hours' => 'Mon - Fri: 8:00am - 5:00pm EAT',
        ]);

        FrontendSetting::setValue('footer.social_links', [
            [
                'label' => 'Follow on Facebook',
                'url' => 'https://maarifa23.com',
                'icon' => 'fab fa-facebook-f',
            ],
            [
                'label' => 'Follow on Twitter',
                'url' => 'https://maarifa23.com',
                'icon' => 'fab fa-twitter',
            ],
            [
                'label' => 'Connect on LinkedIn',
                'url' => 'https://maarifa23.com',
                'icon' => 'fab fa-linkedin-in',
            ],
        ]);

        FrontendSetting::setValue('pages.faq.items', [
            [
                'question' => 'What courses do you offer?',
                'answer' => '<p>We provide a diverse catalog covering technology, design, business, and creative skills. Each course is curated and taught by experienced instructors.</p>',
            ],
            [
                'question' => 'Can I learn at my own pace?',
                'answer' => '<p>Yes. All on-demand courses are self-paced so you can study whenever it fits your schedule while keeping track of your progress.</p>',
            ],
            [
                'question' => 'Can I unlock individual course modules?',
                'answer' => '<p>Yes. Many courses let you either unlock individual modules or enroll in the complete course with instant lifetime access to all videos and learning materials.</p>',
            ],
            [
                'question' => 'How can I get support if I have questions?',
                'answer' => '<p>You can reach our support team anytime via email or live chat. Instructors and peers are also available in the course discussion boards.</p>',
            ],
        ]);

        FrontendSetting::setValue('pages.seo.meta', [
            'home' => [
                'title' => 'Maarifazone',
                'description' => 'Join Maarifazone to access premium online courses, expert instructors, and immersive learning experiences tailored to every stage of your education.',
            ],
            'courses' => [
                'title' => 'Browse Courses',
                'description' => 'Explore hundreds of curated courses covering technology, design, business, marketing, and more. Find the perfect program to grow your skills.',
            ],
            'faq' => [
                'title' => 'Frequently Asked Questions',
                'description' => 'Find answers to popular questions about Maarifazone courses, modular topic pricing, instructors, and support.',
            ],
            'about' => [
                'title' => 'About Maarifazone',
                'description' => 'Discover Maarifazone’s mission, values, and the people behind our platform committed to transforming education for everyone.',
            ],
            'instructors' => [
                'title' => 'Meet Our Instructors',
                'description' => 'Meet our expert instructors who bring real-world expertise and passion to every course. Find the perfect mentor for your learning journey.',
            ],
            'contact' => [
                'title' => 'Contact Us',
                'description' => 'Have questions? Contact our support team for assistance. We’re here to help you every step of the way.',
            ],
            'testimonials' => [
                'title' => 'Student Testimonials',
                'description' => 'Hear from learners who have transformed their skills through Maarifazone courses and mentorship.',
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'description' => 'Read our privacy policy to understand how we collect, use, and protect your personal information when you use Maarifazone.',
            ],
            'terms-and-conditions' => [
                'title' => 'Terms of Service',
                'description' => 'Review our terms of service to learn about your rights and responsibilities when using Maarifazone services.',
            ],
            'gdpr-compliance' => [
                'title' => 'GDPR Compliance',
                'description' => 'Learn about how Maarifazone complies with data protection regulations to protect your privacy and data security.',
            ],
        ]);

        FrontendSetting::setValue('pages.marquee.items', [
            [
                'image' => 'assets/front/img/home-1/icon1.png',
                'text' => '100% Online Digital Learning',
            ],
            [
                'image' => 'assets/front/img/home-1/icon1.png',
                'text' => 'Modular Pay-Per-Topic Courses',
            ],
            [
                'image' => 'assets/front/img/home-1/icon1.png',
                'text' => 'Video, Notes, PDF & Slides',
            ],
            [
                'image' => 'assets/front/img/home-1/icon1.png',
                'text' => 'Experienced Instructors',
            ],
            [
                'image' => 'assets/front/img/home-1/icon1.png',
                'text' => 'Instant Online & Lipa Namba Checkout',
            ],
        ]);

        FrontendSetting::setValue('pages.contact.hero', [
            'eyebrow' => 'Need Any Help?',
            'heading' => 'Get in touch with us',
            'description' => 'Our support team is here to help you choose the right course, solve account issues, and keep your learning on track. Reach out and we will get back to you within one business day.',
        ]);

        FrontendSetting::setValue('pages.contact.methods', [
            [
                'icon' => 'fa-light fa-phone',
                'label' => 'Call us anytime',
                'type' => 'phone',
                'value' => '+255 700 000 000',
            ],
            [
                'icon' => 'fa-light fa-envelope',
                'label' => 'Send us an email',
                'type' => 'email',
                'value' => 'info@maarifa23.com',
            ],
            [
                'icon' => 'fa-light fa-location-dot',
                'label' => 'Visit our office',
                'type' => 'address',
                'value' => 'Dar es Salaam, Tanzania',
            ],
            [
                'icon' => 'fa-light fa-clock',
                'label' => 'Support hours',
                'type' => 'hours',
                'value' => 'Mon - Fri: 8:00am - 5:00pm EAT',
            ],
        ]);

        FrontendSetting::setValue('pages.contact.form', [
            'heading' => 'Send us a message',
            'description' => 'Let us know how we can help. We usually respond within one business day.',
            'submit_label' => 'Send Message',
            'success_message' => 'Thank you for contacting Maarifazone. We will reach out shortly!',
            'subject_prefix' => '[Maarifazone Contact]',
        ]);

        FrontendSetting::setValue('pages.contact.map', [
            'embed_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126743.58638725086!2d39.182383!3d-6.792354!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x185c4bae169bd6f1%3A0x940f6b26a086a1dd!2sDar%20es%20Salaam%2C%20Tanzania!5e0!3m2!1sen!2stz!4v1700000000000!5m2!1sen!2stz',
            'caption' => 'Our headquarters is located in Dar es Salaam, Tanzania.',
        ]);

        FrontendSetting::setValue('pages.home.hero', [
            'preheading' => 'Learn without limits',
            'heading' => 'Skill up with courses designed by experts',
            'description' => 'Build a learning plan that fits your day-to-day life. Explore immersive classes, guided projects, and live sessions to keep your skills sharp.',
            'cta_label' => 'Explore Courses',
            'cta_url' => '/courses',
        ]);

        FrontendSetting::setValue('pages.home.testimonial', [
            'title' => 'Students Reviews',
            'subtitle' => 'What learners say about our platform',
            'cta_label' => 'All Testimonials',
            'cta_url' => '/testimonials',
        ]);

        FrontendSetting::setValue('pages.home.about', [
            'subheading' => 'About Us',
            'heading' => 'Transforming Learning Into Lasting Impact',
            'description' => 'We partner with expert instructors to create immersive learning pathways that deliver measurable results for students and teams around the globe.',
            'cta_label' => 'Explore More',
            'cta_url' => '/about',
            'author_name' => 'Ronald Richards',
            'author_title' => 'Co-Founder',
        ]);

        FrontendSetting::setValue('pages.home.discount', [
            'heading' => 'Act Fast: 50% Off for the First 50 Students!',
            'description' => 'The ability to learn at my own pace was a game-changer for me. The flexible schedule allowed me to balance my studies with work and personal life, making it possible.',
            'primary_label' => 'Become a Student',
            'primary_url' => '/register',
            'secondary_label' => 'Become a Teacher',
            'secondary_url' => '/become-instructor',
        ]);

        FrontendSetting::setValue('pages.home.features', [
            'title' => 'Why Choose Us',
            'subtitle' => 'Learning That Aligns With Your Personal Goals.',
            'description' => 'Unlock your full potential with education tailored to your personal aspirations. Learn, grow, and achieve success.',
            'highlight_count' => 92,
            'highlight_label' => 'Customizable Courses.',
            'items' => [
                [
                    'icon' => 'fa-solid fa-lightbulb',
                    'title' => 'Early Learning',
                    'description' => 'Engaging programs that nurture curiosity and confidence from the start.',
                ],
                [
                    'icon' => 'fa-solid fa-paintbrush',
                    'title' => 'Art & Creativity',
                    'description' => 'Hands-on workshops designed to inspire design thinking and innovation.',
                ],
                [
                    'icon' => 'fa-solid fa-brain',
                    'title' => 'Brain Training',
                    'description' => 'Structured lessons that strengthen problem solving and critical thinking.',
                ],
                [
                    'icon' => 'fa-solid fa-music',
                    'title' => 'Music Area',
                    'description' => 'Collaborative sessions that blend creativity with technical mastery.',
                ],
            ],
        ]);

        FrontendSetting::setValue('pages.home.cta', [
            'heading' => 'Join our newsletter, spam-free.',
            'description' => 'Get curated learning tips, course launches, and exclusive offers delivered to your inbox.',
            'placeholder' => 'Enter your email',
            'button_label' => 'Subscribe Now',
        ]);

        FrontendSetting::setValue('pages.about.hero', [
            'subheading' => 'About Us',
            'heading' => 'Transforming Learning Into Lasting Impact',
            'description' => 'Maarifazone is a learning platform built for growth. We pair committed instructors with curious learners, crafting programs that inspire action, unlock career opportunities, and deliver measurable outcomes.',
            'cta_label' => 'Explore Courses',
            'cta_url' => '/courses',
            'author_name' => 'Maarifazone Team',
            'author_title' => 'Committed to lifelong learning',
        ]);

        FrontendSetting::setValue('pages.about.features', [
            'title' => 'Why Choose Us',
            'subtitle' => 'Learning that aligns with your personal goals.',
            'description' => 'Unlock your full potential with education tailored to your aspirations. We help learners develop practical skills, stay ahead of industry trends, and build confidence.',
            'items' => [
                [
                    'icon' => 'fa-solid fa-check-circle',
                    'text' => 'Flexible classes that fit your schedule.',
                ],
                [
                    'icon' => 'fa-solid fa-globe',
                    'text' => 'Learn anywhere, across devices.',
                ],
                [
                    'icon' => 'fa-solid fa-headset',
                    'text' => 'Dedicated support & resources.',
                ],
            ],
        ]);

        FrontendSetting::setValue('pages.about.highlights', [
            'left' => [
                [
                    'icon' => 'fa-solid fa-graduation-cap',
                    'count' => '24/7',
                    'label' => 'Learning Resources',
                ],
                [
                    'icon' => 'fa-solid fa-people-group',
                    'count' => '100%',
                    'label' => 'Community Support',
                ],
            ],
            'right' => [
                [
                    'icon' => 'fa-solid fa-briefcase',
                    'count' => 0,
                    'label' => 'Career Pathways',
                ],
            ],
        ]);

        FrontendSetting::setValue('pages.about.cta', [
            'heading' => 'Start your learning journey today.',
            'description' => 'Find the perfect course, connect with expert instructors, and build the skills you need to grow.',
            'primary_label' => 'Browse Courses',
            'primary_url' => '/courses',
            'secondary_label' => 'Meet Our Teachers',
            'secondary_url' => '/instructors',
        ]);
    }
}
