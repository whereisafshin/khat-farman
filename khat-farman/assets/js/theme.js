(function () {
	'use strict';

	var data = window.kfData || {};
	var i18n = data.i18n || {};

	function $(selector, context) {
		return (context || document).querySelector(selector);
	}

	function $$(selector, context) {
		return Array.prototype.slice.call((context || document).querySelectorAll(selector));
	}

	function initLatestTopics() {
		var section = $('#kf-latest');
		if (!section || !window.fetch || !window.AbortController || !history.pushState) {
			return;
		}

		var topics = $('.latest-topics', section);
		var results = $('[data-latest-results]', section);
		var status = $('.latest-status', section);
		var pending;
		var renderedSearch = location.search;

		function load(url, fromHistory) {
			if (pending) {
				pending.abort();
			}

			var request = new AbortController();
			pending = request;
			results.setAttribute('aria-busy', 'true');
			status.classList.add('screen-reader-text');
			status.textContent = '';

			fetch(url, { signal: request.signal })
				.then(function (response) {
					if (!response.ok) {
						throw new Error('Latest articles request failed');
					}
					return response.text();
				})
				.then(function (html) {
					if (request.signal.aborted) {
						return;
					}
					var page = new DOMParser().parseFromString(html, 'text/html');
					var nextResults = $('#kf-latest [data-latest-results]', page);
					var nextTopic = $('#kf-latest .latest-topics [aria-current]', page);
					var link = nextTopic && $$('.latest-topics a', section).find(function (item) {
						return item.href === nextTopic.href;
					});
					if (!nextResults || !link) {
						throw new Error('Latest articles section missing');
					}

					if (!fromHistory && url.href !== location.href) {
						history.pushState(null, '', url);
					}
					var current = $('[aria-current]', topics);
					if (current !== link) {
						current.removeAttribute('aria-current');
						link.setAttribute('aria-current', 'true');
					}
					results.replaceChildren.apply(results, Array.from(nextResults.childNodes));
					renderedSearch = url.search;
					status.textContent = status.dataset.success;
				})
				.catch(function () {
					if (request.signal.aborted) {
						return;
					}
					if (fromHistory) {
						location.reload();
						return;
					}
					status.textContent = status.dataset.error;
					status.classList.remove('screen-reader-text');
				})
				.finally(function () {
					if (pending === request) {
						pending = null;
						results.removeAttribute('aria-busy');
					}
				});
		}

		topics.addEventListener('click', function (event) {
			var link = event.target.closest('a');
			if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
				return;
			}
			event.preventDefault();
			if (pending || !link.hasAttribute('aria-current')) {
				load(new URL(link.href), false);
			}
		});

		window.addEventListener('popstate', function () {
			if (pending || location.search !== renderedSearch) {
				load(new URL(location.href), true);
			}
		});
	}


	/* ---------- حالت تیره ---------- */
	var root = document.documentElement;
	var themeToggle = $('#kf-theme-toggle');

	function syncThemeButton() {
		if (!themeToggle) {
			return;
		}
		themeToggle.setAttribute('aria-pressed', root.classList.contains('dark') ? 'true' : 'false');
	}

	if (themeToggle) {
		var explicitTheme = false;
		try { explicitTheme = localStorage.getItem('kf-dark-mode') !== null; } catch (e) {}
		var systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
		function syncSystemTheme(event) {
			if (!explicitTheme) {
				root.classList.toggle('dark', event.matches);
				syncThemeButton();
			}
		}
		if (systemTheme.addEventListener) { systemTheme.addEventListener('change', syncSystemTheme); }
		themeToggle.addEventListener('click', function () {
			explicitTheme = true;
			var isDark = root.classList.toggle('dark');
			try {
				localStorage.setItem('kf-dark-mode', isDark ? '1' : '0');
			} catch (e) {}
			syncThemeButton();
		});
		syncThemeButton();
	}

	/* ---------- سایه سربرگ هنگام اسکرول ---------- */
	var header = $('#masthead');

	function onScroll() {
		if (header) {
			header.classList.toggle('is-scrolled', window.scrollY > 8);
		}
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	// Keep the floating control clear of the footer and mobile article actions.
	function initBackToTop() {
		var button = $('.kf-to-top');
		var footer = $('#colophon');
		var fallback = $('.kf-to-top-fallback');
		var tools = $('.reading-tools');
		if (!button || !header || !footer) {
			return;
		}
		var frame = 0;
		function update() {
			frame = 0;
			var viewport = window.innerHeight;
			var gap = 16;
			var clearance = Math.max(0, viewport - footer.getBoundingClientRect().top + gap);
			if (tools && !tools.hidden && window.getComputedStyle(tools).position === 'fixed') {
				clearance = Math.max(clearance, viewport - tools.getBoundingClientRect().top + gap);
			}
			button.style.setProperty('--kf-to-top-clearance', clearance + 'px');
			var headerBottom = Math.max(0, header.getBoundingClientRect().bottom);
			var visible = window.scrollY >= viewport &&
				viewport - Math.max(gap, clearance) - 48 >= headerBottom + gap;
			if (!visible && document.activeElement === button) {
				header.focus({ preventScroll: true });
			}
			button.hidden = !visible;
		}
		function schedule() {
			if (!frame) {
				frame = window.requestAnimationFrame(update);
			}
		}
		window.addEventListener('scroll', schedule, { passive: true });
		window.addEventListener('resize', schedule);
		window.addEventListener('pageshow', schedule);
		if (window.ResizeObserver) {
			var observer = new ResizeObserver(schedule);
			observer.observe(footer);
			observer.observe(document.body);
			if (tools) {
				observer.observe(tools);
			}
		}
		button.addEventListener('click', function () {
			header.focus({ preventScroll: true });
			window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
		});
		update();
		if (fallback) {
			fallback.hidden = true;
		}
	}
	initBackToTop();
	initLatestTopics();

	// Animate only the visual transcript; the complete escaped text stays in the DOM.
	function initTerminal() {
		var terminal = $('.hero-terminal[data-animate="1"]');
		var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
		if (!terminal || motion.matches || !Element.prototype.animate) {
			return;
		}
		var stop = $('.hero-terminal__stop', terminal);
		var lines = $$('.hero-terminal__command, .hero-terminal__output, .hero-terminal__ready', terminal);
		var speed = Math.max(20, Math.min(150, Number(terminal.dataset.speed) || 65));
		var animations = [];
		var delay = 0;
		function finish() {
			animations.forEach(function (animation) { animation.cancel(); });
			stop.hidden = document.activeElement !== stop;
			stop.dataset.finished = '1';
		}
		lines.forEach(function (line) {
			var command = line.classList.contains('hero-terminal__command');
			var duration = command ? Math.min(900, Array.from(line.textContent).length * speed) : 120;
			if (delay + duration > 4500) {
				return;
			}
			var keyframes = command ? [{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0)' }] : [{ opacity: 0 }, { opacity: 1 }];
			var animation = line.animate(keyframes, {
				duration: duration,
				delay: delay,
				fill: 'both',
				easing: command ? 'steps(' + Math.max(1, Math.ceil(duration / speed)) + ', end)' : 'ease-out'
			});
			animations.push(animation);
			delay += duration;
		});
		if (!animations.length) {
			return;
		}
		stop.hidden = false;
		stop.addEventListener('click', finish);
		stop.addEventListener('blur', function () { if (stop.dataset.finished === '1') { stop.hidden = true; } });
		animations[animations.length - 1].addEventListener('finish', finish);
		if (motion.addEventListener) {
			motion.addEventListener('change', function () { if (motion.matches) { finish(); } });
		}
	}
	initTerminal();

	/* ---------- منوی موبایل ---------- */
	var mobileMenu = $('#kf-mobile-menu');
	var mobileToggle = $('#kf-mobile-toggle');
	var mobileClose = $('#kf-mobile-close');

	function openMobileMenu() {
		if (!mobileMenu) {
			return;
		}
		mobileMenu.hidden = false;
		if (mobileToggle) {
			mobileToggle.setAttribute('aria-expanded', 'true');
		}
		document.body.style.overflow = 'hidden';
		if (mobileClose) {
			mobileClose.focus();
		}
	}

	function closeMobileMenu() {
		if (!mobileMenu || mobileMenu.hidden) {
			return;
		}
		mobileMenu.hidden = true;
		if (mobileToggle) {
			mobileToggle.setAttribute('aria-expanded', 'false');
			mobileToggle.focus();
		}
		document.body.style.overflow = '';
	}

	if (mobileToggle) {
		mobileToggle.addEventListener('click', openMobileMenu);
	}
	if (mobileClose) {
		mobileClose.addEventListener('click', closeMobileMenu);
	}
	$$('[data-kf-close-menu]').forEach(function (el) {
		el.addEventListener('click', closeMobileMenu);
	});

	window.addEventListener('resize', function () {
		if (window.innerWidth >= 1024 && mobileMenu && !mobileMenu.hidden) {
			closeMobileMenu();
		}
	});

	/* ---------- جستجوی زنده ---------- */
	function showSearchMessage(container, message) {
		var paragraph = document.createElement('p');
		paragraph.className = 'search-results__empty';
		paragraph.textContent = message;
		container.replaceChildren(paragraph);
		container.hidden = false;
	}

	function renderResults(container, results, resultsUrl) {
		if (results.length === 0) {
			showSearchMessage(container, i18n.noResults || 'نتیجه‌ای پیدا نشد.');
			return;
		}

		var links = document.createDocumentFragment();
		results.forEach(function (item) {
			var link = document.createElement('a');
			link.className = 'search-results__item';
			link.href = item.url;

			var title = document.createElement('span');
			title.className = 'search-results__title';
			title.textContent = item.title || '';

			var meta = document.createElement('span');
			meta.className = 'search-results__meta';
			meta.textContent = [item.category, item.date, item.minutes && item.minutes + ' ' + (i18n.minutes || 'دقیقه مطالعه')]
				.filter(Boolean).join(' • ');

			link.append(title, meta);
			links.appendChild(link);
		});

		var all = document.createElement('a');
		all.className = 'search-results__item search-results__all';
		all.href = resultsUrl;
		all.textContent = i18n.allSearchResults || 'مشاهدهٔ همهٔ نتایج';
		links.appendChild(all);
		container.replaceChildren(links);
		container.hidden = false;
	}

	function bindLiveSearch(input, container) {
		if (!input || !container || !window.fetch || !data.ajaxUrl) {
			return function () {};
		}

		var timer;
		var controller;
		var revision = 0;

		function close() {
			revision++;
			window.clearTimeout(timer);
			if (controller) {
				controller.abort();
			}
			container.hidden = true;
			container.replaceChildren();
		}

		function search() {
			close();
			var query = input.value.trim();
			if (query.length < 2) {
				return;
			}
			var request = revision;
			timer = window.setTimeout(function () {
				controller = window.AbortController ? new AbortController() : null;
				var url = new URL(data.ajaxUrl);
				url.searchParams.set('action', 'kf_search');
				url.searchParams.set('nonce', data.nonce || '');
				url.searchParams.set('s', query);
				var resultsUrl = new URL(input.form.action);
				resultsUrl.searchParams.set('s', query);
				showSearchMessage(container, i18n.searching || 'در حال جست‌وجو…');

				fetch(url, { signal: controller ? controller.signal : undefined })
					.then(function (response) {
						if (!response.ok) {
							throw new Error('Search request failed');
						}
						return response.json();
					})
					.then(function (json) {
						if (!json.success || !json.data || !Array.isArray(json.data.results)) {
							throw new Error('Search results unavailable');
						}
						if (request === revision) {
							renderResults(container, json.data.results, resultsUrl);
						}
					})
					.catch(function () {
						if (request === revision) {
							showSearchMessage(container, i18n.error || 'جست‌وجو انجام نشد. دوباره تلاش کنید.');
						}
					});
			}, 250);
		}

		input.addEventListener('input', search);
		input.addEventListener('focus', function () {
			if (container.hidden) {
				search();
			}
		});

		function moveFocus(event) {
			if (container.hidden || (event.key !== 'ArrowDown' && event.key !== 'ArrowUp')) {
				return;
			}
			var links = $$('a', container);
			var index = links.indexOf(event.target);
			var next = event.key === 'ArrowDown' ? links[index + 1] : (links[index - 1] || input);
			if (next && next !== event.target) {
				event.preventDefault();
				next.focus();
			}
		}

		input.addEventListener('keydown', moveFocus);
		container.addEventListener('keydown', moveFocus);
		return close;
	}

	var heroInput = $('#kf-hero-search-input');
	var heroResults = $('#kf-hero-search-results');
	var closeHeroResults = bindLiveSearch(heroInput, heroResults);

	var searchPanel = $('#kf-header-search');
	var searchOpen = $('#kf-search-open');
	var searchClose = $('#kf-search-close');
	var headerInput = $('#kf-header-search-input');
	var closeHeaderResults = bindLiveSearch(headerInput, $('#kf-header-search-results'));

	function openSearch() {
		if (heroInput) {
			var rect = heroInput.getBoundingClientRect();
			var header = $('#masthead');
			if (rect.top >= (header ? header.getBoundingClientRect().bottom : 0) && rect.bottom <= window.innerHeight) {
				heroInput.focus();
				return;
			}
		}
		if (!searchPanel) {
			return;
		}
		searchPanel.hidden = false;
		searchOpen.setAttribute('aria-expanded', 'true');
		headerInput.focus();
		headerInput.select();
	}

	function closeHeaderSearch(restoreFocus) {
		if (!searchPanel || searchPanel.hidden) {
			return;
		}
		closeHeaderResults();
		searchPanel.hidden = true;
		searchOpen.setAttribute('aria-expanded', 'false');
		if (restoreFocus) {
			searchOpen.focus();
		}
	}

	if (searchOpen) {
		searchOpen.addEventListener('click', openSearch);
	}
	if (searchClose) {
		searchClose.addEventListener('click', function () {
			closeHeaderSearch(true);
		});
	}

	document.addEventListener('keydown', function (event) {
		var target = event.target || {};
		var tag = target.tagName || '';
		var isTyping = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable;

		if (event.key === '/' && !isTyping && !event.ctrlKey && !event.metaKey && !event.altKey &&
			searchPanel && searchPanel.hidden && (!mobileMenu || mobileMenu.hidden)) {
			event.preventDefault();
			openSearch();
			return;
		}
		if (event.key !== 'Escape') {
			return;
		}
		if (mobileMenu && !mobileMenu.hidden) {
			closeMobileMenu();
		} else if (searchPanel && !searchPanel.hidden) {
			closeHeaderSearch(true);
		} else if (heroResults && (target === heroInput || heroResults.contains(target))) {
			if (heroResults.contains(target)) {
				heroInput.focus();
			}
			closeHeroResults();
		}
	});

	document.addEventListener('click', function (event) {
		var clickedSearchButton = searchOpen && searchOpen.contains(event.target);
		if (heroResults && !heroResults.parentNode.contains(event.target) && !clickedSearchButton) {
			closeHeroResults();
		}
		if (searchPanel && !searchPanel.contains(event.target) && !clickedSearchButton) {
			closeHeaderSearch(false);
		}
	});

	/* ---------- کپی کد ---------- */
	/* ---------- اسلایدر مقالات ویژه ---------- */
	function formatMessage(template, first, second) {
		return String(template).replace('%1$d', first).replace('%2$d', second);
	}

	function initFeaturedCarousels() {
		$$('[data-kf-carousel]').forEach(function (root) {
			var viewport = $('[data-carousel-viewport]', root);
			var track = $('[data-carousel-track]', root);
			if (!viewport || !track) {
				return;
			}

			var items = $$('[data-carousel-item]', track);
			if (items.length < 2) {
				return;
			}

			var prevBtn = $('[data-carousel-prev]', root);
			var nextBtn = $('[data-carousel-next]', root);
			var counter = $('[data-carousel-counter]', root);
			var dotsWrap = $('[data-carousel-dots]', root);
			var status = $('[data-carousel-status]', root);
			var reducedQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

			var snaps = [];
			var selected = 0;
			var targetIndex = null;
			var rtl = false;
			var drag = null;
			var suppressClick = false;
			var scrollFrame = 0;
			var settleTimer = null;
			var resizeFrame = 0;

			function clamp(value, min, max) {
				return Math.min(max, Math.max(min, value));
			}

			function scrollBehavior() {
				return reducedQuery && reducedQuery.matches ? 'auto' : 'smooth';
			}

			function position() {
				return Math.abs(viewport.scrollLeft);
			}

			function maxScroll() {
				return Math.max(0, viewport.scrollWidth - viewport.clientWidth);
			}

			function isRtl() {
				return window.getComputedStyle(viewport).direction === 'rtl';
			}

			function nearestIndex(pos) {
				var current = typeof pos === 'number' ? pos : position();
				var best = 0;
				var bestDistance = Infinity;
				snaps.forEach(function (snap, index) {
					var distance = Math.abs(snap - current);
					if (distance < bestDistance) {
						bestDistance = distance;
						best = index;
					}
				});
				return best;
			}

			function buildDots() {
				if (!dotsWrap) {
					return;
				}
				dotsWrap.innerHTML = '';
				snaps.forEach(function (_, index) {
					var dot = document.createElement('button');
					dot.type = 'button';
					dot.className = 'carousel-dot';
					dot.setAttribute('aria-label', formatMessage(i18n.goToSlide || 'رفتن به اسلاید %1$d', index + 1));
					dot.addEventListener('click', function () {
						goTo(index);
					});
					dotsWrap.appendChild(dot);
				});
			}

			function updateUI() {
				var index = targetIndex !== null ? targetIndex : selected;
				if (prevBtn) {
					prevBtn.disabled = index <= 0;
				}
				if (nextBtn) {
					nextBtn.disabled = index >= snaps.length - 1;
				}
				if (counter) {
					counter.textContent = (index + 1) + ' / ' + snaps.length;
				}
				if (dotsWrap) {
					Array.prototype.forEach.call(dotsWrap.children, function (dot, dotIndex) {
						if (dotIndex === index) {
							dot.setAttribute('aria-current', 'true');
						} else {
							dot.removeAttribute('aria-current');
						}
					});
				}
				root.classList.toggle('is-ready', snaps.length > 1);
			}

			function measure() {
				rtl = isRtl();
				var max = maxScroll();
				var pos = position();
				var viewportRect = viewport.getBoundingClientRect();
				var next = [];
				items.forEach(function (item) {
					var rect = item.getBoundingClientRect();
					var delta = rtl ? rect.right - viewportRect.right : rect.left - viewportRect.left;
					var snap = clamp(pos + (rtl ? -delta : delta), 0, max);
					if (!next.length || Math.abs(next[next.length - 1] - snap) > 1) {
						next.push(snap);
					}
				});
				snaps = next;
				buildDots();
			}

			function scrollToSnap(index, instant) {
				var snap = snaps[index];
				if (typeof snap !== 'number') {
					return;
				}
				var delta = snap - position();
				if (Math.abs(delta) <= 1) {
					return;
				}
				var left = rtl ? -delta : delta;
				try {
					viewport.scrollBy({ left: left, behavior: instant ? 'auto' : scrollBehavior() });
				} catch (e) {
					viewport.scrollLeft += left;
				}
			}

			function announce() {
				if (!status) {
					return;
				}
				status.textContent = formatMessage(i18n.slideOf || 'اسلاید %1$d از %2$d', selected + 1, snaps.length);
			}

			function onSettle() {
				if (settleTimer) {
					clearTimeout(settleTimer);
					settleTimer = null;
				}
				targetIndex = null;
				selected = nearestIndex();
				updateUI();
				announce();
			}

			function goTo(index, instant) {
				if (!snaps.length) {
					return;
				}
				var next = clamp(index, 0, snaps.length - 1);
				targetIndex = next;
				selected = next;
				updateUI();
				scrollToSnap(next, instant);
				if (settleTimer) {
					clearTimeout(settleTimer);
				}
				settleTimer = setTimeout(function () {
					if (targetIndex !== null) {
						onSettle();
					}
				}, 600);
			}

			function refresh() {
				var previous = selected;
				measure();
				if (!snaps.length) {
					return;
				}
				selected = clamp(previous, 0, snaps.length - 1);
				var delta = snaps[selected] - position();
				if (Math.abs(delta) > 1) {
					viewport.scrollLeft += rtl ? -delta : delta;
				}
				targetIndex = null;
				selected = nearestIndex();
				updateUI();
			}

			function onScroll() {
				if (scrollFrame) {
					return;
				}
				scrollFrame = window.requestAnimationFrame(function () {
					scrollFrame = 0;
					if (targetIndex === null && !drag) {
						var index = nearestIndex();
						if (index !== selected) {
							selected = index;
							updateUI();
						}
					}
					if (!('onscrollend' in window)) {
						if (settleTimer) {
							clearTimeout(settleTimer);
						}
						settleTimer = setTimeout(function () {
							if (targetIndex === null && !drag) {
								onSettle();
							}
						}, 150);
					}
				});
			}

			function onKeyDown(event) {
				if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
					return;
				}
				var current = targetIndex !== null ? targetIndex : selected;
				var rtlNow = isRtl();
				var prevKey = rtlNow ? 'ArrowRight' : 'ArrowLeft';
				var nextKey = rtlNow ? 'ArrowLeft' : 'ArrowRight';
				if (event.key === prevKey) {
					event.preventDefault();
					goTo(current - 1);
				} else if (event.key === nextKey) {
					event.preventDefault();
					goTo(current + 1);
				} else if (event.key === 'Home') {
					event.preventDefault();
					goTo(0);
				} else if (event.key === 'End') {
					event.preventDefault();
					goTo(snaps.length - 1);
				}
			}

			function onPointerDown(event) {
				if (event.pointerType !== 'mouse' || event.button !== 0 || snaps.length < 2) {
					return;
				}
				if (event.target instanceof Element && event.target.closest('button, input, textarea, select')) {
					return;
				}
				drag = {
					id: event.pointerId,
					startX: event.clientX,
					startScroll: viewport.scrollLeft,
					moved: false
				};
			}

			function onPointerMove(event) {
				if (!drag || event.pointerId !== drag.id) {
					return;
				}
				var dx = event.clientX - drag.startX;
				if (!drag.moved) {
					if (Math.abs(dx) < 5) {
						return;
					}
					drag.moved = true;
					targetIndex = null;
					viewport.setAttribute('data-dragging', '');
					try {
						viewport.setPointerCapture(event.pointerId);
					} catch (e) {}
				}
				viewport.scrollLeft = drag.startScroll - dx;
				event.preventDefault();
			}

			function onPointerUp(event) {
				if (!drag || event.pointerId !== drag.id) {
					return;
				}
				var moved = drag.moved;
				drag = null;
				viewport.removeAttribute('data-dragging');
				if (!moved) {
					return;
				}
				suppressClick = true;
				window.setTimeout(function () {
					suppressClick = false;
				}, 100);
				selected = nearestIndex();
				targetIndex = selected;
				scrollToSnap(selected);
				updateUI();
				if (settleTimer) {
					clearTimeout(settleTimer);
				}
				settleTimer = setTimeout(function () {
					if (targetIndex !== null) {
						onSettle();
					}
				}, 350);
			}

			if (prevBtn) {
				prevBtn.addEventListener('click', function () {
					goTo((targetIndex !== null ? targetIndex : selected) - 1);
				});
			}
			if (nextBtn) {
				nextBtn.addEventListener('click', function () {
					goTo((targetIndex !== null ? targetIndex : selected) + 1);
				});
			}

			viewport.addEventListener('keydown', onKeyDown);
			viewport.addEventListener('pointerdown', onPointerDown);
			viewport.addEventListener('pointermove', onPointerMove);
			window.addEventListener('pointerup', onPointerUp);
			window.addEventListener('pointercancel', onPointerUp);
			viewport.addEventListener('dragstart', function (event) {
				if (drag) {
					event.preventDefault();
				}
			});
			viewport.addEventListener('scroll', onScroll, { passive: true });
			viewport.addEventListener('scrollend', function () {
				if (targetIndex === null && !drag) {
					onSettle();
				} else if (targetIndex !== null && !drag) {
					onSettle();
				}
			});
			viewport.addEventListener('click', function (event) {
				if (suppressClick) {
					suppressClick = false;
					event.preventDefault();
					event.stopPropagation();
				}
			}, true);

			if (typeof ResizeObserver !== 'undefined') {
				var observer = new ResizeObserver(function () {
					if (resizeFrame) {
						return;
					}
					resizeFrame = window.requestAnimationFrame(function () {
						resizeFrame = 0;
						refresh();
					});
				});
				observer.observe(viewport);
				observer.observe(track);
			}

			if (document.fonts && document.fonts.addEventListener) {
				document.fonts.addEventListener('loadingdone', refresh);
			}

			root.classList.add('is-ready');
			measure();
			selected = 0;
			updateUI();
		});
	}

	initFeaturedCarousels();

	var captureLoader;

	function loadArticleCapture(source) {
		if (!captureLoader) {
			captureLoader = new Promise(function (resolve, reject) {
				var script = document.createElement('script');
				script.src = source;
				script.onload = function () {
					if (typeof window.html2canvas === 'function') { resolve(window.html2canvas); }
					else { reject(new Error('Capture unavailable')); }
				};
				script.onerror = reject;
				document.head.appendChild(script);
			}).catch(function (error) {
				captureLoader = null;
				throw error;
			});
		}
		return captureLoader;
	}

	async function captureArticleOpening(source) {
		var content = $('.entry-content');
		var headings = $$('h2', content);
		var bounds = content.getBoundingClientRect();
		var next = headings[1] ? headings[1].getBoundingClientRect().top - bounds.top : bounds.height;
		var height = Math.floor(Math.min(420, bounds.width * .65, next));
		if (height < 1) { throw new Error('Article content unavailable'); }

		var render = await loadArticleCapture(source);
		return render(content, {
			width: Math.floor(bounds.width),
			height: height,
			scale: Math.min(3, Math.max(1, 1080 / bounds.width)),
			backgroundColor: getComputedStyle(document.body).backgroundColor,
			logging: false,
			imageTimeout: 2000,
			ignoreElements: function (element) {
				if (element.matches('iframe, video, audio, .kf-code-block__toolbar')) { return true; }
				var image = element.matches('img') && (element.currentSrc || element.src);
				return Boolean(image && new URL(image, window.location.href).origin !== window.location.origin);
			}
		});
	}

	function initStoryCard(tools, options, showStatus, closeShare) {
		var open = $('[data-share-card]', options);
		var dialog = $('[data-story-dialog]');
		if (!open || !dialog || !dialog.showModal) {
			if (open) { open.hidden = true; }
			return;
		}
		var download = $('[data-story-download]', dialog);
		var preview = $('img', dialog);
		var shareImage = $('[data-story-send]', dialog);
		var file;

		function lines(ctx, text, width, max) {
			var result = [];
			var line = '';
			text.trim().split(/\s+/).some(function (word) {
				var next = line ? line + ' ' + word : word;
				if (line && ctx.measureText(next).width > width) {
					result.push(line);
					if (result.length === max) {
						result[max - 1] += '…';
						return true;
					}
					line = word;
				} else {
					line = next;
				}
				return false;
			});
			if (line && result.length < max) { result.push(line); }
			return result;
		}

		open.addEventListener('click', async function () {
			open.disabled = true;
			open.setAttribute('aria-busy', 'true');
			$('[data-share-feedback]', options).textContent = 'در حال ساخت کارت استوری…';
			try {
				if (document.fonts) { await document.fonts.ready; }
				var canvas = document.createElement('canvas');
				canvas.width = 1080;
				canvas.height = 1920;
				var ctx = canvas.getContext('2d');
				ctx.fillStyle = '#0e1c2d';
				ctx.fillRect(0, 0, 1080, 1920);
				ctx.fillStyle = '#6ee7c4';
				ctx.fillRect(80, 146, 920, 4);
				ctx.direction = 'rtl';
				ctx.textAlign = 'right';
				ctx.font = '44px Vazirmatn, sans-serif';
				ctx.fillText(tools.dataset.site, 1000, 250, 920);
				ctx.fillStyle = '#f4f8ff';
				ctx.font = 'bold 72px Vazirmatn, sans-serif';
				var title = $('.entry-title').textContent;
				var headline = lines(ctx, title, 920, 4);
				headline.forEach(function (line, index) { ctx.fillText(line, 1000, 390 + index * 98, 920); });
				var y = 465 + headline.length * 98;
				var opening = await captureArticleOpening(tools.dataset.capture);
				var captureScale = Math.min(920 / opening.width, 560 / opening.height);
				var captureHeight = Math.max(1, Math.floor(opening.height * captureScale));
				var captureWidth = Math.max(1, Math.floor(opening.width * captureScale));
				var captureX = Math.round((1080 - captureWidth) / 2);
				ctx.fillStyle = '#24354a';
				ctx.fillRect(72, y - 8, 936, captureHeight + 16);
				ctx.drawImage(opening, captureX, y, captureWidth, captureHeight);
				y += captureHeight + 96;
				var intro = $('.entry-summary') || $('.entry-content p');
				ctx.font = '42px Vazirmatn, sans-serif';
				ctx.fillStyle = '#c6d8eb';
				if (intro) {
					lines(ctx, intro.textContent, 920, 6).forEach(function (line, index) {
						ctx.fillText(line, 1000, y + index * 66, 920);
					});
				}
				var blob = await new Promise(function (resolve) { canvas.toBlob(resolve, 'image/png'); });
				if (!blob) { throw new Error('Card export failed'); }
				file = new File([blob], 'khat-farman-story.png', { type: 'image/png' });
				var objectUrl = URL.createObjectURL(file);
				$('[data-story-status]', dialog).textContent = '';
				preview.src = objectUrl;
				download.href = objectUrl;
				shareImage.hidden = !(navigator.canShare && navigator.canShare({ files: [file] }));
				closeShare();
				dialog.showModal();
			} catch (error) {
				showStatus('ساخت کارت انجام نشد. دوباره تلاش کنید.');
			} finally {
				open.disabled = false;
				open.removeAttribute('aria-busy');
				$('[data-share-feedback]', options).textContent = '';
			}
		});
		dialog.addEventListener('close', function () {
			if (download.hasAttribute('href')) {
				URL.revokeObjectURL(download.href);
				download.removeAttribute('href');
				preview.removeAttribute('src');
			}
			file = null;
			$('[data-reading-share]', tools).focus();
		});
		shareImage.addEventListener('click', function () {
			if (!file) { return; }
			navigator.share({ files: [file] }).catch(function (error) {
				if (error.name !== 'AbortError') {
					$('[data-story-status]', dialog).textContent = 'اشتراک انجام نشد. تصویر را دریافت کنید.';
				}
			});
		});
	}

	function initReadingTools() {
		var tools = $('[data-reading-tools]');
		var articleBody = $('.entry-reading__body');
		if (!tools || !articleBody) {
			return;
		}

		var url = tools.dataset.articleUrl;
		var progress = $('progress', tools);
		var percentage = $('.reading-tools__progress span', tools);
		var status = $('.reading-tools__status', tools);
		var header = $('#masthead');
		var statusTimer;
		var frame = 0;

		function showStatus(message) {
			status.textContent = message;
			status.classList.remove('screen-reader-text');
			window.clearTimeout(statusTimer);
			statusTimer = window.setTimeout(function () {
				status.textContent = '';
				status.classList.add('screen-reader-text');
			}, 2500);
		}

		$$('[data-reading-toggle]', tools).forEach(function (button) {
			button.addEventListener('click', async function () {
				if (!tools.dataset.nonce) {
					window.location.assign(tools.dataset.login);
					return;
				}

				var active = button.getAttribute('aria-pressed') !== 'true';
				button.disabled = true;
				button.setAttribute('aria-busy', 'true');
				try {
					var response = await fetch(tools.dataset.endpoint, {
						method: 'POST',
						credentials: 'same-origin',
						body: new URLSearchParams({
							action: 'kf_article_reaction',
							nonce: tools.dataset.nonce,
							post_id: tools.dataset.post,
							kind: button.dataset.readingToggle,
							active: active ? '1' : '0'
						})
					});
					if (response.status === 401) {
						window.location.assign(tools.dataset.login);
						return;
					}
					if (!response.ok) {
						throw new Error('Reaction failed');
					}
					var result = await response.json();
					if (!result.success) {
						throw new Error('Reaction failed');
					}
					button.setAttribute('aria-pressed', String(result.data.active));
					$('[data-like-count]', tools).textContent = result.data.likes.toLocaleString(document.documentElement.lang || 'fa');
					if (button.dataset.readingToggle === 'bookmark') {
						showStatus(result.data.active ? 'مقاله ذخیره شد.' : 'مقاله از ذخیره‌ها برداشته شد.');
					}
				} catch (error) {
					showStatus('تغییر ثبت نشد. صفحه را تازه کنید و دوباره تلاش کنید.');
				} finally {
					button.disabled = false;
					button.removeAttribute('aria-busy');
				}
			});
		});

		var share = $('[data-reading-share]', tools);
		if (share) {
			var options = $('#kf-share-options', tools);
			var backdrop = $('[data-share-backdrop]', tools);
			var shareTitle = $('#kf-share-title', options);
			var copy = $('[data-share-copy]', options);
			var copyLabel = $('[data-copy-label-text]', copy);
			var feedback = $('[data-share-feedback]', options);
			var nativeShare = $('[data-share-native]', options);
			var copyTimer;

			function setShareOpen(open, restoreFocus) {
				options.hidden = !open;
				backdrop.hidden = !open;
				share.setAttribute('aria-expanded', String(open));
				if (open) {
					shareTitle.focus({ preventScroll: true });
				} else if (restoreFocus) {
					share.focus({ preventScroll: true });
				}
			}

			function reportCopy(copied) {
				window.clearTimeout(copyTimer);
				copy.classList.toggle('is-copied', copied);
				copyLabel.textContent = copied ? copy.dataset.copiedLabel : copy.dataset.copyLabel;
				feedback.textContent = copied ? (i18n.articleLinkCopied || 'پیوند مقاله کپی شد.') :
					(i18n.articleLinkFailed || 'کپی پیوند انجام نشد.');
				if (!copied) {
					showStatus('پیوند کپی نشد. دوباره تلاش کنید.');
				}
				copyTimer = window.setTimeout(function () {
					copy.classList.remove('is-copied');
					copyLabel.textContent = copy.dataset.copyLabel;
					feedback.textContent = '';
				}, 3000);
			}

			function copyLink() {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(function () {
						reportCopy(true);
					}, function () {
						reportCopy(fallbackCopy(url));
					});
				} else {
					reportCopy(fallbackCopy(url));
				}
			}

			initStoryCard(tools, options, showStatus, function () { setShareOpen(false); });
			share.addEventListener('click', function () { setShareOpen(options.hidden); });
			$('[data-share-close]', options).addEventListener('click', function () { setShareOpen(false, true); });
			backdrop.addEventListener('click', function () { setShareOpen(false, true); });
			document.addEventListener('click', function (event) {
				if (!options.hidden && !event.target.closest('.reading-share')) {
					setShareOpen(false);
				}
			});
			document.addEventListener('keydown', function (event) {
				if (event.key === 'Escape' && !options.hidden) {
					event.preventDefault();
					setShareOpen(false, true);
				}
			});
			copy.addEventListener('click', copyLink);
			if (navigator.share) {
				nativeShare.hidden = false;
				nativeShare.addEventListener('click', function () {
					navigator.share({ title: $('.entry-title').textContent.trim(), url: url }).catch(function (error) {
						if (error.name !== 'AbortError') {
							showStatus('اشتراک‌گذاری انجام نشد. پیوند را کپی کنید.');
						}
					});
				});
			}
		}

		function updateProgress() {
			frame = 0;
			var bounds = articleBody.getBoundingClientRect();
			var readingTop = header ? Math.max(0, header.getBoundingClientRect().bottom) : 0;
			var visibleHeight = Math.max(0, window.innerHeight - readingTop - tools.offsetHeight);
			var distance = Math.max(1, bounds.height - visibleHeight);
			var read = Math.min(100, Math.max(0, Math.round((readingTop - bounds.top) / distance * 100)));
			progress.value = read;
			percentage.textContent = read + '%';
		}

		function scheduleProgress() {
			if (!frame) {
				frame = window.requestAnimationFrame(updateProgress);
			}
		}

		tools.hidden = false;
		window.addEventListener('scroll', scheduleProgress, { passive: true });
		window.addEventListener('resize', scheduleProgress);
		if (window.ResizeObserver) {
			new ResizeObserver(scheduleProgress).observe(articleBody);
		}
		scheduleProgress();
	}

	function recordArticleView() {
		var tools = $('[data-view-nonce]');
		if (!tools || !tools.dataset.viewNonce) { return; }
		function submit() {
			if (document.visibilityState !== 'visible') { return; }
			document.removeEventListener('visibilitychange', submit);
			fetch(tools.dataset.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				keepalive: true,
				body: new URLSearchParams({
					action: 'kf_article_view',
					post_id: tools.dataset.post,
					nonce: tools.dataset.viewNonce
				})
			}).catch(function () {});
		}
		if (document.visibilityState === 'visible') { submit(); }
		else { document.addEventListener('visibilitychange', submit); }
	}

	recordArticleView();
	$$('[data-profile-media]').forEach(function (form) {
		var input = $('input[type="file"]', form);
		var preview = $('[data-profile-preview]', form);
		var fallback = $('[data-profile-preview-fallback]', form);
		var saved = preview.getAttribute('src');
		var status = $('[data-profile-preview-status]', form);
		var objectUrl;

		function showPreview(source) {
			if (source) { preview.src = source; }
			else { preview.removeAttribute('src'); }
			preview.hidden = !source;
			fallback.hidden = Boolean(source);
		}

		function clearSelection(message) {
			if (objectUrl) { URL.revokeObjectURL(objectUrl); }
			objectUrl = '';
			input.value = '';
			showPreview(saved);
			status.textContent = message;
		}

		input.addEventListener('change', function () {
			if (objectUrl) { URL.revokeObjectURL(objectUrl); }
			objectUrl = '';
			var file = input.files[0];
			status.textContent = '';
			if (!file) { showPreview(saved); return; }
			if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
				clearSelection('یک تصویر JPG، PNG یا WebP انتخاب کن.');
				return;
			}
			if (file.size > Number(form.dataset.maxBytes)) {
				clearSelection('حجم تصویر بیش از حد مجاز است.');
				return;
			}
			objectUrl = URL.createObjectURL(file);
			showPreview(objectUrl);
			status.textContent = 'پیش‌نمایش آماده است. برای ثبت تغییر، تصویر را ذخیره کن.';
		});
		preview.addEventListener('error', function () {
			if (objectUrl) { clearSelection('پیش‌نمایش تصویر قابل خواندن نیست.'); }
		});
	});

	initReadingTools();

	var articleToc = $('.entry-toc');
	if (articleToc && window.matchMedia('(min-width: 64rem)').matches) {
		articleToc.open = true;
	}

	if (articleToc) {
		var tocEntries = $$('a[href^="#"]', articleToc).map(function (link) {
			return { link: link, heading: document.getElementById(decodeURIComponent(link.hash.slice(1))) };
		}).filter(function (entry) { return entry.heading; });
		var tocFrame = 0;
		function markSection(current) {
			tocEntries.forEach(function (entry) {
				if (entry === current) { entry.link.setAttribute('aria-current', 'location'); }
				else { entry.link.removeAttribute('aria-current'); }
			});
		}
		function markFragment() {
			var target = tocEntries.find(function (entry) { return entry.link.hash === window.location.hash; });
			if (!target) { return false; }
			markSection(target);
			return true;
		}
		function updateToc() {
			tocFrame = 0;
			var header = $('#masthead');
			var line = Math.max(112, header ? header.getBoundingClientRect().bottom + 48 : 0);
			var current = tocEntries[0];
			tocEntries.forEach(function (entry) {
				if (entry.heading.getBoundingClientRect().top <= line) { current = entry; }
			});
			markSection(current);
		}
		tocEntries.forEach(function (entry) {
			entry.link.addEventListener('click', function () { markSection(entry); });
		});
		window.addEventListener('hashchange', markFragment);
		window.addEventListener('resize', updateToc);
		window.addEventListener('scroll', function () {
			if (!tocFrame) { tocFrame = window.requestAnimationFrame(updateToc); }
		}, { passive: true });
		if (!markFragment()) { updateToc(); }
	}

	$$('.single .entry-content table').forEach(function (table) {
		if (table.parentElement.closest('table')) {
			return;
		}
		var scroller = table.closest('.wp-block-table');
		if (!scroller) {
			scroller = document.createElement('div');
			table.before(scroller);
			scroller.appendChild(table);
		}
		scroller.classList.add('entry-table-scroll');
		scroller.setAttribute('role', 'region');
		scroller.setAttribute('aria-label', (table.caption && table.caption.textContent.trim()) || i18n.articleTable || 'جدول مقاله');
		if (window.ResizeObserver) {
			var resize = new ResizeObserver(function () {
				scroller.tabIndex = scroller.scrollWidth > scroller.clientWidth ? 0 : -1;
			});
			resize.observe(scroller);
			resize.observe(table);
		} else {
			scroller.tabIndex = 0;
		}
	});

	function fallbackCopy(text) {
		var focused = document.activeElement;
		var area = document.createElement('textarea');
		area.value = text;
		area.setAttribute('readonly', '');
		area.style.position = 'fixed';
		area.style.left = '-9999px';
		document.body.appendChild(area);
		area.select();
		try {
			return document.execCommand('copy');
		} catch (error) {
			return false;
		} finally {
			area.remove();
			if (focused) {
				focused.focus({ preventScroll: true });
			}
		}
	}

	$$('.entry-content pre').forEach(function (pre) {
		var code = pre.querySelector('code');
		var source = (code || pre).innerText;
		var frame = document.createElement('div');
		frame.className = 'kf-code-block';
		var toolbar = document.createElement('div');
		toolbar.className = 'kf-code-tools';
		var title = document.createElement('span');
		title.className = 'kf-code-label';
		title.textContent = i18n.code || 'کد';

		var wrap = document.createElement('button');
		wrap.type = 'button';
		wrap.textContent = i18n.wrapCode || 'شکستن خطوط';

		function setWrap(wrapped) {
			frame.classList.toggle('is-wrapped', wrapped);
			wrap.setAttribute('aria-pressed', String(wrapped));
			if (wrapped) {
				pre.scrollLeft = 0;
			}
		}

		var narrowCode = window.matchMedia('(max-width: 639px)');
		var wrapChosen = false;
		setWrap(narrowCode.matches);
		narrowCode.addEventListener('change', function (event) {
			if (!wrapChosen) {
				setWrap(event.matches);
			}
		});
		wrap.addEventListener('click', function () {
			wrapChosen = true;
			setWrap(wrap.getAttribute('aria-pressed') !== 'true');
		});

		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'kf-copy';
		button.textContent = i18n.copy || 'Copy';
		var status = document.createElement('span');
		status.className = 'screen-reader-text';
		status.setAttribute('role', 'status');
		var resetTimer;

		function showCopyResult(copied) {
			var message = copied ? (i18n.copied || 'کپی شد') : (i18n.copyFailed || 'کپی نشد');
			button.textContent = message;
			status.textContent = message;
			window.clearTimeout(resetTimer);
			resetTimer = window.setTimeout(function () {
				button.textContent = i18n.copy || 'Copy';
				status.textContent = '';
			}, 1800);
		}

		button.addEventListener('click', function () {
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(source).then(function () {
					showCopyResult(true);
				}, function () {
					showCopyResult(fallbackCopy(source));
				});
			} else {
				showCopyResult(fallbackCopy(source));
			}
		});

		if (!pre.hasAttribute('tabindex')) {
			pre.tabIndex = 0;
		}
		pre.before(frame);
		toolbar.append(title, wrap, button, status);
		frame.append(toolbar, pre);
	});
})();
