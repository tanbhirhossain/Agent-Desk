<!doctype html>
<html lang="en" dir="ltr" data-theme="light">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="description" content="AgentDesk accessible bilingual design system foundation">
    <title>AgentDesk — Design foundation</title>
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('agentdesk-theme');
                const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = saved === 'light' || saved === 'dark'
                    ? saved
                    : (systemDark ? 'dark' : 'light');
            } catch {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main" data-en="Skip to main content" data-bn="মূল কনটেন্টে যান">Skip to main content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/" data-en-aria="AgentDesk home" data-bn-aria="AgentDesk-এর মূল পাতা" aria-label="AgentDesk home">
                <span class="brand-mark" aria-hidden="true">A</span>
                <span>AgentDesk</span>
            </a>

            <nav class="primary-nav" data-en-aria="Primary navigation" data-bn-aria="প্রধান নেভিগেশন" aria-label="Primary navigation">
                <a class="nav-link" href="#principles"><span data-en="Principles" data-bn="মূলনীতি">Principles</span></a>
                <a class="nav-link" href="#tokens"><span data-en="Tokens" data-bn="ডিজাইন টোকেন">Tokens</span></a>
                <a class="nav-link" href="#components"><span data-en="Components" data-bn="কম্পোনেন্ট">Components</span></a>
                <a class="nav-link" href="#accessibility"><span data-en="Accessibility" data-bn="অ্যাক্সেসিবিলিটি">Accessibility</span></a>
            </nav>

            <div class="control-group" data-en-aria="Display preferences" data-bn-aria="প্রদর্শন পছন্দ" aria-label="Display preferences">
                <button class="control-button" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark theme">
                    <span aria-hidden="true">◐</span>
                    <span data-theme-label data-en="Dark theme" data-bn="ডার্ক থিম">Dark theme</span>
                </button>
                <button class="control-button" type="button" data-language-toggle aria-label="Change language to Bengali">
                    <span aria-hidden="true">文</span>
                    <span data-language-label>বাংলা</span>
                </button>
            </div>
        </div>
    </header>

    <main id="main" class="container" tabindex="-1">
        <section class="hero" aria-labelledby="hero-title">
            <div>
                <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><span data-en="Gate 0 · Design foundation" data-bn="গেট ০ · ডিজাইন ভিত্তি">Gate 0 · Design foundation</span></p>
                <h1 id="hero-title"><span data-en="A calm, clear foundation for work." data-bn="কাজের জন্য সহজ, পরিষ্কার একটি ভিত্তি।">A calm, clear foundation for work.</span></h1>
                <p class="hero-copy" data-en="A small, accessible design system for AgentDesk—built for English and বাংলা, with light and dark themes, readable contrast, and keyboard-friendly controls." data-bn="AgentDesk-এর জন্য ছোট ও সহজপ্রবেশ্য ডিজাইন সিস্টেম—English ও বাংলা, লাইট ও ডার্ক থিম, স্পষ্ট কনট্রাস্ট এবং কিবোর্ড-সহায়ক নিয়ন্ত্রণসহ।">A small, accessible design system for AgentDesk—built for English and বাংলা, with light and dark themes, readable contrast, and keyboard-friendly controls.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#principles"><span data-en="Explore foundations" data-bn="ভিত্তিগুলো দেখুন">Explore foundations</span></a>
                    <a class="button button-secondary" href="#components"><span data-en="View components" data-bn="কম্পোনেন্ট দেখুন">View components</span></a>
                </div>
            </div>

            <aside class="hero-card" data-en-aria="Design system snapshot" data-bn-aria="ডিজাইন সিস্টেমের সংক্ষিপ্ত বিবরণ" aria-label="Design system snapshot">
                <h2 data-en="Designed to feel clear" data-bn="স্পষ্টভাবে ব্যবহারের জন্য তৈরি">Designed to feel clear</h2>
                <div class="snapshot-row">
                    <span class="snapshot-number" aria-hidden="true">01</span>
                    <div><strong data-en="Readable by default" data-bn="শুরু থেকেই পাঠযোগ্য">Readable by default</strong><span data-en="Comfortable type and spacing" data-bn="স্বাচ্ছন্দ্যময় লেখা ও ফাঁকা জায়গা">Comfortable type and spacing</span></div>
                </div>
                <div class="snapshot-row">
                    <span class="snapshot-number" aria-hidden="true">02</span>
                    <div><strong data-en="Two languages" data-bn="দুটি ভাষা">Two languages</strong><span data-en="English and বাংলা controls" data-bn="English ও বাংলা নিয়ন্ত্রণ">English and বাংলা controls</span></div>
                </div>
                <div class="snapshot-row">
                    <span class="snapshot-number" aria-hidden="true">03</span>
                    <div><strong data-en="Two themes" data-bn="দুটি থিম">Two themes</strong><span data-en="System-aware, user-selectable" data-bn="সিস্টেম-সচেতন, ব্যবহারকারী বেছে নিতে পারেন">System-aware, user-selectable</span></div>
                </div>
            </aside>
        </section>

        <section id="principles" class="section" aria-labelledby="principles-title">
            <div class="section-heading">
                <h2 id="principles-title"><span data-en="Principles" data-bn="মূলনীতি">Principles</span></h2>
                <p data-en="A few steady rules keep future screens consistent without making them feel rigid." data-bn="কয়েকটি স্থির নিয়ম ভবিষ্যতের পর্দাগুলোকে একরকম রাখে, তবে অযথা কঠোর করে না।">A few steady rules keep future screens consistent without making them feel rigid.</p>
            </div>
            <div class="principle-grid">
                <article class="panel">
                    <span class="principle-icon" aria-hidden="true">Aa</span>
                    <h3 data-en="Clarity first" data-bn="স্পষ্টতাই আগে">Clarity first</h3>
                    <p data-en="Use direct language, generous spacing, and one clear action at a time." data-bn="সহজ ভাষা, পর্যাপ্ত ফাঁকা জায়গা এবং একবারে একটি স্পষ্ট কাজ ব্যবহার করুন।">Use direct language, generous spacing, and one clear action at a time.</p>
                </article>
                <article class="panel">
                    <span class="principle-icon" aria-hidden="true">⌨</span>
                    <h3 data-en="Accessible by default" data-bn="শুরু থেকেই সহজপ্রবেশ্য">Accessible by default</h3>
                    <p data-en="Semantic structure, visible keyboard focus, and reduced-motion support are part of the base." data-bn="অর্থবহ কাঠামো, কিবোর্ড ফোকাসের দৃশ্যমান চিহ্ন এবং কম অ্যানিমেশন—সবই মূল ভিত্তির অংশ।">Semantic structure, visible keyboard focus, and reduced-motion support are part of the base.</p>
                </article>
                <article class="panel">
                    <span class="principle-icon" aria-hidden="true">◐</span>
                    <h3 data-en="Respect preferences" data-bn="ব্যবহারকারীর পছন্দকে সম্মান">Respect preferences</h3>
                    <p data-en="Remember language and theme locally, and keep the interface useful when storage is unavailable." data-bn="ভাষা ও থিম স্থানীয়ভাবে মনে রাখুন; সংরক্ষণ সুবিধা না থাকলেও ইন্টারফেস কার্যকর রাখুন।">Remember language and theme locally, and keep the interface useful when storage is unavailable.</p>
                </article>
            </div>
        </section>

        <section id="tokens" class="section" aria-labelledby="tokens-title">
            <div class="section-heading">
                <h2 id="tokens-title"><span data-en="Color tokens" data-bn="রঙের টোকেন">Color tokens</span></h2>
                <p data-en="Named choices make contrast and theme updates easier to review." data-bn="নামযুক্ত রঙের পছন্দ কনট্রাস্ট ও থিম পরিবর্তন যাচাই করা সহজ করে।">Named choices make contrast and theme updates easier to review.</p>
            </div>
            <div class="token-grid">
                <article class="panel">
                    <span class="token-swatch swatch-accent" aria-hidden="true"></span>
                    <span class="token-name" data-en="Action" data-bn="প্রধান কাজ">Action</span>
                    <span class="token-value">#1D4ED8</span>
                </article>
                <article class="panel">
                    <span class="token-swatch swatch-ink" aria-hidden="true"></span>
                    <span class="token-name" data-en="Primary text" data-bn="মূল লেখা">Primary text</span>
                    <span class="token-value">#17233A</span>
                </article>
                <article class="panel">
                    <span class="token-swatch swatch-surface" aria-hidden="true"></span>
                    <span class="token-name" data-en="Surface" data-bn="পৃষ্ঠতল">Surface</span>
                    <span class="token-value">#FFFFFF</span>
                </article>
                <article class="panel">
                    <span class="token-swatch swatch-focus" aria-hidden="true"></span>
                    <span class="token-name" data-en="Focus ring" data-bn="ফোকাস চিহ্ন">Focus ring</span>
                    <span class="token-value">#B45309</span>
                </article>
            </div>
        </section>

        <section id="components" class="section" aria-labelledby="components-title">
            <div class="section-heading">
                <h2 id="components-title"><span data-en="Component examples" data-bn="কম্পোনেন্টের উদাহরণ">Component examples</span></h2>
                <p data-en="Reusable patterns keep controls predictable across the product." data-bn="পুনর্ব্যবহারযোগ্য ধরন পণ্যের বিভিন্ন অংশে নিয়ন্ত্রণগুলোকে পরিচিত রাখে।">Reusable patterns keep controls predictable across the product.</p>
            </div>
            <div class="component-grid">
                <article class="panel component-card">
                    <h3 data-en="Buttons" data-bn="বোতাম">Buttons</h3>
                    <p data-en="Clear hierarchy, comfortable tap targets." data-bn="স্পষ্ট গুরুত্বক্রম, চাপ দেওয়ার জন্য স্বাচ্ছন্দ্যময় আকার।">Clear hierarchy, comfortable tap targets.</p>
                    <div class="button-stack">
                        <button class="button button-primary" type="button" data-demo-action><span data-en="Try example" data-bn="উদাহরণ দেখুন">Try example</span></button>
                        <button class="button button-secondary" type="button" data-demo-action><span data-en="Secondary" data-bn="সহায়ক">Secondary</span></button>
                    </div>
                </article>

                <article class="panel component-card">
                    <h3 data-en="Form field" data-bn="ফর্মের ঘর">Form field</h3>
                    <div>
                        <label class="field-label" for="sample-name" data-en="Workspace name" data-bn="কর্মক্ষেত্রের নাম">Workspace name</label>
                        <input class="text-field" id="sample-name" name="sample-name" type="text" value="North Star" readonly aria-describedby="sample-help">
                        <p class="field-help" id="sample-help" data-en="A visible label and help text support clear entry." data-bn="দৃশ্যমান লেবেল ও সহায়ক লেখা স্পষ্টভাবে তথ্য দিতে সাহায্য করে।">A visible label and help text support clear entry.</p>
                    </div>
                </article>

                <article class="panel component-card">
                    <h3 data-en="Status message" data-bn="অবস্থার বার্তা">Status message</h3>
                    <p data-en="Pair color with words, never color alone." data-bn="শুধু রঙ নয়, রঙের সঙ্গে কথাও ব্যবহার করুন।">Pair color with words, never color alone.</p>
                    <div class="status-card">
                        <span class="status-dot" aria-hidden="true">✓</span>
                        <span data-en="Ready — sample status only" data-bn="প্রস্তুত — শুধু নমুনা অবস্থা">Ready — sample status only</span>
                    </div>
                </article>
            </div>
        </section>

        <section id="accessibility" class="section" aria-labelledby="accessibility-title">
            <div class="section-heading">
                <h2 id="accessibility-title"><span data-en="Accessibility baseline" data-bn="অ্যাক্সেসিবিলিটির ভিত্তি">Accessibility baseline</span></h2>
                <p data-en="A practical starting point; each product flow still needs its own review." data-bn="এটি একটি ব্যবহারিক শুরু; প্রতিটি পণ্যপ্রবাহের জন্য আলাদা যাচাই দরকার।">A practical starting point; each product flow still needs its own review.</p>
            </div>
            <div class="accessibility-grid">
                <article class="panel">
                    <h3 data-en="Built into the foundation" data-bn="ভিত্তির মধ্যেই অন্তর্ভুক্ত">Built into the foundation</h3>
                    <ul class="check-list">
                        <li><span class="check-mark" aria-hidden="true">✓</span><span data-en="Skip link, landmarks, and a logical heading order" data-bn="স্কিপ লিংক, পৃষ্ঠার অঞ্চল এবং যুক্তিসংগত শিরোনামক্রম">Skip link, landmarks, and a logical heading order</span></li>
                        <li><span class="check-mark" aria-hidden="true">✓</span><span data-en="Visible focus outlines and keyboard-operable controls" data-bn="দৃশ্যমান ফোকাস চিহ্ন ও কিবোর্ডে ব্যবহারযোগ্য নিয়ন্ত্রণ">Visible focus outlines and keyboard-operable controls</span></li>
                        <li><span class="check-mark" aria-hidden="true">✓</span><span data-en="Reduced-motion support and screen-reader announcements" data-bn="কম অ্যানিমেশনের সমর্থন ও স্ক্রিন-রিডার ঘোষণা">Reduced-motion support and screen-reader announcements</span></li>
                    </ul>
                </article>
                <article class="panel">
                    <h3 data-en="Ready for product review" data-bn="পণ্য যাচাইয়ের জন্য প্রস্তুত">Ready for product review</h3>
                    <ul class="check-list">
                        <li><span class="check-mark" aria-hidden="true">✓</span><span data-en="Theme and language labels update with the selected state" data-bn="নির্বাচিত অবস্থার সঙ্গে থিম ও ভাষার লেবেল বদলায়">Theme and language labels update with the selected state</span></li>
                        <li><span class="check-mark" aria-hidden="true">✓</span><span data-en="Color tokens are paired with readable text and labels" data-bn="রঙের টোকেনের সঙ্গে পাঠযোগ্য লেখা ও লেবেল রয়েছে">Color tokens are paired with readable text and labels</span></li>
                        <li><span class="check-mark" aria-hidden="true">✓</span><span data-en="No remote fonts, scripts, or images are required" data-bn="দূরবর্তী ফন্ট, স্ক্রিপ্ট বা ছবির প্রয়োজন নেই">No remote fonts, scripts, or images are required</span></li>
                    </ul>
                </article>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p><strong>AgentDesk</strong> · <span data-en="Foundation UI preview" data-bn="ভিত্তিমূলক UI নমুনা">Foundation UI preview</span></p>
            <p data-en="Phase 1 has not started." data-bn="ফেজ ১ শুরু হয়নি।">Phase 1 has not started.</p>
        </div>
    </footer>

    <span id="preference-status" class="sr-only" aria-live="polite" aria-atomic="true"></span>
</body>
</html>
