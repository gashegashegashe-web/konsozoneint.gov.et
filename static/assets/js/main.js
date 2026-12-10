/**
 * Konso Zone Innovation & Technology Office
 * Vanilla JavaScript Frontend Enhancements
 */

function openResearchModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal && window.bootstrap) {
    window.bootstrap.Modal.getOrCreateInstance(modal).show();
  }
}

const researchModalByLink = {
  contact: 'contactModal',
  proposal: 'proposalModal',
  paper: 'paperModal',
  innovation: 'ideaModal'
};
const requestedResearchModal = new URLSearchParams(window.location.search).get('open');
const requestedResearchModalId = researchModalByLink[requestedResearchModal];

if (requestedResearchModalId) {
  const showRequestedResearchModal = () => {
    if (requestedResearchModal !== 'contact') {
      const submissionButton = document.querySelector(`[data-bs-target="#${requestedResearchModalId}"]`);
      if (!submissionButton || submissionButton.disabled) return;
    }

    openResearchModal(requestedResearchModalId);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', showRequestedResearchModal, { once: true });
  } else {
    showRequestedResearchModal();
  }
}

document.addEventListener('DOMContentLoaded', function () {

  const homeGalleryCarousel = document.querySelector('[data-home-gallery-carousel]');
  if (homeGalleryCarousel) {
    const track = homeGalleryCarousel.querySelector('[data-home-gallery-track]');
    const slides = Array.from(homeGalleryCarousel.querySelectorAll('.home-gallery-slide'));

    if (track && slides.length > 1) {
      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      let activeSlide = 0;
      let pointerInside = false;
      let focusInside = false;
      let autoAdvanceTimer;

      const showSlide = index => {
        activeSlide = (index + slides.length) % slides.length;
        track.style.transform = `translateX(-${activeSlide * 100 / slides.length}%)`;
        slides.forEach((slide, slideIndex) => {
          slide.setAttribute('aria-hidden', String(slideIndex !== activeSlide));
        });
      };

      const updateAutoAdvance = () => {
        window.clearInterval(autoAdvanceTimer);
        if (!reducedMotion && !pointerInside && !focusInside && !document.hidden) {
          autoAdvanceTimer = window.setInterval(() => showSlide(activeSlide + 1), 4000);
        }
      };

      homeGalleryCarousel.addEventListener('mouseenter', () => {
        pointerInside = true;
        updateAutoAdvance();
      });
      homeGalleryCarousel.addEventListener('mouseleave', () => {
        pointerInside = false;
        updateAutoAdvance();
      });
      homeGalleryCarousel.addEventListener('focusin', () => {
        focusInside = true;
        updateAutoAdvance();
      });
      homeGalleryCarousel.addEventListener('focusout', event => {
        if (!homeGalleryCarousel.contains(event.relatedTarget)) {
          focusInside = false;
          updateAutoAdvance();
        }
      });
      document.addEventListener('visibilitychange', updateAutoAdvance);

      showSlide(activeSlide);
      updateAutoAdvance();
    }
  }

  // 1. Smooth Scrolling for Homepage Anchor Links
  const anchorLinks = document.querySelectorAll('a[href^="#"]');
  anchorLinks.forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const targetId = this.getAttribute('href');
      if (targetId.length > 1 && document.querySelector(targetId)) {
        e.preventDefault();
        const targetElement = document.querySelector(targetId);
        const navHeight = document.querySelector('.navbar')?.offsetHeight || 70;
        const targetPosition = targetElement.getBoundingClientRect().top + window.pageYOffset - navHeight;
        window.scrollTo({
          top: targetPosition,
          behavior: 'smooth'
        });
      }
    });
  });

  // 2. Client-side Category Filter for Technologies & Projects
  const filterButtons = document.querySelectorAll('.filter-btn');
  const filterItems = document.querySelectorAll('.filter-item');

  filterButtons.forEach(btn => {
    btn.addEventListener('click', function () {
      filterButtons.forEach(b => b.classList.remove('active', 'btn-primary'));
      filterButtons.forEach(b => b.classList.add('btn-outline-primary'));
      this.classList.remove('btn-outline-primary');
      this.classList.add('active', 'btn-primary');

      const filterValue = this.getAttribute('data-filter');

      filterItems.forEach(item => {
        const itemCategory = item.getAttribute('data-category');
        if (filterValue === 'all' || itemCategory === filterValue) {
          item.style.display = 'block';
        } else {
          item.style.display = 'none';
        }
      });
    });
  });

  // 3. Search Bar Live Filtering for Technologies
  const searchInput = document.getElementById('techSearchInput');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const query = this.value.toLowerCase().trim();
      const techCards = document.querySelectorAll('.tech-search-item');

      techCards.forEach(card => {
        const title = card.querySelector('.tech-title')?.textContent.toLowerCase() || '';
        const desc = card.querySelector('.tech-desc')?.textContent.toLowerCase() || '';
        const cat = card.querySelector('.tech-cat')?.textContent.toLowerCase() || '';

        if (title.includes(query) || desc.includes(query) || cat.includes(query)) {
          card.style.display = 'block';
        } else {
          card.style.display = 'none';
        }
      });
    });
  }

  // 4. Form Validation Helper
  const forms = document.querySelectorAll('.needs-validation');
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    }, false);
  });

  const homeSlides = Array.from(document.querySelectorAll('[data-home-slide]'));
  const homeSlidePrevious = document.querySelector('[data-home-previous]');
  const homeSlideNext = document.querySelector('[data-home-next]');
  const homeSlideOverview = document.querySelector('[data-home-overview]');
  const homeSlideDescription = document.querySelector('[data-home-description]');
  const homeAutoButton = document.querySelector('[data-home-autoplay]');
  if (homeSlides.length) {
    let activeSlide = homeSlides.findIndex(slide => slide.classList.contains('is-active'));
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let autoAdvance = !reducedMotion;
    if (activeSlide < 0) activeSlide = 0;

    const showSlide = index => {
      activeSlide = (index + homeSlides.length) % homeSlides.length;
      homeSlides.forEach((slide, slideIndex) => {
        const isActive = slideIndex === activeSlide;
        slide.classList.toggle('is-active', isActive);
        slide.hidden = !isActive;
        slide.setAttribute('aria-hidden', String(!isActive));
      });
      if (homeSlideOverview) {
        homeSlideOverview.textContent = homeSlides[activeSlide].dataset.homeCaption;
      }
      if (homeSlideDescription) {
        homeSlideDescription.textContent = homeSlides[activeSlide].dataset.homeSlideDescription;
      }
    };

    homeSlidePrevious?.addEventListener('click', () => showSlide(activeSlide - 1));
    homeSlideNext?.addEventListener('click', () => showSlide(activeSlide + 1));

    if (homeAutoButton) {
      homeAutoButton.setAttribute('aria-pressed', String(autoAdvance));
      homeAutoButton.innerHTML = autoAdvance
        ? '<i class="bi bi-pause-fill" aria-hidden="true"></i> Auto'
        : '<i class="bi bi-play-fill" aria-hidden="true"></i> Auto';
      homeAutoButton.addEventListener('click', () => {
        autoAdvance = !autoAdvance;
        homeAutoButton.setAttribute('aria-pressed', String(autoAdvance));
        homeAutoButton.innerHTML = autoAdvance
          ? '<i class="bi bi-pause-fill" aria-hidden="true"></i> Auto'
          : '<i class="bi bi-play-fill" aria-hidden="true"></i> Auto';
      });
    }
    if (autoAdvance) {
      window.setInterval(() => showSlide(activeSlide + 1), 7000);
    }
  }

  const withUsSlides = Array.from(document.querySelectorAll('[data-with-us-slide]'));
  const withUsButtons = Array.from(document.querySelectorAll('[data-with-us-go]'));
  if (withUsSlides.length) {
    let activeWithUsSlide = withUsSlides.findIndex(slide => slide.classList.contains('is-active'));
    if (activeWithUsSlide < 0) activeWithUsSlide = 0;

    const showWithUsSlide = index => {
      activeWithUsSlide = (index + withUsSlides.length) % withUsSlides.length;
      withUsSlides.forEach((slide, slideIndex) => {
        const isActive = slideIndex === activeWithUsSlide;
        slide.classList.toggle('is-active', isActive);
        slide.hidden = !isActive;
        slide.setAttribute('aria-hidden', String(!isActive));
      });
      withUsButtons.forEach((button, buttonIndex) => {
        const isActive = buttonIndex === activeWithUsSlide;
        button.classList.toggle('is-active', isActive);
        button.setAttribute('aria-current', String(isActive));
      });
    };

    document.querySelector('[data-with-us-previous]')?.addEventListener('click', () => showWithUsSlide(activeWithUsSlide - 1));
    document.querySelector('[data-with-us-next]')?.addEventListener('click', () => showWithUsSlide(activeWithUsSlide + 1));
    withUsButtons.forEach(button => {
      button.addEventListener('click', () => showWithUsSlide(Number(button.dataset.withUsGo)));
    });

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      window.setInterval(() => showWithUsSlide(activeWithUsSlide + 1), 7000);
    }
  }

  const homeFeedTabs = document.querySelectorAll('[data-home-feed-tab]');
  const homeFeedPanels = document.querySelectorAll('[data-home-feed-panel]');
  homeFeedTabs.forEach(tab => {
    tab.addEventListener('click', () => {
      const selectedFeed = tab.dataset.homeFeedTab;
      homeFeedTabs.forEach(feedTab => {
        const isSelected = feedTab === tab;
        feedTab.classList.toggle('is-active', isSelected);
        feedTab.setAttribute('aria-selected', String(isSelected));
      });
      homeFeedPanels.forEach(panel => {
        const isSelected = panel.dataset.homeFeedPanel === selectedFeed;
        panel.hidden = !isSelected;
        panel.classList.toggle('is-active', isSelected);
      });
    });
  });
});
