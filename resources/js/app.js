const root = document.documentElement;
const themeButton = document.querySelector('[data-theme-toggle]');
const languageButton = document.querySelector('[data-language-toggle]');
const liveRegion = document.querySelector('#preference-status');
const themeLabel = themeButton?.querySelector('[data-theme-label]');
const languageLabel = languageButton?.querySelector('[data-language-label]');

let currentLocale = 'en';
let currentTheme = 'light';

function announce(message) {
    if (liveRegion) {
        liveRegion.textContent = message;
    }
}

function safeGetPreference(key) {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

function safeSavePreference(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // The controls still work for this page view when storage is unavailable.
    }
}

function updateThemeControl() {
    if (!themeButton) {
        return;
    }

    const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';
    const englishLabel = nextTheme === 'dark' ? 'Dark theme' : 'Light theme';
    const banglaLabel = nextTheme === 'dark' ? 'ডার্ক থিম' : 'লাইট থিম';
    const englishAria = nextTheme === 'dark' ? 'Switch to dark theme' : 'Switch to light theme';
    const banglaAria = nextTheme === 'dark' ? 'ডার্ক থিম চালু করুন' : 'লাইট থিম চালু করুন';

    if (themeLabel) {
        themeLabel.textContent = currentLocale === 'bn' ? banglaLabel : englishLabel;
    }

    themeButton.setAttribute('aria-pressed', String(currentTheme === 'dark'));
    themeButton.setAttribute('aria-label', currentLocale === 'bn' ? banglaAria : englishAria);
}

function setTheme(theme, { persist = true, shouldAnnounce = true } = {}) {
    currentTheme = theme === 'dark' ? 'dark' : 'light';
    root.dataset.theme = currentTheme;
    updateThemeControl();

    if (persist) {
        safeSavePreference('agentdesk-theme', currentTheme);
    }

    if (shouldAnnounce) {
        const message = currentLocale === 'bn'
            ? (currentTheme === 'dark' ? 'ডার্ক থিম চালু হয়েছে।' : 'লাইট থিম চালু হয়েছে।')
            : `${currentTheme === 'dark' ? 'Dark' : 'Light'} theme enabled.`;
        announce(message);
    }
}

function setLocale(locale, { persist = true, shouldAnnounce = true } = {}) {
    currentLocale = locale === 'bn' ? 'bn' : 'en';
    root.lang = currentLocale;

    document.querySelectorAll('[data-en][data-bn]').forEach((element) => {
        const translatedText = element.dataset[currentLocale];
        if (translatedText !== undefined) {
            element.textContent = translatedText;
        }
    });

    document.querySelectorAll('[data-en-aria][data-bn-aria]').forEach((element) => {
        const attribute = currentLocale === 'bn' ? 'data-bn-aria' : 'data-en-aria';
        element.setAttribute('aria-label', element.getAttribute(attribute) ?? '');
    });

    if (languageLabel) {
        languageLabel.textContent = currentLocale === 'bn' ? 'English' : 'বাংলা';
    }

    if (languageButton) {
        languageButton.setAttribute(
            'aria-label',
            currentLocale === 'bn' ? 'ভাষা ইংরেজিতে পরিবর্তন করুন' : 'Change language to Bengali',
        );
    }

    document.title = currentLocale === 'bn'
        ? 'AgentDesk — ডিজাইন ভিত্তি'
        : 'AgentDesk — Design foundation';
    updateThemeControl();

    if (persist) {
        safeSavePreference('agentdesk-locale', currentLocale);
    }

    if (shouldAnnounce) {
        announce(currentLocale === 'bn' ? 'ভাষা বাংলায় পরিবর্তিত হয়েছে।' : 'Language changed to English.');
    }
}

const savedLocale = safeGetPreference('agentdesk-locale');
setLocale(savedLocale === 'bn' ? 'bn' : 'en', { persist: false, shouldAnnounce: false });

const savedTheme = safeGetPreference('agentdesk-theme');
const systemPrefersDark = window.matchMedia?.('(prefers-color-scheme: dark)').matches ?? false;
setTheme(savedTheme === 'dark' || savedTheme === 'light' ? savedTheme : (systemPrefersDark ? 'dark' : 'light'), {
    persist: false,
    shouldAnnounce: false,
});

themeButton?.addEventListener('click', () => {
    setTheme(currentTheme === 'dark' ? 'light' : 'dark');
});

languageButton?.addEventListener('click', () => {
    setLocale(currentLocale === 'bn' ? 'en' : 'bn');
});

document.querySelectorAll('[data-demo-action]').forEach((button) => {
    button.addEventListener('click', () => {
        announce(currentLocale === 'bn'
            ? 'এটি শুধু ডিজাইন সিস্টেমের নমুনা; কোনো তথ্য সংরক্ষণ করা হয়নি।'
            : 'Design-system example only; no data was saved.');
    });
});
