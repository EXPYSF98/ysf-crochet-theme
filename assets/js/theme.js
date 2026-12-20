function ysfInitTheme() {
  // 1. Scroll-down Detection (Silky-smooth transition of brand logo into sticky nav)
  let scrollTicking = false;
  const handleScroll = () => {
    if (!scrollTicking) {
      window.requestAnimationFrame(() => {
        const threshold = window.innerWidth <= 768 ? 40 : 60;
        if (window.scrollY > threshold) {
          document.body.classList.add('is-scrolled');
        } else {
          document.body.classList.remove('is-scrolled');
        }
        scrollTicking = false;
      });
      scrollTicking = true;
    }
  };
  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();

  // 1b. Smooth Scroll for "Springe zu Rezept" buttons
  document.addEventListener('click', (e) => {
    const jumpBtn = e.target.closest('.ysf-top-jump-btn, a[href*="ysf-rc"]');
    if (jumpBtn) {
      const card = document.querySelector('[id^="ysf-rc-"]') || document.querySelector('.ysf-recipe-container');
      if (card) {
        e.preventDefault();
        const headerOffset = 85;
        const cardPos = card.getBoundingClientRect().top + window.pageYOffset - headerOffset;
        window.scrollTo({ top: cardPos, behavior: 'smooth' });
      }
    }
  });

  // 2. Mobile Hamburger Toggle (Clean single-click with debounce protection)
  const hamburger = document.getElementById('menu-toggle');
  const navMenuWrapper = document.getElementById('nav-menu-wrapper');

  if (hamburger && navMenuWrapper && !hamburger.dataset.bound) {
    hamburger.dataset.bound = '1';
    let menuJustToggled = false;

    const closeMenu = () => {
      hamburger.classList.remove('active');
      navMenuWrapper.classList.remove('active');
      hamburger.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('mobile-menu-open');
    };

    const toggleMenu = (e) => {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      menuJustToggled = true;
      setTimeout(() => { menuJustToggled = false; }, 350);

      const isActive = navMenuWrapper.classList.toggle('active');
      hamburger.classList.toggle('active', isActive);
      hamburger.setAttribute('aria-expanded', isActive ? 'true' : 'false');
      document.body.classList.toggle('mobile-menu-open', isActive);
    };

    hamburger.addEventListener('click', toggleMenu);

    // Close on link click
    const links = navMenuWrapper.querySelectorAll('a');
    links.forEach(link => {
      link.addEventListener('click', closeMenu);
    });

    // Close on click outside
    document.addEventListener('click', (e) => {
      if (menuJustToggled) return;
      if (navMenuWrapper.classList.contains('active') && !navMenuWrapper.contains(e.target) && !hamburger.contains(e.target)) {
        closeMenu();
      }
    });

    // Close on Escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && navMenuWrapper.classList.contains('active')) {
        closeMenu();
      }
    });
  }

  // 3. Search Modal Overlay Toggle (Clean single-click with debounce protection)
  const searchToggle = document.getElementById('search-toggle');
  const searchModal = document.getElementById('search-modal');
  const searchClose = document.getElementById('search-close');

  if (searchToggle && searchModal && !searchToggle.dataset.bound) {
    searchToggle.dataset.bound = '1';
    let searchJustOpened = false;

    const openSearch = (e) => {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      searchJustOpened = true;
      setTimeout(() => { searchJustOpened = false; }, 350);
      searchModal.classList.add('active');
      const searchInput = searchModal.querySelector('input[type="search"]');
      if (searchInput) {
        setTimeout(() => searchInput.focus(), 120);
      }
    };

    const closeSearch = (e) => {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      searchModal.classList.remove('active');
    };

    searchToggle.addEventListener('click', openSearch);

    if (searchClose) {
      searchClose.addEventListener('click', closeSearch);
    }

    searchModal.addEventListener('click', (e) => {
      if (searchJustOpened) return;
      if (e.target === searchModal) {
        closeSearch(e);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && searchModal.classList.contains('active')) {
        closeSearch(e);
      }
    });
  }

  // 2. Interactive Recipe Ingredients Checklist
  const ingredientItems = document.querySelectorAll('.recipe-ingredient-item');
  ingredientItems.forEach(item => {
    const checkbox = item.querySelector('input[type="checkbox"]');
    if (checkbox) {
      item.addEventListener('click', (e) => {
        if (e.target !== checkbox) {
          checkbox.checked = !checkbox.checked;
        }
        item.classList.toggle('checked', checkbox.checked);
      });
    }
  });

  // 3. Print Recipe Trigger
  const printBtns = document.querySelectorAll('.js-print-recipe');
  printBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      window.print();
    });
  });

  // 4. Scroll Reveal Observer
  const revealElements = document.querySelectorAll('.reveal');
  if (revealElements.length > 0) {
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, {
      threshold: 0.1,
      rootMargin: '0px 0px -30px 0px'
    });

    revealElements.forEach(el => revealObserver.observe(el));
  }

  // 5. Smooth Scroll for Anchor Links
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const targetId = this.getAttribute('href');
      if (!targetId || targetId === '#') return;

      const targetElement = document.querySelector(targetId);
      if (targetElement) {
        e.preventDefault();
        targetElement.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

  // 6. Automatic Pinterest Hover Button for Post Images (Controlled via Customizer)
  function initPinterestHoverButtons() {
    if (typeof ysf_vars === 'undefined' || ysf_vars.enable_hover_pin !== false) {
      const pinText = (typeof ysf_vars !== 'undefined' && ysf_vars.hover_pin_text) ? ysf_vars.hover_pin_text : 'Save pin';
      const postImages = document.querySelectorAll('.entry-content img, .single-post-hero-img img, .post-card__img');
      const postTitle = document.title;
      const postUrl = window.location.href;

      postImages.forEach(img => {
        if (img.classList.contains('emoji') || img.classList.contains('wp-smiley')) return;
        if (img.width < 140 || img.height < 140) return;
        if (img.closest('.pinterest-pin-wrap')) return;

        const wrap = document.createElement('div');
        wrap.className = 'pinterest-pin-wrap';
        img.parentNode.insertBefore(wrap, img);
        wrap.appendChild(img);

        const pinBtn = document.createElement('a');
        pinBtn.className = 'pinterest-pin-hover-btn';
        pinBtn.href = '#';
        pinBtn.setAttribute('aria-label', pinText);
        pinBtn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="#FFFFFF"><path d="M12 0C5.373 0 0 5.372 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.098.119.112.224.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.631-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146 1.124.347 2.317.535 3.554.535 6.627 0 12-5.373 12-12 0-6.628-5.373-12-12-12z"/></svg> `;
        const pinSpan = document.createElement("span");
        pinSpan.textContent = pinText;
        pinBtn.appendChild(pinSpan);

        pinBtn.addEventListener('click', (e) => {
          e.preventDefault();
          const imgSrc = encodeURIComponent(img.currentSrc || img.src);
          const shareUrl = `https://www.pinterest.com/pin/create/button/?url=${encodeURIComponent(postUrl)}&media=${imgSrc}&description=${encodeURIComponent(postTitle)}`;
          window.open(shareUrl, '_blank', 'width=750,height=600');
        });

        wrap.appendChild(pinBtn);
      });
    }
  }
  initPinterestHoverButtons();

  // 7. AJAX Load More Recipes Handler
  const loadMoreBtn = document.getElementById('ysf-load-more-btn');
  if (loadMoreBtn) {
    let currentPage = 1;
    let isLoading = false;

    loadMoreBtn.addEventListener('click', function(e) {
      e.preventDefault();
      if (isLoading) return;

      const maxPages = parseInt(loadMoreBtn.getAttribute('data-max-pages') || '5', 10);
      if (currentPage >= maxPages) {
        const span = loadMoreBtn.querySelector('span');
        if (span) {
          span.textContent = (typeof ysf_vars !== 'undefined' && ysf_vars.txt_no_more) ? ysf_vars.txt_no_more : 'Alle Rezepte geladen';
        }
        loadMoreBtn.disabled = true;
        loadMoreBtn.style.opacity = '0.6';
        return;
      }

      isLoading = true;
      const btnSpan = loadMoreBtn.querySelector('span');
      const originalText = btnSpan ? btnSpan.textContent : '';
      if (btnSpan) {
        btnSpan.textContent = (typeof ysf_vars !== 'undefined' && ysf_vars.txt_loading) ? ysf_vars.txt_loading : 'Lade weitere Rezepte...';
      }

      const nextPage = currentPage + 1;
      const formData = new FormData();
      formData.append('action', 'ysf_load_more_posts');
      formData.append('page', nextPage);

      const ajaxUrl = (typeof ysf_vars !== 'undefined' && ysf_vars.ajax_url) ? ysf_vars.ajax_url : '/wp-admin/admin-ajax.php';

      fetch(ajaxUrl, {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        isLoading = false;
        if (data.success && data.data.html) {
          const grid = document.querySelector('.latest__grid');
          if (grid) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = data.data.html;

            const newCards = Array.from(tempDiv.children);
            newCards.forEach(card => {
              card.classList.add('reveal', 'visible');
              grid.appendChild(card);
            });

            // Re-bind Pinterest Hover Buttons on new images
            initPinterestHoverButtons();
          }

          currentPage++;
          loadMoreBtn.setAttribute('data-page', currentPage);

          if (!data.data.has_more || currentPage >= maxPages) {
            if (btnSpan) {
              btnSpan.textContent = (typeof ysf_vars !== 'undefined' && ysf_vars.txt_no_more) ? ysf_vars.txt_no_more : 'Alle Rezepte geladen';
            }
            loadMoreBtn.disabled = true;
            loadMoreBtn.style.opacity = '0.6';
          } else {
            if (btnSpan) {
              btnSpan.textContent = originalText;
            }
          }
        } else {
          if (btnSpan) btnSpan.textContent = originalText;
        }
      })
      .catch(err => {
        isLoading = false;
        console.error('Error loading more recipes:', err);
        if (btnSpan) btnSpan.textContent = originalText;
      });
    });
  }

  // 8. Magazine Hero Slider (Matching Reference Image)
  const magSlider = document.getElementById('mag-hero-slider');
  if (magSlider) {
    const slides = magSlider.querySelectorAll('.mag-slide');
    const prevBtn = document.getElementById('mag-prev-btn');
    const nextBtn = document.getElementById('mag-next-btn');
    const totalSlides = slides.length;

    let currentIndex = 0;
    let autoPlayTimer = null;
    const intervalTime = 4500; // 4.5s auto rotation

    function goToSlide(index) {
      if (index < 0) {
        index = totalSlides - 1;
      } else if (index >= totalSlides) {
        index = 0;
      }
      currentIndex = index;

      slides.forEach((slide, i) => {
        slide.classList.toggle('active', i === currentIndex);
      });
    }

    function startAutoPlay() {
      stopAutoPlay();
      autoPlayTimer = setInterval(() => {
        goToSlide(currentIndex + 1);
      }, intervalTime);
    }

    function stopAutoPlay() {
      if (autoPlayTimer) {
        clearInterval(autoPlayTimer);
        autoPlayTimer = null;
      }
    }

    // Prev / Next Arrows
    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        goToSlide(currentIndex - 1);
        startAutoPlay();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        goToSlide(currentIndex + 1);
        startAutoPlay();
      });
    }

    // Pause on hover
    magSlider.addEventListener('mouseenter', stopAutoPlay);
    magSlider.addEventListener('mouseleave', startAutoPlay);

    // Start auto rotation
    if (totalSlides > 1) {
      startAutoPlay();
    }
  }
}

// Run immediately if DOM is interactive/ready, or on DOMContentLoaded
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', ysfInitTheme);
} else {
  ysfInitTheme();
}

	// Cookie Banner Logic
	var cookieBanner = document.getElementById('ysf-cookie-banner');
	var cookieBtn = document.getElementById('ysf-cookie-accept');
	
	if (cookieBanner && cookieBtn) {
		if (document.cookie.indexOf('ysf_cookie_consent=1') === -1) {
			setTimeout(function() {
				cookieBanner.classList.add('show');
			}, 1000);
		}
		
		cookieBtn.addEventListener('click', function() {
			var d = new Date();
			d.setTime(d.getTime() + (365*24*60*60*1000));
			document.cookie = 'ysf_cookie_consent=1; expires=' + d.toUTCString() + '; path=/';
			cookieBanner.classList.remove('show');
		});
	}
