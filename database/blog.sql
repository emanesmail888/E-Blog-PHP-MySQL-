-- =====================================================================



CREATE DATABASE IF NOT EXISTS `blog`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `blog`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `login_attempts`, `subscribers`, `messages`, `bookmarks`,
                     `ratings`, `comments`, `post_tags`, `tags`, `posts`,
                     `categories`, `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users: readers, authors and administrators (role column)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(100) NOT NULL,
    `email`         VARCHAR(190) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('user','admin') NOT NULL DEFAULT 'user',
    `gender`        ENUM('male','female') NULL,
    `bio`           VARCHAR(500) NULL,
    `avatar`        VARCHAR(100) NULL,
    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: names stored in Arabic and English
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug`       VARCHAR(120) NOT NULL,
    `name_ar`    VARCHAR(100) NOT NULL,
    `name_en`    VARCHAR(100) NOT NULL,
    `color`      CHAR(7) NOT NULL DEFAULT '#C2410C',
    `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- posts: every text field has an _ar and an _en version
-- ---------------------------------------------------------------------
CREATE TABLE `posts` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED NOT NULL,
    `category_id`  INT UNSIGNED NOT NULL,
    `slug`         VARCHAR(160) NOT NULL,
    `title_ar`     VARCHAR(200) NOT NULL DEFAULT '',
    `title_en`     VARCHAR(200) NOT NULL DEFAULT '',
    `excerpt_ar`   VARCHAR(400) NOT NULL DEFAULT '',
    `excerpt_en`   VARCHAR(400) NOT NULL DEFAULT '',
    `body_ar`      MEDIUMTEXT NULL,
    `body_en`      MEDIUMTEXT NULL,
    `image`        VARCHAR(100) NULL,
    `status`       ENUM('draft','published') NOT NULL DEFAULT 'published',
    `is_featured`  TINYINT(1) NOT NULL DEFAULT 0,
    `views`        INT UNSIGNED NOT NULL DEFAULT 0,
    `published_at` DATETIME NULL,
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `posts_slug_unique` (`slug`),
    KEY `posts_listing_index` (`status`, `published_at`),
    KEY `posts_category_index` (`category_id`),
    KEY `posts_user_index` (`user_id`),
    CONSTRAINT `posts_user_fk` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `posts_category_fk` FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- tags (many-to-many with posts)
-- ---------------------------------------------------------------------
CREATE TABLE `tags` (
    `id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL,
    `slug` VARCHAR(120) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `tags_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `post_tags` (
    `post_id` INT UNSIGNED NOT NULL,
    `tag_id`  INT UNSIGNED NOT NULL,
    PRIMARY KEY (`post_id`, `tag_id`),
    KEY `post_tags_tag_index` (`tag_id`),
    CONSTRAINT `post_tags_post_fk` FOREIGN KEY (`post_id`)
        REFERENCES `posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `post_tags_tag_fk` FOREIGN KEY (`tag_id`)
        REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- comments
-- ---------------------------------------------------------------------
CREATE TABLE `comments` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id`    INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `body`       TEXT NOT NULL,
    `status`     ENUM('pending','approved') NOT NULL DEFAULT 'approved',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `comments_post_index` (`post_id`, `status`, `created_at`),
    CONSTRAINT `comments_post_fk` FOREIGN KEY (`post_id`)
        REFERENCES `posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `comments_user_fk` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ratings: one 1–5 star rating per user per post
-- ---------------------------------------------------------------------
CREATE TABLE `ratings` (
    `post_id`    INT UNSIGNED NOT NULL,
    `user_id`    INT UNSIGNED NOT NULL,
    `rating`     TINYINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`post_id`, `user_id`),
    CONSTRAINT `ratings_post_fk` FOREIGN KEY (`post_id`)
        REFERENCES `posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `ratings_user_fk` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- bookmarks: posts a reader saved for later
-- ---------------------------------------------------------------------
CREATE TABLE `bookmarks` (
    `user_id`    INT UNSIGNED NOT NULL,
    `post_id`    INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `post_id`),
    CONSTRAINT `bookmarks_user_fk` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `bookmarks_post_fk` FOREIGN KEY (`post_id`)
        REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- messages: contact-form submissions
-- ---------------------------------------------------------------------
CREATE TABLE `messages` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100) NOT NULL,
    `email`      VARCHAR(190) NOT NULL,
    `subject`    VARCHAR(200) NOT NULL,
    `message`    TEXT NOT NULL,
    `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- subscribers: newsletter sign-ups
-- ---------------------------------------------------------------------
CREATE TABLE `subscribers` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`      VARCHAR(190) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `subscribers_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempts: used to slow down password guessing
-- ---------------------------------------------------------------------
CREATE TABLE `login_attempts` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ip`         VARCHAR(45) NOT NULL,
    `email`      VARCHAR(190) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `login_attempts_lookup` (`ip`, `created_at`),
    KEY `login_attempts_email` (`email`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Sample content
-- =====================================================================

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `gender`, `bio`, `avatar`, `created_at`) VALUES
    (1, 'Site Admin', 'admin@example.com', '$2y$10$DjVPEDsZ0E7oRGtA6ep1mOViksOxKZJIUG8tM9uWYVsZx.bie9aBW', 'admin', NULL, 'Editor of E-Blog. — محرر الموقع.', 'demo-admin.webp', '2026-09-01 09:00:00'),
    (2, 'Sara Hassan', 'sara@example.com', '$2y$10$u38GoBSDsWQIhD6oudkQwekDrvmDsfBbXzxF4PrUYoJrOY69X9ruO', 'user', 'female', 'Writes about health, food and everyday habits. — تكتب عن الصحة والطعام والعادات اليومية.', 'demo-sara.webp', '2026-09-10 11:30:00'),
    (3, 'Omar Adel', 'omar@example.com', '$2y$10$BE8rYJMwez3nqNKRS5srkOxLa/MP4zTqomCuMuc1AlthhY2oTww1i', 'user', 'male', 'Sports fan and weekend traveller. — عاشق للرياضة ومسافر في عطلات نهاية الأسبوع.', 'demo-omar.webp', '2026-09-18 16:45:00');

INSERT INTO `categories` (`id`, `slug`, `name_ar`, `name_en`, `color`, `sort_order`) VALUES
    (1, 'news', 'أخبار', 'News', '#B91C1C', 1),
    (2, 'sports', 'رياضة', 'Sports', '#15803D', 2),
    (3, 'health', 'صحة', 'Health', '#0F766E', 3),
    (4, 'food', 'طعام', 'Food', '#B45309', 4),
    (5, 'culture', 'فن وثقافة', 'Art & Culture', '#7C3AED', 5),
    (6, 'technology', 'تقنية', 'Technology', '#1D4ED8', 6),
    (7, 'travel', 'سفر', 'Travel', '#BE185D', 7);

INSERT INTO `posts` (`id`, `user_id`, `category_id`, `slug`, `title_ar`, `title_en`, `excerpt_ar`, `excerpt_en`, `body_ar`, `body_en`, `image`, `status`, `is_featured`, `views`, `published_at`, `created_at`) VALUES
    (1, 3, 7, 'a-slow-weekend-in-aswan', 'عطلة هادئة في أسوان', 'A Slow Weekend in Aswan', 'يومان بلا استعجال على ضفاف النيل: أين تقيم، وماذا تأكل، ولماذا عليك أن تترك جدولك المزدحم في البيت.', 'Two unhurried days on the Nile: where to stay, what to eat, and why you should leave your schedule at home.', '<p>أسوان تكافئ من يتمهّل. المدينة صغيرة تستطيع أن تقطعها سيراً على الأقدام، والنيل لا يبعد عنك أكثر من دقائق، وشمس الشتاء فيها دافئة دون أن تكون مرهقة.</p>\n<h2>ابدأ بالنيل</h2>\n<p>اركب المعدّية العامة إلى جزيرة إلفنتين في الصباح الباكر. تكلفتها زهيدة، وفي تلك الساعة تشارك القارب مع تلاميذ المدارس والمزارعين لا مع الأفواج السياحية. تجوّل في أزقة الجزيرة، ثم اجلس على الشاطئ مع كوب من الكركديه.</p>\n<h2>ما تخطط له وما تتركه</h2>\n<ul>\n<li><strong>خطّط:</strong> لرحلة واحدة بالمركب الشراعي وقت الغروب، واتفق على السعر والمدة قبل أن تصعد.</li>\n<li><strong>خطّط:</strong> لصباح في متحف النوبة، فهو أهدأ وألطف قبل الحادية عشرة.</li>\n<li><strong>اترك:</strong> محاولة زيارة أبو سمبل في العطلة نفسها، فهو يستحق رحلة مستقلة.</li>\n</ul>\n<blockquote><p>أجمل ساعة في أسوان هي الساعة التي لم تضعها في الجدول.</p></blockquote>\n<p>كُل حيث تكون قائمة الطعام قصيرة: السمك المشوي، والطواجن المطهوّة في الفخار، والعيش الشمسي الساخن. اترك مكاناً في حقيبتك لبهارات السوق القديم، ومكاناً في يومك للاشيء.</p>', '<p>Aswan rewards people who slow down. The city is small enough to cross on foot, the river is never more than a few minutes away, and winter afternoons are warm without being heavy.</p>\n<h2>Start with the river</h2>\n<p>Take the early public ferry to Elephantine Island. It costs almost nothing, and at that hour you share the boat with schoolchildren and farmers rather than tour groups. Walk the island''s lanes, then sit by the water with a glass of hibiscus tea.</p>\n<h2>What to plan — and what to skip</h2>\n<ul>\n<li><strong>Plan:</strong> one sunset felucca ride. Agree on the price and the duration before you step aboard.</li>\n<li><strong>Plan:</strong> a morning at the Nubian Museum, which is cooler and quieter before eleven.</li>\n<li><strong>Skip:</strong> trying to fit Abu Simbel into the same weekend. It deserves its own trip.</li>\n</ul>\n<blockquote><p>The best hour in Aswan is the one you did not schedule.</p></blockquote>\n<p>Eat where the menus are short. Grilled fish, tagines cooked in clay pots, and warm sun bread are hard to get wrong. Leave room in your bag for spices from the old market, and leave room in your day for nothing at all.</p>', 'demo-travel.webp', 'published', 1, 1284, '2026-11-12 08:30:00', '2026-11-12 08:30:00'),
    (2, 2, 3, 'a-20-minute-morning-walk', 'عشرون دقيقة مشي صباحاً تغيّر يومك', 'A 20-Minute Morning Walk Can Change Your Day', 'بلا صالة رياضية ولا أجهزة ولا تطبيقات. المشي القصير بعد الاستيقاظ من أسهل العادات التي يمكن الاستمرار عليها.', 'No gym, no equipment, no app. A short walk after waking up is one of the easiest habits to keep.', '<p>تفشل معظم العادات الجديدة لأنها تطلب أكثر من اللازم. أما المشي الصباحي فلا يطلب سوى حذاء وعشرين دقيقة، ولهذا ينجح كثيرون في المواظبة عليه.</p>\n<h2>لماذا الصباح أفضل؟</h2>\n<p>ضوء النهار في الساعات الأولى يساعد على ضبط الساعة البيولوجية، فتشعر بنشاط أكبر صباحاً وبنعاس أسهل ليلاً. والحركة الخفيفة تليّن المفاصل بعد ساعات من السكون.</p>\n<h2>اجعل البداية سهلة</h2>\n<ol>\n<li>ضع حذاءك بجوار الباب من الليلة السابقة.</li>\n<li>اختر مساراً ثابتاً حتى لا تحتاج إلى التفكير.</li>\n<li>ابدأ بعشر دقائق إن بدت العشرون كثيرة.</li>\n</ol>\n<p>لا تحتاج إلى مشي سريع؛ تكفي سرعة تستطيع معها أن تتحدث براحة. وإذا كنت تعاني من حالة صحية أو لم تمارس الرياضة منذ فترة طويلة، فاستشر طبيبك قبل تغيير نظامك.</p>', '<p>Most new routines fail because they ask for too much. A morning walk asks for shoes and twenty minutes, which is why so many people manage to keep it going.</p>\n<h2>Why the morning helps</h2>\n<p>Daylight early in the day helps set your body clock, so you tend to feel more alert in the morning and sleepier at night. Gentle movement also loosens joints that have been still for hours.</p>\n<h2>Make it easy to start</h2>\n<ol>\n<li>Put your shoes by the door the night before.</li>\n<li>Pick one fixed route so there is nothing to decide.</li>\n<li>Start with ten minutes if twenty feels like a lot.</li>\n</ol>\n<p>You do not need to walk fast. A pace at which you can still hold a conversation is enough. If you have a health condition or have not exercised for a long time, check with your doctor before changing your routine.</p>', 'demo-walk.webp', 'published', 0, 962, '2026-11-10 07:15:00', '2026-11-10 07:15:00'),
    (3, 2, 4, 'koshari-at-home', 'الكشري في البيت: دليل مبسّط', 'Koshari at Home: A Simple Guide', 'أشهر أكلة شعبية في مصر أسهل مما تبدو إذا طهوت مكوّناتها بالترتيب الصحيح.', 'Egypt''s favourite street dish is easier than it looks once you cook the parts in the right order.', '<p>يبدو الكشري معقداً لكثرة مكوّناته: أرز وعدس ومكرونة وحمص وصلصة طماطم وبصل مقرمش. لكن السر في الترتيب لا في المهارة.</p>\n<h2>اطهُ بهذا الترتيب</h2>\n<ol>\n<li><strong>البصل أولاً.</strong> اقلِ شرائح رفيعة حتى تصير ذهبية داكنة، واحتفظ بالزيت فهو يعطي النكهة لكل ما بعده.</li>\n<li><strong>العدس والأرز.</strong> اسلق العدس البني حتى يقترب من النضج، ثم أضف الأرز وملعقة من زيت البصل.</li>\n<li><strong>الصلصة.</strong> ثوم وخل وطماطم وكمون وقليل من الشطة، تُطهى حتى تتماسك.</li>\n<li><strong>المكرونة.</strong> اسلقها في النهاية لتُقدَّم ساخنة.</li>\n</ol>\n<h2>طريقة التقديم</h2>\n<p>ضع طبقة من الأرز والعدس، ثم المكرونة، ثم الحمص. اسكب الصلصة فوقها وأنهِ الطبق بكمية وفيرة من البصل. ضع الدقّة والشطة على المائدة ليضبط كل شخص طبقه كما يحب.</p>', '<p>Koshari looks complicated because it has many parts: rice, lentils, pasta, chickpeas, tomato sauce and crispy onions. The trick is the order, not the skill.</p>\n<h2>Cook in this order</h2>\n<ol>\n<li><strong>Onions first.</strong> Fry thin slices until deep golden. Keep the oil — it flavours everything else.</li>\n<li><strong>Lentils and rice.</strong> Simmer brown lentils until almost tender, then add the rice and a spoon of the onion oil.</li>\n<li><strong>Sauce.</strong> Garlic, vinegar, tomato, cumin and a little chilli, cooked until thick.</li>\n<li><strong>Pasta.</strong> Boil small pasta last so it is hot when you serve.</li>\n</ol>\n<h2>Serve it properly</h2>\n<p>Layer rice and lentils, then pasta, then chickpeas. Pour the sauce on top and finish with a generous handful of onions. Put the garlic-vinegar dressing and the hot sauce on the table so everyone can season their own bowl.</p>', 'demo-food.webp', 'published', 0, 1105, '2026-11-08 13:00:00', '2026-11-08 13:00:00'),
    (4, 1, 6, 'five-habits-that-keep-your-accounts-safe', 'خمس عادات تحمي حساباتك على الإنترنت', 'Five Habits That Keep Your Accounts Safe', 'لا تحتاج إلى خبرة تقنية لتكون هدفاً صعباً. هذه العادات الخمس تغطي معظم المخاطر.', 'You do not need to be technical to be hard to hack. These five habits cover most of the risk.', '<p>معظم عمليات اختراق الحسابات ليست عبقرية؛ فهي تعتمد على كلمات مرور مكرّرة وعلى نقرات متسرّعة. وبضع عادات ثابتة تكفي لإغلاق هذه الأبواب.</p>\n<ol>\n<li><strong>استخدم مدير كلمات المرور.</strong> دعه ينشئ كلمة طويلة مختلفة لكل موقع.</li>\n<li><strong>فعّل التحقق بخطوتين.</strong> ابدأ بالبريد الإلكتروني والحساب البنكي، وتطبيق المصادقة أقوى من الرسائل النصية.</li>\n<li><strong>حدّث أجهزتك عند الطلب.</strong> التحديثات تسدّ ثغرات يعرفها المهاجمون بالفعل.</li>\n<li><strong>تمهّل قبل النقر.</strong> الرسائل العاجلة عن الجوائز والطرود والحسابات الموقوفة هي الفخ المعتاد. افتح الموقع بنفسك بدل الضغط على الرابط.</li>\n<li><strong>احتفظ بنسخة احتياطية.</strong> صورك ومستنداتك المهمة يجب أن تكون في مكانين.</li>\n</ol>\n<blockquote><p>الأمان عادة يومية أكثر منه خبرة تقنية.</p></blockquote>\n<p>اختر عادة واحدة هذا الأسبوع. بنهاية الشهر ستكون قد اكتسبت الخمس كلها، ولن تحتاج إلى التفكير فيها مرة أخرى.</p>', '<p>Most account break-ins are not clever. They rely on reused passwords and on people clicking in a hurry. A few steady habits close those doors.</p>\n<ol>\n<li><strong>Use a password manager.</strong> Let it create a different long password for every site.</li>\n<li><strong>Turn on two-step verification.</strong> Start with e-mail and banking; an authenticator app is stronger than SMS.</li>\n<li><strong>Update when asked.</strong> Updates fix holes that attackers already know about.</li>\n<li><strong>Pause before you click.</strong> Urgent messages about prizes, parcels or blocked accounts are the classic trap. Open the site yourself instead of following the link.</li>\n<li><strong>Back up what matters.</strong> Photos and documents should live in two places.</li>\n</ol>\n<blockquote><p>Security is mostly routine, not expertise.</p></blockquote>\n<p>Pick one habit this week. By the end of the month you will have all five, and you will not have to think about them again.</p>', 'demo-tech.webp', 'published', 0, 874, '2026-11-05 10:45:00', '2026-11-05 10:45:00'),
    (5, 3, 2, 'why-local-football-academies-matter', 'لماذا تصنع أكاديميات الكرة المحلية الفارق', 'Why Local Football Academies Matter', 'الأندية الكبرى تحصد العناوين، لكن معظم اللاعبين يخطون خطواتهم الأولى في ملعب صغير بالحي.', 'Big clubs get the headlines, but most players take their first real steps on a small neighbourhood pitch.', '<p>اسأل أي لاعب محترف أين بدأ، ونادراً ما تكون الإجابة ملعباً مشهوراً. غالباً هي ساحة صغيرة ومدرب صبور ومجموعة من الأصدقاء.</p>\n<h2>أكثر من اكتشاف المواهب</h2>\n<p>الأكاديمية المحلية الجيدة تمنح الأطفال تدريباً منتظماً ولياقة أساسية وشعوراً بالانتماء. قلة منهم فقط ستحترف، لكنهم جميعاً يتعلمون الالتزام بالمواعيد، وتقبّل الخسارة دون استسلام، واللعب من أجل الفريق.</p>\n<h2>ما الذي يميّز الأكاديمية الجيدة؟</h2>\n<ul>\n<li>مدربون مؤهلون يعلّمون المهارة قبل الخطط.</li>\n<li>مجموعات صغيرة ليلمس كل طفل الكرة كثيراً.</li>\n<li>رسوم ومواعيد تناسب الأسر العادية.</li>\n<li>قاعدة واضحة: الدراسة أولاً.</li>\n</ul>\n<p>دعم هذه الأماكن، سواء كنت وليّ أمر أو راعياً أو متطوعاً، من أقصر الطرق للارتقاء باللعبة للجميع.</p>', '<p>Ask a professional footballer where it started and the answer is rarely a famous stadium. It is usually a small pitch, a patient coach and a group of friends.</p>\n<h2>More than talent spotting</h2>\n<p>A good local academy gives children regular training, basic fitness and a sense of belonging. Only a few will turn professional, but all of them learn to show up on time, to lose without quitting and to play for someone other than themselves.</p>\n<h2>What makes an academy good</h2>\n<ul>\n<li>Qualified coaches who teach technique before tactics.</li>\n<li>Small groups, so every child touches the ball often.</li>\n<li>Fees and schedules that ordinary families can manage.</li>\n<li>A clear rule that school comes first.</li>\n</ul>\n<p>Supporting these places — as a parent, a sponsor or a volunteer — is one of the most direct ways to improve the game for everyone.</p>', 'demo-sports.webp', 'published', 0, 731, '2026-11-03 18:20:00', '2026-11-03 18:20:00'),
    (6, 1, 5, 'the-quiet-return-of-arabic-calligraphy', 'عودة هادئة للخط العربي', 'The Quiet Return of Arabic Calligraphy', 'من لافتات المحال إلى شاشات الهواتف، يجد الخط العربي المرسوم باليد جمهوراً جديداً.', 'From shop signs to phone screens, hand-drawn Arabic lettering is finding a new audience.', '<p>لسنوات طويلة أزاحت الخطوط الجاهزة الكتابة اليدوية إلى هامش التصميم العربي. لكن قلم البوص يعود اليوم بهدوء في الشعارات وأغلفة الكتب ومنصات التواصل.</p>\n<h2>قواعد قديمة واستخدامات جديدة</h2>\n<p>الخطوط الكلاسيكية مثل النسخ والثلث والرقعة تلتزم بنسب دقيقة تُقاس بنقطة القلم. يتعلم المصممون الشباب هذه القواعد ثم يطبّقونها على الملصقات والعبوات والرسوم المتحركة، فيكتسب العمل الحديث صوتاً محلياً مميزاً.</p>\n<h2>من أين تبدأ؟</h2>\n<ul>\n<li>ابدأ بخط الرقعة، فهو الأقل في عدد الحركات والأقرب إلى الكتابة اليومية.</li>\n<li>تدرّب على الحروف المفردة قبل الكلمات.</li>\n<li>انسخ لوحة لأحد الأساتذة ببطء، فالسرعة تأتي لاحقاً.</li>\n</ul>\n<blockquote><p>الخط الجميل خط صبور.</p></blockquote>\n<p>تنتشر الورش في المراكز الثقافية وعلى الإنترنت، ومعظمها لا يطلب أكثر من قلم وحبر ووقت.</p>', '<p>For years, ready-made fonts pushed hand lettering to the edges of Arabic design. Lately the reed pen has been making its way back — in logos, on book covers and across social media.</p>\n<h2>Old rules, new uses</h2>\n<p>Classical scripts such as Naskh, Thuluth and Ruq''ah follow strict proportions measured in dots of the pen. Young designers learn those rules and then apply them to posters, packaging and animation, which gives modern work a recognisable local voice.</p>\n<h2>Where to begin</h2>\n<ul>\n<li>Start with Ruq''ah: it has the fewest strokes and is used in everyday handwriting.</li>\n<li>Practise single letters before words.</li>\n<li>Copy a master''s sheet slowly; speed comes later.</li>\n</ul>\n<blockquote><p>A good line is a patient line.</p></blockquote>\n<p>Workshops are appearing in cultural centres and online, and most ask for little more than a pen, ink and time.</p>', 'demo-culture.webp', 'published', 0, 648, '2026-11-01 11:10:00', '2026-11-01 11:10:00'),
    (7, 1, 1, 'neighbourhood-libraries-are-back', 'المكتبات الصغيرة تعود إلى الأحياء', 'Neighbourhood Libraries Are Back', 'متطوعون يحوّلون الغرف الشاغرة وأركان المقاهي إلى مكتبات إعارة صغيرة، والقرّاء يُقبلون عليها.', 'Volunteers are turning spare rooms and café corners into small lending libraries — and readers are showing up.', '<p>رفّ ودفتر وبضعة كتب متبرَّع بها: هكذا تبدأ معظم المكتبات الأهلية الصغيرة. الفكرة بسيطة، وهي تنتقل من حي إلى آخر.</p>\n<h2>كيف تعمل؟</h2>\n<p>يتبرع السكان بالكتب التي انتهوا من قراءتها، ويسجّل أحد المتطوعين من استعار ماذا في دفتر بسيط. لا رسوم في الغالب ولا غرامات، فقط رجاء بإعادة الكتاب ليقرأه غيرك.</p>\n<h2>لماذا يُقبل الناس عليها؟</h2>\n<ul>\n<li>الكتب غالية، والاستعارة مجانية.</li>\n<li>يختار الأطفال ما يقرؤون بأنفسهم، فيزداد إقبالهم على القراءة.</li>\n<li>يتحول الرف إلى نقطة لقاء، وكثيراً ما تتبعه حلقات قراءة ومساعدة في الواجبات.</li>\n</ul>\n<p>إن أردت أن تبدأ مكتبة، فابدأ صغيراً. ثلاثون كتاباً جيداً يريد الناس قراءتها أفضل من ثلاثمئة لا يفتحها أحد.</p>', '<p>A shelf, a notebook and a handful of donated books: that is how most small community libraries begin. The idea is simple, and it is spreading from one neighbourhood to the next.</p>\n<h2>How they work</h2>\n<p>Residents donate books they have finished. A volunteer keeps a simple record of who borrowed what. There are usually no fees and no fines — only a request to bring the book back so someone else can read it.</p>\n<h2>Why people come</h2>\n<ul>\n<li>Books are expensive, and borrowing costs nothing.</li>\n<li>Children can choose for themselves, which makes them more likely to read.</li>\n<li>The shelf becomes a meeting point: reading circles and homework help often follow.</li>\n</ul>\n<p>If you want to start one, begin small. Thirty good books that people actually want to read are worth more than three hundred that nobody opens.</p>', 'demo-library.webp', 'published', 0, 512, '2026-10-29 09:00:00', '2026-10-29 09:00:00'),
    (8, 2, 3, 'sleep-better-tonight', 'نوم أفضل الليلة: ما الذي يفيد فعلاً', 'Sleep Better Tonight: What Actually Helps', 'انسَ الطقوس المعقدة. موعد نوم ثابت وغرفة أكثر ظلاماً وكافيين أقل تؤدي معظم المهمة.', 'Forget complicated routines. A regular bedtime, a darker room and less caffeine do most of the work.', '<p>النوم الجيد لا يعتمد على الأجهزة بقدر ما يعتمد على الإيقاع. جسمك يحب أن يفعل الشيء نفسه في الموعد نفسه كل يوم.</p>\n<h2>ثلاثة تغييرات تستحق التجربة</h2>\n<ol>\n<li><strong>ثبّت موعد الاستيقاظ</strong> حتى في العطلات، فهو يضبط بقية يومك.</li>\n<li><strong>خفّف الإضاءة في الساعة الأخيرة.</strong> أطفئ الأنوار القوية وأبعد الهاتف؛ فالشاشات الساطعة توهم دماغك بأن النهار لم ينتهِ.</li>\n<li><strong>توقّف عن الكافيين بعد الظهر.</strong> القهوة والشاي الثقيل يبقيان في الجسم ساعات طويلة.</li>\n</ol>\n<h2>إذا لم تستطع النوم</h2>\n<p>لا تبقَ في السرير تراقب الساعة. انهض واجلس في مكان هادئ خافت الإضاءة، ثم عُد إلى السرير حين تشعر بالنعاس. وإذا استمر اضطراب النوم أسابيع أو شعرت بإرهاق شديد نهاراً، فاستشر طبيباً.</p>', '<p>Good sleep is less about gadgets and more about rhythm. Your body likes to do the same thing at the same time every day.</p>\n<h2>Three changes worth making</h2>\n<ol>\n<li><strong>Keep one wake-up time</strong>, including weekends. It anchors the rest of your day.</li>\n<li><strong>Dim the last hour.</strong> Lower the lights and put the phone out of reach; bright screens tell your brain it is still daytime.</li>\n<li><strong>Stop caffeine after midday.</strong> Coffee and strong tea can stay in your system for many hours.</li>\n</ol>\n<h2>If you cannot fall asleep</h2>\n<p>Do not lie there watching the clock. Get up, sit somewhere quiet with low light, and go back to bed when you feel sleepy. If poor sleep lasts for weeks or you feel exhausted during the day, speak to a doctor.</p>', 'demo-sleep.webp', 'published', 0, 439, '2026-10-26 21:30:00', '2026-10-26 21:30:00');

INSERT INTO `tags` (`id`, `name`, `slug`) VALUES
    (1, 'Aswan', 'aswan'),
    (2, 'Nile', 'nile'),
    (3, 'أسوان', 'أسوان'),
    (4, 'Weekend', 'weekend'),
    (5, 'Walking', 'walking'),
    (6, 'Habits', 'habits'),
    (7, 'المشي', 'المشي'),
    (8, 'عادات', 'عادات'),
    (9, 'Koshari', 'koshari'),
    (10, 'Recipes', 'recipes'),
    (11, 'كشري', 'كشري'),
    (12, 'وصفات', 'وصفات'),
    (13, 'Security', 'security'),
    (14, 'Passwords', 'passwords'),
    (15, 'أمان', 'أمان'),
    (16, 'كلمات المرور', 'كلمات-المرور'),
    (17, 'Football', 'football'),
    (18, 'Youth', 'youth'),
    (19, 'كرة القدم', 'كرة-القدم'),
    (20, 'ناشئين', 'ناشئين'),
    (21, 'Calligraphy', 'calligraphy'),
    (22, 'Design', 'design'),
    (23, 'الخط العربي', 'الخط-العربي'),
    (24, 'تصميم', 'تصميم'),
    (25, 'Books', 'books'),
    (26, 'Community', 'community'),
    (27, 'كتب', 'كتب'),
    (28, 'مجتمع', 'مجتمع'),
    (29, 'Sleep', 'sleep'),
    (30, 'النوم', 'النوم');

INSERT INTO `post_tags` (`post_id`, `tag_id`) VALUES
    (1, 1),
    (1, 2),
    (1, 3),
    (1, 4),
    (2, 5),
    (2, 6),
    (2, 7),
    (2, 8),
    (3, 9),
    (3, 10),
    (3, 11),
    (3, 12),
    (4, 13),
    (4, 14),
    (4, 15),
    (4, 16),
    (5, 17),
    (5, 18),
    (5, 19),
    (5, 20),
    (6, 21),
    (6, 22),
    (6, 23),
    (6, 24),
    (7, 25),
    (7, 26),
    (7, 27),
    (7, 28),
    (8, 29),
    (8, 6),
    (8, 30),
    (8, 8);

INSERT INTO `comments` (`post_id`, `user_id`, `body`, `status`, `created_at`) VALUES
    (1, 2, 'أسوان في الشتاء لا تُنسى فعلاً. شكراً على النصائح العملية!', 'approved', '2026-11-13 10:12:00'),
    (1, 1, 'Great tip about the early ferry — the light on the river at that hour is something else.', 'approved', '2026-11-13 18:40:00'),
    (2, 3, 'بدأت بعشر دقائق فقط وأصبحت الآن عادة يومية. مقال مشجّع.', 'approved', '2026-11-11 08:05:00'),
    (3, 3, 'Tried it last night. The crispy onions make all the difference.', 'approved', '2026-11-09 21:30:00'),
    (4, 2, 'The password manager advice finally convinced me. Thank you!', 'approved', '2026-11-06 13:20:00'),
    (5, 2, 'نحتاج إلى أكاديميات أكثر في المدن الصغيرة.', 'approved', '2026-11-04 17:55:00'),
    (6, 3, 'مقال جميل. هل هناك ورش للمبتدئين تنصحون بها؟', 'pending', '2026-11-02 12:00:00');

INSERT INTO `ratings` (`post_id`, `user_id`, `rating`) VALUES
    (1, 1, 5),
    (1, 2, 5),
    (1, 3, 4),
    (2, 1, 4),
    (2, 3, 5),
    (3, 1, 5),
    (3, 3, 4),
    (4, 1, 5),
    (4, 2, 4),
    (5, 1, 4),
    (5, 2, 3),
    (6, 2, 5),
    (6, 3, 4),
    (7, 1, 4),
    (8, 3, 5);

INSERT INTO `bookmarks` (`user_id`, `post_id`) VALUES
    (2, 1),
    (2, 4),
    (3, 3);

INSERT INTO `messages` (`name`, `email`, `subject`, `message`, `is_read`, `created_at`) VALUES
    ('Mona Ali', 'mona@example.com', 'اقتراح موضوع', 'مرحباً، أقترح أن تكتبوا عن أفضل أماكن المشي في المدن المصرية. شكراً لكم على المحتوى المفيد.', 0, '2026-11-14 09:20:00'),
    ('Karim Nabil', 'karim@example.com', 'Guest post', 'Hello, I would like to contribute an article about cycling routes along the Nile. Who should I send a draft to?', 1, '2026-11-10 15:02:00');

INSERT INTO `subscribers` (`email`, `created_at`) VALUES
    ('reader.one@example.com', '2026-11-01 10:00:00'),
    ('reader.two@example.com', '2026-11-08 19:30:00');

