<?php use App\Core\Settings; ?>
<section class="page-head">
    <div class="container">
        <p class="eyebrow">About us</p>
        <h1>SUST Physics Alumni Association</h1>
        <p class="lead">A home for everyone who studied physics at Shahjalal University of Science and Technology, Sylhet: more than 1,200 graduates across 30+ sessions, living and working in over 20 countries.</p>
    </div>
</section>

<section class="section">
    <div class="container intro-grid">
        <div class="prose prose-justify">
            <h2>Who we are</h2>
            <p>The SUST Physics Alumni Association (SPAA) was founded in 2024 by graduates of the Department of Physics at Shahjalal University of Science and Technology. In its first year the association held its first elections and ratified its constitution and by-laws, giving it an elected executive committee and transparent rules for how it is run.</p>
            <p>Our members teach and research at universities, work in industry, technology, government and development, and study for higher degrees in Bangladesh and abroad. What connects us is the department where we learned physics, and the friendships we made there.</p>
        </div>
        <div class="intro-photo">
            <img src="<?= asset('img/home/campus-building-1000.jpg') ?>" alt="A building on the SUST campus among trees" loading="lazy">
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container two-col">
        <div class="card">
            <p class="eyebrow">Our mission</p>
            <h2>Connect, support and give back</h2>
            <p>To build an inclusive network of SUST Physics graduates that offers mentorship, scholarships and opportunities, strengthens ties with the department and industry, and is governed openly and fairly.</p>
        </div>
        <div class="card">
            <p class="eyebrow">Our vision</p>
            <h2>A community that lasts a lifetime</h2>
            <p>To be one of the most active and impactful alumni associations in Bangladesh: a global community of physicists, researchers, engineers and professionals who keep learning from and lifting each other.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">What guides us</p><h2>Our values</h2></div></div>
        <div class="about-values">
            <div class="card"><h3>Unity</h3><p class="muted small">One family across every session, city and career.</p></div>
            <div class="card"><h3>Excellence</h3><p class="muted small">Celebrating and encouraging good work in science and beyond.</p></div>
            <div class="card"><h3>Integrity</h3><p class="muted small">Open accounts, fair elections and honest communication.</p></div>
            <div class="card"><h3>Innovation</h3><p class="muted small">New ideas for helping students and alumni grow.</p></div>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container two-col">
        <div>
            <p class="eyebrow">What we do</p>
            <h2>For alumni, students and the department</h2>
            <ul class="link-list">
                <li>Reunions, family get-togethers, seminars and the annual general meeting.</li>
                <li>An alumni directory and community space to find and stay in touch with batchmates.</li>
                <li>A job board for jobs, PhD and postdoc positions and scholarships.</li>
                <li>Mentoring and career guidance for current students.</li>
                <li>Scholarships and support for department activities, funded by members and donors.</li>
            </ul>
        </div>
        <div>
            <p class="eyebrow">Our journey</p>
            <h2>Milestones</h2>
            <ol class="timeline">
                <li><strong>2024</strong>Association founded by SUST Physics graduates. First elections held; constitution and by-laws ratified.</li>
                <li><strong>2025</strong>First Annual Alumni Meet.</li>
                <li><strong>2026</strong>New website with member accounts, directory, events, payments and a community space.</li>
            </ol>
        </div>
    </div>
</section>

<section class="section">
    <div class="container two-col">
        <div>
            <p class="eyebrow">Leadership</p>
            <h2>Executive committee</h2>
            <p>The association is led by an executive committee elected by its members. Committee members organise events, post news and keep the association’s accounts.</p>
            <p><a class="btn" href="<?= url('/committee') ?>">Meet the committee</a></p>
        </div>
        <div>
            <p class="eyebrow">Membership</p>
            <h2>Who can join</h2>
            <p>Every graduate of the Department of Physics at SUST (BSc, MSc, MS or PhD) can join. Creating an account is free; after an admin confirms you are a graduate, you can become a General member (<?= e(money(Settings::get('annual_fee', '1000'))) ?> a year) or a Life member (<?= e(money(Settings::get('life_membership_fee', '10000'))) ?> once).</p>
            <p class="btn-row"><a class="btn btn-accent" href="<?= url('/register') ?>">Join the association</a> <a class="btn" href="<?= url('/membership') ?>">Membership and fees</a></p>
        </div>
    </div>
</section>
