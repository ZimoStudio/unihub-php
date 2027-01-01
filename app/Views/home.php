
<?php
$categories = [
    [
        'icon' => 'book-open',
        'title' => 'Books & Notes',
        'description' => 'Study materials and academic essentials.',
    ],
    [
        'icon' => 'laptop',
        'title' => 'Electronics',
        'description' => 'Devices and tech for campus life.',
    ],
    [
        'icon' => 'shirt',
        'title' => 'Fashion',
        'description' => 'Clothing and personal style.',
    ],
    [
        'icon' => 'shopping-bag',
        'title' => 'Lifestyle',
        'description' => 'Everyday essentials for students.',
    ],
];
?>

<main class="home-page">

    <section class="home-hero">
        <div class="home-container home-hero-grid">

            <div class="home-hero-content">
                <div class="eyebrow">
                    <span class="eyebrow-dot"></span>
                    YOUR CAMPUS MARKETPLACE
                </div>

                <h1>
                    Buy, sell & connect with your
                    <span>campus community.</span>
                </h1>

                <p class="home-hero-description">
                    UniHub brings your campus community together.
                    Discover great finds, sell what you no longer need,
                    and connect with fellow students in one place.
                </p>

                <div class="home-hero-actions">
                    <a href="/unihub-php/marketplace" class="button button-primary">
                        Explore marketplace
                        <i data-lucide="arrow-up-right"></i>
                    </a>

                    <a href="/unihub-php/register" class="button button-secondary">
                        Start selling
                    </a>
                </div>

                <div class="home-hero-note">
                    <i data-lucide="users"></i>
                    <span>Made for students, powered by community.</span>
                </div>
            </div>

            <div class="home-hero-visual">
                <div class="hero-visual-background"></div>

                <div class="hero-visual-label">
                    <span class="hero-label-dot"></span>
                    CAMPUS LIFE, CONNECTED
                </div>

                <div class="hero-visual-main">
                    <div class="hero-visual-symbol">
                        <span>u.</span>
                    </div>

                    <div class="hero-visual-copy">
                        <span class="hero-visual-kicker">ONE CAMPUS. ONE COMMUNITY.</span>
                        <h2>Everything starts<br>with a connection.</h2>
                        <p>Discover. Exchange. Connect.</p>
                    </div>
                </div>

                <div class="hero-floating-card hero-floating-card-top">
                    <span class="hero-floating-icon">
                        <i data-lucide="shopping-bag"></i>
                    </span>
                    <span>
                        <strong>Discover</strong>
                        <small>Find what you need</small>
                    </span>
                </div>

                <div class="hero-floating-card hero-floating-card-bottom">
                    <span class="hero-floating-icon yellow">
                        <i data-lucide="store"></i>
                    </span>
                    <span>
                        <strong>Start selling</strong>
                        <small>Reach your community</small>
                    </span>
                </div>

                <div class="hero-visual-decoration decoration-one"></div>
                <div class="hero-visual-decoration decoration-two"></div>
            </div>

        </div>
    </section>


    <section class="home-categories" id="categories">
        <div class="home-container">

            <div class="section-heading-row">
                <div>
                    <span class="section-eyebrow">EXPLORE UNIHub</span>
                    <h2>Made for your campus life.</h2>
                    <p>
                        From study essentials to everyday finds,
                        discover what your campus community has to offer.
                    </p>
                </div>

                <a href="/unihub-php/marketplace" class="text-link">
                    Explore marketplace
                    <i data-lucide="arrow-up-right"></i>
                </a>
            </div>

            <div class="category-grid">
                <?php foreach ($categories as $category): ?>
                    <a
                        href="/unihub-php/marketplace"
                        class="category-item"
                    >
                        <span class="category-icon">
                            <i data-lucide="<?= e($category['icon']) ?>"></i>
                        </span>

                        <span class="category-content">
                            <strong><?= e($category['title']) ?></strong>
                            <small><?= e($category['description']) ?></small>
                        </span>

                        <i data-lucide="arrow-up-right" class="category-arrow"></i>
                    </a>
                <?php endforeach; ?>
            </div>

        </div>
    </section>


    <section class="home-community">
        <div class="home-container">
            <div class="community-panel">

                <div class="community-content">
                    <span class="section-eyebrow">BE PART OF THE COMMUNITY</span>

                    <h2>
                        Your campus has more to offer.
                    </h2>

                    <p>
                        Join UniHub and make campus buying and selling
                        a more connected experience.
                    </p>

                    <div class="community-actions">
                        <a href="/unihub-php/register" class="button button-dark">
                            Join UniHub
                            <i data-lucide="arrow-up-right"></i>
                        </a>

                        <a href="/unihub-php/marketplace" class="community-link">
                            Browse marketplace
                        </a>
                    </div>
                </div>

                <div class="community-mark" aria-hidden="true">
                    <span>u.</span>
                </div>

            </div>
        </div>
    </section>

</main>
