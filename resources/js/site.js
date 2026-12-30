// Interactions and motion for the public website. Dependency-free so pages stay light.
// Pages are swapped by Livewire's navigation (no full reload), so page features are set
// up again after every swap by initPage(), and cleaned up before the next one.

import { alertStyle, loadSweetAlert } from './alerts';

const root = document.documentElement;
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let cleanups = [];

const onCleanup = (callback) => cleanups.push(callback);

// ---------- Set up once for the whole visit ----------

// Header turns solid after scrolling, and a thin bar shows how far down the page you are
let ticking = false;
let header = null;
let progressBar = null;
let scrollRange = 0;

// Measured only when the page changes size, so scrolling itself has almost nothing to work out
const measure = () => {
    scrollRange = root.scrollHeight - window.innerHeight;
};

const onScroll = () => {
    const scrolled = window.scrollY;

    header?.classList.toggle('is-solid', scrolled > 24);

    if (progressBar) {
        progressBar.style.transform = `scaleX(${scrollRange > 0 ? Math.min(scrolled / scrollRange, 1).toFixed(4) : 0})`;
    }

    ticking = false;
};

const initScroll = () => {
    header = document.querySelector('.site-header');
    progressBar = document.querySelector('.progress');
    measure();
    onScroll();

    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(measure);
        observer.observe(document.body);
        onCleanup(() => observer.disconnect());
    }
};

window.addEventListener('resize', measure, { passive: true });

window.addEventListener('scroll', () => {
    if (! ticking) {
        window.requestAnimationFrame(onScroll);
        ticking = true;
    }
}, { passive: true });

const setMenu = (open) => {
    root.classList.toggle('menu-open', open);
    document.querySelector('[data-menu-toggle]')?.setAttribute('aria-expanded', String(open));
};

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setMenu(false);
    }
});

// Cookie consent: Google Analytics, Google Ads and AdSense load only after the visitor accepts.
// Tag Manager loads for everyone, without cookies until they accept.
const googleTag = (name) => document.querySelector(`meta[name="${name}"]`);

// Ads are a new thing to agree to, so an older "yes" for statistics alone does not cover them
const consentKey = () => (googleTag('tag-manager-id') || googleTag('google-ads-id') || googleTag('adsense-client') ? 'sdl-cookie-consent-ads' : 'sdl-cookie-consent');
let analyticsLoaded = false;
let adsenseLoaded = false;

const getConsent = () => {
    try {
        return localStorage.getItem(consentKey());
    } catch (error) {
        return null;
    }
};

const addScript = (src, attributes = {}) => {
    const script = document.createElement('script');
    script.async = true;
    script.src = src;
    Object.assign(script, attributes);
    document.head.append(script);
};

const loadAnalytics = () => {
    const ids = [googleTag('analytics-id')?.content, googleTag('google-ads-id')?.content].filter(Boolean);

    if (! ids.length || analyticsLoaded) {
        return;
    }

    analyticsLoaded = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    ids.forEach((id) => window.gtag('config', id));
    addScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ids[0])}`);
};

// Tag Manager itself is in the page's head; the visitor's answer decides if it may use cookies
const setTagManagerCookies = (allowed) => {
    if (! googleTag('tag-manager-id') || typeof window.gtag !== 'function') {
        return;
    }

    const choice = allowed ? 'granted' : 'denied';

    window.gtag('consent', 'update', { ad_storage: choice, ad_user_data: choice, ad_personalization: choice, analytics_storage: choice });
    window.gtag('set', 'ads_data_redaction', ! allowed);
};

// Fill the ad under a blog article
const loadAds = () => {
    const client = googleTag('adsense-client')?.content;
    const places = document.querySelectorAll('[data-ad][hidden]');

    if (! client || ! places.length) {
        return;
    }

    if (! adsenseLoaded) {
        adsenseLoaded = true;
        addScript(`https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(client)}`, { crossOrigin: 'anonymous' });
    }

    places.forEach((place) => {
        place.hidden = false;
        (window.adsbygoogle = window.adsbygoogle || []).push({});
    });
};

const loadGoogle = () => {
    loadAnalytics();
    loadAds();
};

// A quote request or booked call: tell Analytics and Google Ads that an ad or page worked
window.addEventListener('lead-sent', () => {
    // In Tag Manager, use a "Custom Event" trigger named lead_sent
    if (googleTag('tag-manager-id')) {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event: 'lead_sent' });
    }

    if (typeof window.gtag !== 'function') {
        return;
    }

    const ads = googleTag('google-ads-id');

    if (googleTag('analytics-id')) {
        window.gtag('event', 'generate_lead');
    }

    if (ads?.dataset.label) {
        window.gtag('event', 'conversion', { send_to: `${ads.content}/${ads.dataset.label}` });
    }
});

// Thank-you pop-up after a form is sent. The files are fetched when someone starts filling in a form.
document.addEventListener('focusin', (event) => {
    if (event.target.closest('form')) {
        loadSweetAlert().catch(() => {});
    }
});

window.addEventListener('site-alert', async (event) => {
    try {
        const Swal = await loadSweetAlert();

        Swal.fire({ ...alertStyle(), icon: 'success', title: event.detail.title, text: event.detail.text, confirmButtonText: 'OK' });
    } catch (error) {
        // The form shows its own thank-you message too, so nothing is lost.
    }
});

const setCookieBanner = (visible) => {
    const banner = document.querySelector('[data-cookie-banner]');

    if (banner) {
        banner.hidden = ! visible;
    }
};

// Section links (Services, Contact...) scroll smoothly and keep the address clean, without "#services"
const cleanAddress = () => {
    history.replaceState(history.state, '', location.pathname + location.search);
};

const goToSection = (id, behavior) => {
    const section = document.getElementById(id);

    if (! section) {
        return false;
    }

    section.scrollIntoView({ behavior });

    // Keyboard and screen reader users carry on from the section too
    section.setAttribute('tabindex', '-1');
    section.focus({ preventScroll: true });

    return true;
};

// The section a link points to, whether it is still in the address or was moved out by tidyLinks()
const sectionOf = (link) => link.dataset.section || link.hash.slice(1);

// Take "#services" out of the links themselves, so it never shows, not even while a page is loading.
// The page still comes with ordinary links, which work without JavaScript.
const tidyLinks = () => {
    document.querySelectorAll('a[href*="#"]').forEach((link) => {
        if (link.host === location.host && link.hash.length > 1) {
            link.dataset.section = link.hash.slice(1);
            link.setAttribute('href', link.pathname + link.search);
        }
    });
};

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-section], a[href*="#"]');

    if (! link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || link.target === '_blank') {
        return;
    }

    if (link.host !== location.host || link.pathname !== location.pathname || ! sectionOf(link)) {
        return;
    }

    setMenu(false);

    if (goToSection(sectionOf(link), reduceMotion ? 'auto' : 'smooth')) {
        event.preventDefault();
    }
});

// Remember which section was asked for when a link opens the home page from another page
let wantedSection = '';

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');

    if (link) {
        wantedSection = link.host === location.host && link.pathname !== location.pathname ? sectionOf(link) : '';
    }
}, true);

// Arriving from another page at a section: go there, then tidy the address
const openSection = () => {
    const id = location.hash.slice(1) || wantedSection;
    wantedSection = '';

    if (! id || ! goToSection(id, 'auto')) {
        return;
    }

    cleanAddress();

    // Livewire puts a new page at the top, so line up again once it has finished
    requestAnimationFrame(() => document.getElementById(id)?.scrollIntoView({ behavior: 'auto' }));

    // Pictures and fonts can still move things while the page loads, so line up once more
    if (document.readyState !== 'complete') {
        const landed = window.scrollY;

        window.addEventListener('load', () => {
            if (Math.abs(window.scrollY - landed) < 4) {
                document.getElementById(id)?.scrollIntoView();
            }
        }, { once: true });
    }
};

document.addEventListener('click', (event) => {
    const choice = event.target.closest('[data-cookie-choice]');

    if (choice) {
        try {
            localStorage.setItem(consentKey(), choice.dataset.cookieChoice);
        } catch (error) {
            // Without storage the choice lasts for this visit only.
        }

        setCookieBanner(false);
        setTagManagerCookies(choice.dataset.cookieChoice === 'accepted');

        if (choice.dataset.cookieChoice === 'accepted') {
            loadGoogle();
        }

        return;
    }

    if (event.target.closest('[data-cookie-settings]')) {
        setCookieBanner(true);

        return;
    }

    // Light / dark switch, remembered on this device. It uses the same saved setting as the
    // admin and client account pages (Flux), so every page shows the same mode.
    if (event.target.closest('[data-theme-toggle]')) {
        const current = root.dataset.theme
            || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        const next = current === 'dark' ? 'light' : 'dark';

        root.dataset.theme = next;

        try {
            localStorage.setItem('flux.appearance', next);
        } catch (error) {
            // Storage can be blocked; the switch still works for this visit.
        }

        return;
    }

    // Mobile menu
    if (event.target.closest('[data-menu-toggle]')) {
        setMenu(! root.classList.contains('menu-open'));

        return;
    }

    if (event.target.closest('.mobile-menu a')) {
        setMenu(false);
    }

    // "Get a quote" on a service card picks that service in the form
    const pick = event.target.closest('[data-pick-service]');
    const select = document.getElementById('q-type');

    if (pick && select) {
        const option = [...select.options].find((item) => item.value === pick.dataset.pickService);

        if (option) {
            select.value = option.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            select.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    // Copy buttons, with a fallback that selects the text
    const copy = event.target.closest('[data-copy]');

    if (copy) {
        const target = document.getElementById(copy.dataset.copy);
        const text = target.textContent.trim();
        const done = () => {
            copy.textContent = 'Copied';
            setTimeout(() => { copy.textContent = 'Copy'; }, 1600);
        };
        const selectText = () => {
            const range = document.createRange();
            range.selectNodeContents(target);
            const selection = getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(selectText);
        } else {
            selectText();
        }
    }
});

// A soft light that follows the pointer across cards
document.addEventListener('pointermove', (event) => {
    const card = event.pointerType === 'mouse' ? event.target.closest?.('.card, .work-card') : null;

    if (card) {
        const box = card.getBoundingClientRect();
        card.style.setProperty('--x', `${event.clientX - box.left}px`);
        card.style.setProperty('--y', `${event.clientY - box.top}px`);
        card.style.setProperty('--tilt-y', `${(((event.clientX - box.left) / box.width) * 2 - 1) * 5}deg`);
        card.style.setProperty('--tilt-x', `${(1 - ((event.clientY - box.top) / box.height) * 2) * 5}deg`);
    }

    // and one that follows it across the dark top of each page
    const top = event.pointerType === 'mouse' ? event.target.closest?.('.hero, .page-hero') : null;
    const light = top?.querySelector('.hero__bg');

    if (light) {
        const box = top.getBoundingClientRect();
        light.classList.add('has-light');
        light.style.setProperty('--light-x', `${event.clientX - box.left}px`);
        light.style.setProperty('--light-y', `${event.clientY - box.top}px`);
    }
}, { passive: true });

// ---------- Set up for each page ----------

// Count a number up from zero, keeping any text around it ("16 s → 0.7 s" counts the 0.7)
const countUp = (element) => {
    const text = element.textContent;
    const matches = [...text.matchAll(/\d[\d,]*(?:\.\d+)?/g)];
    const last = matches.at(-1);

    if (! last || reduceMotion) {
        return;
    }

    const raw = last[0];
    const target = parseFloat(raw.replace(/,/g, ''));
    const decimals = raw.includes('.') ? raw.split('.')[1].length : 0;
    const before = text.slice(0, last.index);
    const after = text.slice(last.index + raw.length);
    const start = performance.now();
    const duration = 1400;

    const frame = (now) => {
        const progressed = Math.max(0, Math.min((now - start) / duration, 1));
        const eased = 1 - Math.pow(1 - progressed, 3);
        const value = (target * eased).toFixed(decimals);
        const formatted = raw.includes(',') ? Number(value).toLocaleString('en-NG', { minimumFractionDigits: decimals }) : value;

        element.textContent = before + formatted + after;

        if (progressed < 1) {
            requestAnimationFrame(frame);
        } else {
            element.textContent = text;
        }
    };

    requestAnimationFrame(frame);
};

// Fill the PageSpeed score rings
const fillRing = (arc) => {
    const length = 2 * Math.PI * 32;
    arc.style.strokeDashoffset = length * (1 - Number(arc.dataset.score || 0) / 100);
};

const initRotators = () => {
    document.querySelectorAll('[data-rotate]').forEach((rotator) => {
        const words = JSON.parse(rotator.dataset.rotate || '[]');
        const word = rotator.querySelector('.rotator__word');

        if (reduceMotion || words.length < 2 || ! word) {
            return;
        }

        let index = 0;

        const timer = setInterval(() => {
            index = (index + 1) % words.length;
            word.classList.add('is-out');

            setTimeout(() => {
                word.textContent = words[index];
                word.classList.remove('is-out');
                word.classList.add('is-in');
                void word.offsetWidth;
                word.classList.remove('is-in');
            }, 450);
        }, 2600);

        onCleanup(() => clearInterval(timer));
    });
};

// Split section headings into words, so they can rise one after the other
const splitHeadings = () => {
    document.querySelectorAll('.section-head h2, .about__body h2, .features h2, .cta h2').forEach((heading) => {
        if (heading.children.length || heading.classList.contains('words')) {
            return;
        }

        const words = heading.textContent.trim().split(/\s+/);

        heading.textContent = '';
        heading.classList.add('words');

        words.forEach((text, index) => {
            const word = document.createElement('span');
            const inner = document.createElement('span');
            word.className = 'word';
            inner.textContent = text;
            inner.style.setProperty('--n', index);
            word.append(inner);
            heading.append(word, index < words.length - 1 ? ' ' : '');
        });
    });
};

const initReveal = () => {
    if (! reduceMotion && 'IntersectionObserver' in window) {
        splitHeadings();
    }

    const targets = document.querySelectorAll('[data-reveal], [data-count], .score__arc, .steps, .words, [data-letters]');

    if (! ('IntersectionObserver' in window) || reduceMotion) {
        targets.forEach((element) => element.classList.add('is-visible'));
        document.querySelectorAll('.score__arc').forEach(fillRing);

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (! entry.isIntersecting) {
                return;
            }

            const element = entry.target;

            element.classList.add('is-visible');
            setTimeout(() => element.classList.add('is-done'), 1600);

            if (element.hasAttribute('data-count')) {
                countUp(element);
            }

            if (element.classList.contains('score__arc')) {
                fillRing(element);
            }

            observer.unobserve(element);
        });
    }, { rootMargin: '0px 0px -5% 0px', threshold: 0 });

    targets.forEach((element) => observer.observe(element));
    onCleanup(() => observer.disconnect());
};

// The small website in "How we work" builds itself each time it comes into view:
// chat, quote, build, launch. It plays once, then rests on the finished website.
const initBuild = () => {
    const scene = document.querySelector('[data-build]');

    if (! scene || reduceMotion || ! ('IntersectionObserver' in window)) {
        return;
    }

    const steps = [...document.querySelectorAll('#process .step')];
    const durations = [2900, 2500, 2500];
    let timer = null;

    const show = (stage) => {
        scene.dataset.stage = stage;
        // With more or fewer than four steps the scene no longer lines up, so nothing is highlighted
        steps.forEach((step, index) => step.classList.toggle('is-current', steps.length === 4 && index === stage));

        if (stage < 3) {
            timer = setTimeout(() => show(stage + 1), durations[stage]);
        }
    };

    const stop = () => {
        clearTimeout(timer);
        steps.forEach((step) => step.classList.remove('is-current'));
    };

    const observer = new IntersectionObserver(([entry]) => {
        stop();

        if (entry.isIntersecting) {
            show(0);
        }
    }, { threshold: .35 });

    observer.observe(scene);
    onCleanup(() => {
        observer.disconnect();
        stop();
        scene.dataset.stage = 3;
    });
};

// Only one question open at a time
const initFaq = () => {
    document.querySelectorAll('.faq details').forEach((item, _, all) => {
        item.addEventListener('toggle', () => {
            if (item.open) {
                all.forEach((other) => {
                    if (other !== item) {
                        other.open = false;
                    }
                });
            }
        });
    });
};

// Live preview of a project's website, scaled to fit, as a desktop or a phone
const initLivePreviews = () => {
    document.querySelectorAll('[data-live-preview]').forEach((preview) => {
        const viewport = preview.querySelector('.live__viewport');
        const frame = preview.querySelector('.live__frame');
        const shot = preview.querySelector('.live__shot');
        const sizes = { desktop: [1280, 800], phone: [390, 780] };

        const layout = () => {
            const [width, height] = sizes[preview.dataset.mode] || sizes.desktop;
            const available = viewport.clientWidth;
            const scale = Math.min(1, available / width);

            if (frame) {
                viewport.style.setProperty('--live-scale', scale);
                viewport.style.setProperty('--live-width', `${width}px`);
                viewport.style.setProperty('--live-frame-height', `${height}px`);
                viewport.style.setProperty('--live-left', `${Math.max(0, (available - width * scale) / 2)}px`);
                viewport.style.setProperty('--live-height', `${Math.round(height * scale)}px`);
            } else if (shot) {
                viewport.style.setProperty('--live-height', 'auto');
            }
        };

        preview.querySelectorAll('[data-live-mode]').forEach((button) => {
            button.addEventListener('click', () => {
                preview.dataset.mode = button.dataset.liveMode;
                preview.querySelectorAll('[data-live-mode]').forEach((other) => {
                    other.classList.toggle('is-active', other === button);
                    other.setAttribute('aria-pressed', String(other === button));
                });

                if (shot) {
                    shot.src = shot.dataset[button.dataset.liveMode] || shot.src;
                }

                layout();
            });
        });

        layout();
        window.addEventListener('resize', layout, { passive: true });
        onCleanup(() => window.removeEventListener('resize', layout));
    });
};

// Tap-to-enlarge screenshot viewer
const initLightbox = () => {
    const lightbox = document.querySelector('[data-lightbox]');

    if (! lightbox) {
        return;
    }

    const triggers = [...document.querySelectorAll('[data-lightbox-src]')];
    const image = lightbox.querySelector('img');
    const count = lightbox.querySelector('[data-lightbox-count]');
    let index = 0;

    const show = (next) => {
        index = (next + triggers.length) % triggers.length;
        image.src = triggers[index].dataset.lightboxSrc;
        image.alt = triggers[index].dataset.lightboxAlt || '';
        count.textContent = `${index + 1} / ${triggers.length}`;
    };

    triggers.forEach((trigger, position) => {
        trigger.addEventListener('click', () => {
            show(position);
            lightbox.showModal();
        });
    });

    lightbox.querySelector('[data-lightbox-close]').addEventListener('click', () => lightbox.close());
    lightbox.querySelector('[data-lightbox-prev]').addEventListener('click', () => show(index - 1));
    lightbox.querySelector('[data-lightbox-next]').addEventListener('click', () => show(index + 1));

    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox || event.target.matches('.lightbox__stage')) {
            lightbox.close();
        }
    });

    lightbox.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            show(index - 1);
        } else if (event.key === 'ArrowRight') {
            show(index + 1);
        }
    });

    // Swipe left / right on phones
    let startX = null;

    lightbox.addEventListener('touchstart', (event) => { startX = event.touches[0].clientX; }, { passive: true });
    lightbox.addEventListener('touchend', (event) => {
        if (startX === null) {
            return;
        }

        const distance = event.changedTouches[0].clientX - startX;

        if (Math.abs(distance) > 50) {
            show(distance < 0 ? index + 1 : index - 1);
        }

        startX = null;
    });
};

const initPage = () => {
    const main = document.getElementById('main');

    // Run once per page: the marker lives on <main>, which is replaced on every navigation.
    if (! main || main.dataset.ready) {
        return;
    }

    main.dataset.ready = '1';
    setMenu(false);

    const consent = getConsent();

    if (consent === 'accepted') {
        loadGoogle();
    }

    setCookieBanner(consent === null && analyticsLoaded === false);
    tidyLinks();
    initScroll();
    initRotators();
    initReveal();
    initBuild();
    initFaq();
    initLivePreviews();
    initLightbox();
    openSection();
};

// Livewire's navigation replaces the <html> attributes with the server's, which have no
// saved mode, so put the visitor's light / dark choice (and the "js" flag) back before the new page shows.
const applySavedTheme = () => {
    let theme = null;

    root.classList.add('js');

    try {
        theme = localStorage.getItem('flux.appearance');
    } catch (error) {
        // Storage can be blocked; fall back to the device setting.
    }

    if (theme === 'light' || theme === 'dark') {
        root.dataset.theme = theme;
    } else {
        delete root.dataset.theme;
    }
};

document.addEventListener('livewire:navigating', (event) => {
    cleanups.forEach((cleanup) => cleanup());
    cleanups = [];

    event.detail?.onSwap?.(applySavedTheme);
});

document.addEventListener('livewire:navigated', applySavedTheme);

let firstPage = true;

document.addEventListener('livewire:navigated', () => {
    initPage();

    // Count each page change in visitor statistics (the first page is counted by the tag itself)
    if (! firstPage && typeof window.gtag === 'function') {
        window.gtag('event', 'page_view', { page_location: location.href, page_title: document.title });
    }

    firstPage = false;
});

initPage();
