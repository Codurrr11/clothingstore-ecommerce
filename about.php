<?php
$page_title = 'About Clothing Store | Modern Menswear & Everyday Essentials';
$page_image = 'assets/images/banners/clothing-banner-1.jpg';
$page_description = 'Discover Clothing Store at S-30 II Floor Paliwal Complex Gumanpura — modern shirts, t-shirts, pants, jackets and combos.';
$page_css = ['assets/css/pages.css', 'assets/css/about-redesign.css'];
$page_js = ['assets/js/about.js'];
require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/includes/seo.php';
$rk_brand    = get_site_settings();
$rk_org      = rk_schema_site(rk_site_logo_url($rk_brand['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp'), $rk_brand)[0];
$page_schema = [$rk_org, rk_schema_breadcrumbs([['Home', ''], ['About Us', 'about']])];
include 'includes/header.php';

$missions = [
    ['01', 'Quality That Inspires Confidence', 'Thoughtfully selected fabrics, stitching, finishing and fit that make every purchase feel dependable.'],
    ['02', 'Style for Every Occasion', 'Office, casual, weekend, travel and evening collections built for everyday versatility.'],
    ['03', 'Customer Satisfaction First', 'A welcoming experience where every shopper feels respected, understood and confident.'],
    ['04', 'Classic Craft, Modern Fit', 'Timeless tailoring interpreted through fresh silhouettes, breathable fabrics and contemporary styling.'],
    ['05', 'Accessible Value', 'Sharp, well-made clothing across honest price points—without compromising fabric or finish.'],
];

$collections = [
    ['Formal & Casual Shirts', 'Crisp cotton poplin, oxford, checked flannel and breathable linen shirts tailored for work and weekends.', 'shirts'],
    ['Round Neck, Polo & Oversized Tees', 'Combed cotton crew-necks, structured knit polos, graphic tees and relaxed streetwear fits.', 't-shirts'],
    ['Trousers, Chinos & Jeans', 'Flat-front formal trousers, stretch-cotton chinos, selvedge denim jeans and utility cargo pants.', 'pants'],
    ['Denim, Bomber & Leather Jackets', 'Classic trucker denim, MA-1 bombers, full-grain leather bikers and insulated winter coats.', 'jackets'],
    ['Curated Value Combos', 'Coordinated shirt-and-trouser, tee-and-jeans and outerwear sets at bundled savings.', 'combos'],
    ['All Wardrobe Essentials', 'Explore the complete Clothing Store catalogue filtered by fabric, colour, fit and budget.', 'shop'],
];

$reasons = [
    'Extensive variety of fabrics, colours, fits and styles',
    'Well-crafted clothing at accessible prices',
    'Careful attention to stitching, comfort and value',
    'Collections for office, casual, travel and winter wear',
    'Convenient online shopping with fast delivery across India',
    'Dedicated, responsive customer support',
    'A shopping experience built on lasting trust',
];

$values = [
    ['Trust & Transparency', 'Clear communication, integrity and honest pricing across every collection.'],
    ['Quality & Fit', 'Consistent sizing, durable fabrics and reliable tailoring at the centre of every piece.'],
    ['Timeless Tailoring', 'Clean silhouettes and classic details that stay relevant beyond seasonal trends.'],
    ['Modern Versatility', 'Fresh colours, breathable weaves and easy-to-pair essentials for daily wardrobes.'],
    ['Customer-Centric Service', 'Responsive sizing help, quick dispatch and hassle-free exchanges.'],
    ['Accessible Style', 'Elevated everyday menswear designed for different tastes, lifestyles and budgets.'],
];
?>

<main class="site-main ar-about">
    <section class="ar-hero">
        <img class="ar-hero__image" src="assets/images/banners/clothing-banner-1.jpg" alt="Tailored shirts and menswear inside Clothing Store">
        <div class="ar-hero__veil"></div>
        <div class="ar-shell ar-hero__content">
            <p class="ar-kicker">About Clothing Store · Gumanpura</p>
            <h1>Where clean tailoring meets <em>everyday style.</em></h1>
            <p class="ar-hero__lead">Sharp shirts, comfortable tees, tailored trousers, outerwear and curated combos—built for modern wardrobes and everyday confidence.</p>
            <div class="ar-actions">
                <a class="ar-btn ar-btn--gold" href="shop">Explore Collections</a>
                <a class="ar-btn ar-btn--ghost" href="contact">Visit Our Store</a>
            </div>
        </div>
        <div class="ar-hero__note"><span>CS</span> Tailored for comfort<br>Styled for everyday</div>
    </section>

    <section class="ar-intro ar-section">
        <div class="ar-shell ar-intro__grid">
            <div>
                <p class="ar-kicker">About Our Store</p>
                <h2>Great style starts with the essentials.</h2>
            </div>
            <div class="ar-rich-copy">
                <p>Welcome to <strong>Clothing Store</strong>, your destination for well-fitted shirts, t-shirts, pants, jackets and value combos at S-30 II Floor Paliwal Complex Gumanpura and online across India.</p>
                <p>Rooted in a passion for clean, dependable menswear, we bring together breathable fabrics, modern silhouettes and honest pricing. Every piece is built for real-world comfort—from boardroom mornings to weekend travel.</p>
                <p>Our collection covers crisp formal shirts, linen and checked casuals, stretch chinos, selvedge jeans, utility cargos, structured polos and timeless outerwear. We believe everyone deserves clothing that fits well, lasts long and feels effortless.</p>
                <blockquote>We don’t just sell clothes—we build reliable everyday wardrobes that feel sharp from morning to night.</blockquote>
            </div>
        </div>
    </section>

    <section class="ar-story ar-section">
        <div class="ar-shell ar-story__grid">
            <figure class="ar-story__visual">
                <img src="assets/images/products/combo-shirt-trousers.jpg" alt="Tailored shirt and trousers from Clothing Store" loading="lazy">
                <figcaption>Fit · Fabric · Value</figcaption>
            </figure>
            <div class="ar-story__copy">
                <p class="ar-kicker">Our Story</p>
                <h2>A journey shaped by fit and feedback.</h2>
                <p>Clothing Store began with a simple goal: make well-tailored, comfortable everyday clothing accessible without inflated markups. Customer trust, consistent sizing and fabric quality have guided every collection since day one.</p>
                <p>The best garments are the ones you reach for every week—a crisp cotton shirt that holds its collar, chinos with the right stretch, or a jacket that ages with character.</p>
                <p>Both at our Gumanpura store and online, we continue refining our fits, expanding our fabric range and making wardrobe building simple.</p>
                <strong>Every stitch reflects our standards. Every customer shapes our next collection.</strong>
            </div>
        </div>
    </section>

    <section class="ar-mission ar-section">
        <div class="ar-shell">
            <div class="ar-heading ar-heading--center">
                <p class="ar-kicker">Our Mission</p>
                <h2>Quality, fit and customer confidence.</h2>
                <p>We make well-tailored everyday clothing accessible through thoughtful fabric selection, consistent sizing, fair pricing and attentive service.</p>
            </div>
            <div class="ar-mission__grid">
                <?php foreach ($missions as $mission): ?>
                    <article class="ar-mission-card">
                        <span><?php echo $mission[0]; ?></span>
                        <h3><?php echo htmlspecialchars($mission[1]); ?></h3>
                        <p><?php echo htmlspecialchars($mission[2]); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="ar-vision ar-section">
        <div class="ar-shell ar-vision__inner">
            <p class="ar-kicker">Our Vision</p>
            <h2>To be your most trusted wardrobe destination.</h2>
            <p>We envision modern essentials that outlast fast trends—uniting classic tailoring with everyday comfort. Through continuous fabric testing, expanding categories and seamless online shopping, we serve customers across India.</p>
            <p>As we grow, quality, honesty, customer satisfaction and reliable fit will remain at the heart of Clothing Store.</p>
            <div class="ar-vision__statement">Effortless style, honest quality and dependable fit—every single day.</div>
        </div>
    </section>

    <section class="ar-collections ar-section">
        <div class="ar-shell">
            <div class="ar-heading">
                <p class="ar-kicker">Explore Our Collections</p>
                <h2>Sharp essentials for every day, season and setting.</h2>
            </div>
            <div class="ar-collections__grid">
                <?php foreach ($collections as $i => $collection): ?>
                    <a class="ar-collection-card" href="<?php echo htmlspecialchars($collection[2]); ?>">
                        <span>0<?php echo $i + 1; ?></span>
                        <h3><?php echo htmlspecialchars($collection[0]); ?></h3>
                        <p><?php echo htmlspecialchars($collection[1]); ?></p>
                        <b>Discover <svg class="ar-arrow-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></b>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="ar-why ar-section">
        <div class="ar-shell ar-why__grid">
            <div class="ar-why__copy">
                <p class="ar-kicker">Why Choose Clothing Store?</p>
                <h2>Your fit. Our craft. Your confidence.</h2>
                <p>Finding the right shirt, pair of trousers or jacket should be straightforward. Our focus on fabric, fit, value and support makes every order easy.</p>
                <a class="ar-text-link" href="shop">Start exploring <svg class="ar-arrow-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></a>
            </div>
            <ol class="ar-reasons">
                <?php foreach ($reasons as $reason): ?><li><?php echo htmlspecialchars($reason); ?></li><?php endforeach; ?>
            </ol>
        </div>
    </section>

    <section class="ar-values ar-section">
        <div class="ar-shell">
            <div class="ar-heading ar-heading--center"><p class="ar-kicker">Our Core Values</p><h2>The principles behind every garment.</h2></div>
            <div class="ar-values__grid">
                <?php foreach ($values as $value): ?>
                    <article><h3><?php echo htmlspecialchars($value[0]); ?></h3><p><?php echo htmlspecialchars($value[1]); ?></p></article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="ar-commitment ar-section">
        <div class="ar-shell ar-commitment__grid">
            <div><p class="ar-kicker">Our Commitment</p><h2>More than clothing—a relationship built on trust.</h2></div>
            <div class="ar-rich-copy">
                <p>From daily office wear and milestone meetings to weekend trips and seasonal layering, your wardrobe works hard for you every day.</p>
                <p>We work to make shopping just as dependable as the clothes themselves—with accurate sizing, clear fabric details, fast dispatch and helpful support.</p>
                <p>For us, customer satisfaction is the foundation of a store you can rely on season after season.</p>
            </div>
        </div>
    </section>

    <section class="ar-experience">
        <div class="ar-shell ar-experience__content">
            <p class="ar-kicker">In-Store & Online</p>
            <h2>Discover modern style with everyday convenience.</h2>
            <p>Explore fabrics and fits at S-30 II Floor Paliwal Complex Gumanpura, or browse new arrivals and shop comfortably from home. Wherever you meet Clothing Store, expect quality clothing, meaningful value and dependable service.</p>
            <div class="ar-actions"><a class="ar-btn ar-btn--gold" href="shop">Shop Now</a><a class="ar-btn ar-btn--ghost" href="contact">Visit Our Store</a></div>
        </div>
    </section>

    <section class="ar-finale ar-section"><div class="ar-shell"><p class="ar-kicker">Upgrade Your Wardrobe</p><h2>Clean tailoring.<br>Breathable fabrics.<br><em>Everyday confidence.</em></h2><p>Explore shirts, t-shirts, pants, jackets and curated combos crafted for modern life.</p><a class="ar-btn ar-btn--dark" href="shop">Explore Our Collections</a></div></section>
</main>

<?php include 'includes/footer.php'; ?>
