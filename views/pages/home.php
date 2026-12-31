<main id="main-content">
    <section class="hero" aria-labelledby="hero-title">
        <div class="container hero-content">
            <p class="hero-kicker">Cowork <span></span> Connect <span></span> Collaborate</p>

            <h1 id="hero-title">
                The Flexible Workspace<br class="desktop-break">
                for <span>Modern Teams</span>
            </h1>

            <p class="hero-text">
                Discover inspiring places, connect with the right people,
                and bring your ideas to life — all in one space.
            </p>

            <form class="search-box" method="GET" action="<?= $baseUrl ?>/workspaces.php" role="search">
                <label class="sr-only" for="workspace-city">Search workspaces by city</label>
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 5 5" stroke-linecap="round"></path>
                </svg>
                <input id="workspace-city" type="search" name="city" placeholder="Search workspaces by city..." autocomplete="address-level2">
                <button class="button button-primary" type="submit">Search</button>
            </form>
        </div>
    </section>

    <section class="platform-section container" aria-label="Explore SynergySpace">
        <div class="feature-grid">
            <a id="places" class="feature-card feature-link" href="<?= $baseUrl ?>/workspaces.php">
                <span class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" fill="currentColor" stroke="none"></path>
                        <circle cx="12" cy="10" r="3" fill="#d9ecff" stroke="none"></circle>
                    </svg>
                </span>
                <div class="feature-copy">
                    <h2>Places</h2>
                    <p>Find and explore inspiring coworking spaces, desks and meeting rooms.</p>
                </div>
                <svg class="feature-arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m9 18 6-6-6-6"></path>
                </svg>
            </a>

            <article id="people" class="feature-card">
                <span class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M2 20v-2a7 7 0 0 1 14 0v2H2Z"></path>
                        <path d="M17 3.7a3.7 3.7 0 0 1 0 7.4 5.8 5.8 0 0 0 0-7.4ZM17.7 13a5.4 5.4 0 0 1 4.3 5.3V20h-4v-2a9 9 0 0 0-1.8-5.3l1.5.3Z"></path>
                    </svg>
                </span>
                <div class="feature-copy">
                    <h2>People</h2>
                    <p>Connect with talented professionals, creatives and potential collaborators.</p>
                    <span class="feature-status">Coming soon</span>
                </div>
            </article>

            <article id="projects" class="feature-card">
                <span class="feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3 10 5.5L12 14 2 8.5 12 3Z"></path>
                        <path d="m2 12.5 10 5.5 10-5.5M2 16.5 12 22l10-5.5"></path>
                    </svg>
                </span>
                <div class="feature-copy">
                    <h2>Projects</h2>
                    <p>Discover, join or launch projects that bring ideas and people together.</p>
                    <span class="feature-status">Coming soon</span>
                </div>
            </article>
        </div>
    </section>

    <section id="how-it-works" class="how-section container" aria-labelledby="how-title">
        <div class="section-heading">
            <h2 id="how-title">How It Works</h2>
            <p>Get from idea to impact in three simple steps.</p>
        </div>

        <ol class="steps">
            <li class="step">
                <span class="step-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="10.5" cy="10.5" r="7.5"></circle>
                        <path d="m16 16 5 5"></path>
                    </svg>
                </span>
                <div>
                    <h3>1. Discover</h3>
                    <p>Explore workspaces, people and exciting projects.</p>
                </div>
            </li>
            <li class="step">
                <span class="step-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                        <path d="M7 3v4m10-4v4M3 10h18m-13 5 3 3 5-5"></path>
                    </svg>
                </span>
                <div>
                    <h3>2. Connect</h3>
                    <p>Book a space, reach out or join a project.</p>
                </div>
            </li>
            <li class="step">
                <span class="step-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 11 6 18m8.5-14c3-2 6-2.5 6-2.5S20 5 18 8l-7 7-5-5 8.5-6Z"></path>
                        <circle cx="15.5" cy="7.5" r="1.5"></circle>
                        <path d="M7 10H4l-2 5 5-1m7 1v4l-5 3 1-6M4 19c-1 1-1 3-1 3s2 0 3-1"></path>
                    </svg>
                </span>
                <div>
                    <h3>3. Create</h3>
                    <p>Collaborate, build and grow your ideas together.</p>
                </div>
            </li>
        </ol>

        <div class="home-cta">
            <?php if ($isLoggedIn): ?>
                <a class="button button-primary button-large" href="<?= $baseUrl ?>/workspaces.php">
                    Explore workspaces <span aria-hidden="true">→</span>
                </a>
                <a class="button button-secondary button-large" href="<?= $baseUrl ?>/create-workspace.php">
                    List a workspace
                </a>
            <?php else: ?>
                <a class="button button-primary button-large" href="<?= $baseUrl ?>/register.php">
                    Get Started on SynergySpace <span aria-hidden="true">→</span>
                </a>
            <?php endif; ?>
        </div>
    </section>
</main>
