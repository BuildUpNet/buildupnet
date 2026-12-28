<?php
require_once __DIR__ . '/includes/config.php';

$pageTitle = 'About Buildupnet | Web Design & Marketing Team, Punjab';
$pageDescription = 'Buildupnet is a website design and digital marketing agency in Sangrur, Punjab, with 150+ projects delivered for businesses across India.';
$pageKeywords = 'web design agency Sangrur, digital marketing agency Punjab, IT company Sangrur, Buildupnet team';

include __DIR__ . '/includes/header.php';
?>

<!-- ===== Page Hero ===== -->
<section class="hero" style="padding: 60px 0;">
    <div class="container">
        <div data-reveal style="max-width: 700px;">
            <span class="eyebrow">About Buildupnet</span>
            <h1>6+ years of building digital success stories.</h1>
            <p class="lead">
                Buildupnet is a full-service website design and digital marketing agency based
                in Punjab, India. We've delivered 150+ projects for 80+ clients across travel,
                education, healthcare, agriculture, finance and retail — and we stay involved
                long after a project goes live.
            </p>
            <p class="inline-links">
                See what we do in <a class="text-link" href="<?php echo SITE_URL; ?>/services.php">our services</a>
                and <a class="text-link" href="<?php echo SITE_URL; ?>/portfolio.php">recent work</a>, or
                <a class="text-link" href="<?php echo SITE_URL; ?>/contact.php">get in touch</a>.
                Want to join the team? Check our <a class="text-link" href="<?php echo SITE_URL; ?>/careers.php">open positions</a>.
            </p>
        </div>
    </div>
</section>

<!-- ===== Story ===== -->
<section class="section">
    <div class="container">
        <div class="features-grid">
            <div data-reveal>
                <span class="eyebrow">Our story</span>
                <h2>Built on designs that work as hard as they look.</h2>
                <p style="margin-top: 16px; font-size: 0.98rem;">
                    Every project starts with understanding your brand and your audience —
                    not a template. From there we focus on clean, modern design, navigation
                    that feels effortless, and pages that load fast on any device.
                </p>
                <ul class="check-list">
                    <li>Sleek, brand-aligned designs that stand out</li>
                    <li>Intuitive navigation that keeps visitors engaged</li>
                    <li>Fully responsive across desktop, tablet and mobile</li>
                    <li>Optimized for speed and Core Web Vitals</li>
                    <li>Scalable foundations that grow with your business</li>
                </ul>
            </div>
            <div data-reveal class="hero-visual" style="align-self: start;">
                <div class="hero-visual-bar">
                    <span></span><span></span><span></span>
                    <span class="hero-visual-label">buildupnet — about.json</span>
                </div>
                <div class="hero-visual-body">
                    <div class="line"><span class="accent">"based_in"</span>: <span class="success">"Punjab, India"</span>,</div>
                    <div class="line"><span class="accent">"experience"</span>: <span class="success">"6+ years"</span>,</div>
                    <div class="line"><span class="accent">"projects_delivered"</span>: <span class="success">"150+"</span>,</div>
                    <div class="line"><span class="accent">"clients_served"</span>: <span class="success">"80+"</span>,</div>
                    <div class="line"><span class="accent">"support_model"</span>: <span class="success">"post-launch, ongoing"</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Why Choose Us ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Why choose Buildupnet</span>
            <h2>What makes us different — beyond the portfolio.</h2>
        </div>
        <div class="features-grid">
            <div class="feature-item" data-reveal>
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <h4>Proven track record</h4>
                    <p>150+ successful projects and 80+ satisfied clients across diverse industries — our results speak for themselves.</p>
                </div>
            </div>
            <div class="feature-item" data-reveal>
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </div>
                <div>
                    <h4>End-to-end service</h4>
                    <p>From ideation and design to development, SEO and ongoing support — your entire digital journey, handled under one roof.</p>
                </div>
            </div>
            <div class="feature-item" data-reveal>
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div>
                    <h4>Transparent pricing</h4>
                    <p>No hidden costs. We provide clear, itemized proposals so you always know what you're getting and what you're paying for.</p>
                </div>
            </div>
            <div class="feature-item" data-reveal>
                <div class="feature-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                </div>
                <div>
                    <h4>Data-driven & timely</h4>
                    <p>Marketing decisions backed by analytics and continuously refined, with delivery timelines we commit to and meet.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Team ===== -->
<section class="section" id="team">
    <div class="container">
        <div class="section-head center" data-reveal>
            <span class="eyebrow">Meet the team</span>
            <h2>The experienced leaders driving your digital success.</h2>
        </div>
        <div class="team-grid">
            <?php $fallback = SITE_URL . '/assets/img/team/user.png';
            foreach (authors() as $member):
                $photo = trim((string)($member['photo'] ?? ''));
                // no photo, or the file is not on the server -> show the user icon
                $src = ($photo !== '' && is_file(__DIR__ . '/' . ltrim($photo, '/'))) ? SITE_URL . '/' . ltrim($photo, '/') : $fallback; ?>
            <?php [$title, $area] = array_pad(array_map('trim', explode('—', (string)$member['role'], 2)), 2, ''); ?>
            <article class="team-card" data-reveal>
                <div class="team-photo">
                    <img loading="lazy" decoding="async" src="<?php echo e($src); ?>" alt="<?php echo e($member['name']); ?>" width="360" height="450" onerror="this.onerror=null;this.src='<?php echo e($fallback); ?>'">
                </div>
                <div class="team-info">
                    <h3><?php echo e($member['name']); ?></h3>
                    <span class="team-title"><?php echo e($title); ?></span>
                    <?php if ($area !== ''): ?><span class="team-area"><?php echo e($area); ?></span><?php endif; ?>
                    <?php if (!empty($member['bio'])): ?><p><?php echo e($member['bio']); ?></p><?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== Testimonials ===== -->
<section class="section section-alt">
    <div class="container">
        <div class="section-head center" data-reveal>
            <span class="eyebrow">Client feedback</span>
            <h2>What clients say after working with us.</h2>
        </div>
        <div class="testimonial-grid">
            <div class="testimonial-card" data-reveal>
                <p class="testimonial-quote">"Buildupnet completely transformed our online presence. The new website is visually strong and has noticeably increased enquiries and bookings. The team stayed professional and on schedule throughout."</p>
                <div class="testimonial-author">
                    <div class="testimonial-avatar">
                        <img loading="lazy" decoding="async" src="assets/img/testmonial/testimonial.png" alt="Rajiv Sharma" onerror="this.style.display='none'">
                    </div>
                    <div>
                        <h4>Rajiv Sharma</h4>
                        <span>Owner, Smart Panda Travels</span>
                    </div>
                </div>
            </div>
            <div class="testimonial-card" data-reveal>
                <p class="testimonial-quote">"Working with Buildupnet was smooth from start to finish. They understood our school's vision and delivered a clean, modern website that parents and students genuinely use. Support is always reachable."</p>
                <div class="testimonial-author">
                    <div class="testimonial-avatar">
                        <img loading="lazy" decoding="async" src="assets/img/testmonial/testimonial.png" alt="Dr. Harpreet Kaur" onerror="this.style.display='none'">
                    </div>
                    <div>
                        <h4>Dr. Harpreet Kaur</h4>
                        <span>Principal, DPS Majhi School</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>