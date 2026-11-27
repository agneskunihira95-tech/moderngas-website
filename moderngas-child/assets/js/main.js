/**
 * Modern Gas – homepage interactions (vanilla JS, no jQuery).
 * 1. Hero slider (autoplay, dots, arrows, pause on hover, keyboard)
 * 2. Animated counters when they scroll into view
 */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------- 1. Hero slider ---------- */
	var hero = document.querySelector('.mg-hero');
	if (hero) {
		var slides = Array.prototype.slice.call(hero.querySelectorAll('.mg-slide'));
		var dotsWrap = hero.querySelector('.mg-hero__dots');
		var current = 0;
		var timer = null;

		if (slides.length > 1 && dotsWrap) {
			slides.forEach(function (_, i) {
				var dot = document.createElement('button');
				dot.className = 'mg-hero__dot' + (i === 0 ? ' is-active' : '');
				dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
				dot.addEventListener('click', function () { go(i); restart(); });
				dotsWrap.appendChild(dot);
			});
		} else {
			var nav = hero.querySelector('.mg-hero__nav');
			if (nav) { nav.style.display = 'none'; }
		}

		var dots = dotsWrap ? dotsWrap.children : [];

		function go(index) {
			slides[current].classList.remove('is-active');
			if (dots[current]) { dots[current].classList.remove('is-active'); }
			current = (index + slides.length) % slides.length;
			slides[current].classList.add('is-active');
			if (dots[current]) { dots[current].classList.add('is-active'); }
		}
		function start() {
			if (!reduceMotion && slides.length > 1) {
				timer = setInterval(function () { go(current + 1); }, 6000);
			}
		}
		function stop() { clearInterval(timer); }
		function restart() { stop(); start(); }

		hero.querySelectorAll('.mg-hero__arrow').forEach(function (btn) {
			btn.addEventListener('click', function () {
				go(current + parseInt(btn.getAttribute('data-dir'), 10));
				restart();
			});
		});
		hero.addEventListener('mouseenter', stop);
		hero.addEventListener('mouseleave', start);
		hero.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { go(current - 1); restart(); }
			if (e.key === 'ArrowRight') { go(current + 1); restart(); }
		});
		start();
	}

	/* ---------- 2. Counters ---------- */
	var counters = document.querySelectorAll('.mg-counter__num[data-count]');
	if (counters.length && 'IntersectionObserver' in window && !reduceMotion) {
		var fmt = new Intl.NumberFormat();
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (!entry.isIntersecting) { return; }
				var el = entry.target;
				var target = parseInt(el.getAttribute('data-count'), 10) || 0;
				var startTime = null;
				var duration = 1600;
				function step(ts) {
					if (!startTime) { startTime = ts; }
					var p = Math.min((ts - startTime) / duration, 1);
					var eased = 1 - Math.pow(1 - p, 3);
					el.textContent = fmt.format(Math.round(target * eased));
					if (p < 1) { requestAnimationFrame(step); }
				}
				el.textContent = '0';
				requestAnimationFrame(step);
				io.unobserve(el);
			});
		}, { threshold: 0.4 });
		counters.forEach(function (c) { io.observe(c); });
	}
})();
