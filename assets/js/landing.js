/* Landing page motion. Every part checks its section exists, so sections can be removed in WP Admin. */
(() => {
	const { gsap, ScrollTrigger } = window;
	if (!gsap || !ScrollTrigger) return;
	gsap.registerPlugin(ScrollTrigger);

	const NS = 'http://www.w3.org/2000/svg';
	const make = (tag, attrs) => {
		const el = document.createElementNS(NS, tag);
		for (const [k, v] of Object.entries(attrs)) el.setAttribute(k, v);
		return el;
	};
	const still = window.matchMedia('(prefers-reduced-motion: reduce)');

	/* ---------- Wind over the rider ---------- */

	const hero = document.querySelector('.hjc-hero');
	const stage = hero?.querySelector('.hjc-hero__stage');
	const slider = hero?.querySelector('.hjc-wind input');

	if (stage) {
		const GAP = 520;
		const svg = make('svg', { class: 'hjc-air', 'aria-hidden': 'true' });
		stage.append(svg);

		const photo = stage.querySelector('.hjc-rider img');
		const value = hero.querySelector('.hjc-wind__value');
		const wind = { speed: slider ? Number(slider.value) : 160 };

		// Where the air has to climb to clear the bike and rider: distance along the road from the front tyre, then height.
		// Measured on the Quartararo photo, 4750 by 2700 units. Any other photo gets straight air instead.
		const known = /quartararo/.test(photo?.src || '');
		const ROAD = known ? { x: 2440, y: 2300, tilt: -7.6 * Math.PI / 180 } : { x: 2440, y: 2700, tilt: 0 };
		const SHAPE = known
			? [[-1000, 0], [-660, 420], [-450, 900], [-280, 1270], [-60, 1590], [150, 1800], [380, 1870], [640, 1790], [900, 1680], [1250, 1570], [1600, 1520], [1900, 1470], [2250, 1190], [2700, 820], [3400, 500]]
			: [[0, 0], [1, 0]];
		const slope = (i) => {
			const [a, b] = [SHAPE[Math.max(0, i - 1)], SHAPE[Math.min(SHAPE.length - 1, i + 1)]];
			return (b[1] - a[1]) / (b[0] - a[0]);
		};
		const heightAt = (u) => {
			if (u <= SHAPE[0][0]) return 0;
			const i = SHAPE.findIndex((p) => p[0] > u) - 1;
			if (i < 0) return SHAPE.at(-1)[1];
			const [p, q] = [SHAPE[i], SHAPE[i + 1]];
			const w = q[0] - p[0], t = (u - p[0]) / w, t2 = t * t, t3 = t2 * t;
			return (2 * t3 - 3 * t2 + 1) * p[1] + (t3 - 2 * t2 + t) * w * slope(i) + (3 * t2 - 2 * t3) * q[1] + (t3 - t2) * w * slope(i + 1);
		};

		const lines = Array.from({ length: 17 }, (_, i) => {
			const hot = i % 5 === 1;
			const base = make('path', { fill: 'none', stroke: '#fff', 'stroke-opacity': 0.12, 'stroke-width': 1 });
			const gust = make('path', { fill: 'none', stroke: hot ? '#5aa9f5' : '#fff', 'stroke-opacity': hot ? 1 : i % 2 ? 0.7 : 0.4, 'stroke-width': hot ? 2.5 : 1.5, 'stroke-linecap': 'round' });
			svg.append(base, gust);
			return { base, gust, i, height: 420 + i * 150, offset: (i * 137) % GAP };
		});

		// The photo fills its box and is cropped to fit, so work out where it really lies on screen.
		let view = { scale: 1, x: 0, y: 0 };
		const measure = () => {
			const box = photo?.parentElement || stage;
			const w = box.clientWidth, h = box.clientHeight;
			const scale = Math.max(w / 4750, h / 2700);
			const [px, py] = (photo ? getComputedStyle(photo).objectPosition : '50% 50%').split(' ').map((n) => parseFloat(n) / 100);
			view = { scale, x: box.offsetLeft + (w - 4750 * scale) * px, y: box.offsetTop + (h - 2700 * scale) * py };
			svg.setAttribute('viewBox', `0 0 ${stage.clientWidth} ${stage.clientHeight}`);
		};

		// The air hugs the rider on the way over, and gets rougher behind the bike as the speed climbs.
		const draw = () => {
			const v = wind.speed;
			const cos = Math.cos(ROAD.tilt), sin = Math.sin(ROAD.tilt);
			for (const l of lines) {
				let path = '';
				for (let u = -2900; u <= 3200; u += 60) {
					const over = Math.cbrt(heightAt(u) ** 3 + l.height ** 3);
					const behind = known ? Math.max(0, u - 1950) / 1250 : 0;
					const h = over + Math.sin(u / 150 + l.i * 1.7) * behind * v * 0.5;
					const x = view.x + (ROAD.x + u * cos + h * sin) * view.scale;
					const y = view.y + (ROAD.y + u * sin - h * cos) * view.scale;
					path += (path ? 'L' : 'M') + x.toFixed(1) + ' ' + y.toFixed(1);
				}
				l.base.setAttribute('d', path);
				l.gust.setAttribute('d', path);
				const dash = 60 + v * 1.6;
				l.gust.style.strokeDasharray = `${dash} ${GAP - dash}`;
				l.gust.style.opacity = Math.min(1, v / 20);
			}
			if (value) value.textContent = Math.round(v);
			if (slider) {
				slider.value = v;
				slider.style.setProperty('--fill', v / 2 + '%');
				slider.setAttribute('aria-valuetext', Math.round(v) + ' km/h');
			}
		};
		const place = () => lines.forEach((l) => { l.gust.style.strokeDashoffset = -l.offset; });
		const fit = () => { measure(); draw(); place(); };
		fit();
		new ResizeObserver(fit).observe(stage);

		let ramp;
		slider?.addEventListener('input', () => {
			ramp?.kill();
			wind.speed = Number(slider.value);
			draw();
		});

		if (!still.matches) {
			// Start calm, then let the wind pick up. The one big moment when the page opens.
			const top = wind.speed;
			wind.speed = 0;
			draw();
			ramp = gsap.to(wind, { speed: top, duration: 2.2, delay: 0.25, ease: 'power2.inOut', onUpdate: draw });
		}

		let visible = true;
		new IntersectionObserver(([e]) => { visible = e.isIntersecting; }).observe(stage);
		gsap.ticker.add((time, delta) => {
			if (!visible || still.matches || !wind.speed) return;
			const step = (80 + wind.speed * 3.4) * Math.min(delta, 50) / 1000;
			for (const l of lines) l.offset = (l.offset + step * (1 + (l.i % 4) * 0.08)) % GAP;
			place();
		});
	}

	/* ---------- Painted helmets: pick one, and the light follows its paint ---------- */

	document.querySelectorAll('.hjc-paint').forEach((paint) => {
		const items = [...paint.querySelectorAll('.hjc-paint__item')];
		const picks = [...paint.querySelectorAll('.hjc-paint__picks button')];
		// The old helmet leaves on one side as the new one comes in from the other.
		const slide = (item, from, to) => item.querySelector('.hjc-paint__photo').animate(
			[{ translate: `${from}% 0`, opacity: from ? 0 : 1 }, { opacity: to ? 0 : 1, offset: 0.3 }, { translate: `${to}% 0`, opacity: to ? 0 : 1 }],
			{ duration: 550, easing: 'cubic-bezier(0.3, 0.7, 0.2, 1)' },
		);
		let on = 0;
		picks.forEach((pick, i) => pick.addEventListener('click', () => {
			if (i === on) return;
			const way = i > on ? 1 : -1;
			items.forEach((item) => item.getAnimations({ subtree: true }).forEach((a) => a.id === 'slide' && a.cancel()));
			if (!still.matches) {
				slide(items[on], 0, -28 * way).id = 'slide';
				slide(items[i], 28 * way, 0).id = 'slide';
			}
			on = i;
			items.forEach((item, n) => item.classList.toggle('is-on', n === i));
			picks.forEach((p, n) => p.setAttribute('aria-pressed', String(n === i)));
			paint.style.setProperty('--light', pick.dataset.light);
		}));
	});

	/* ---------- Look closer: three points on one helmet ---------- */

	const inside = document.querySelector('.hjc-inside');
	const points = inside ? [...inside.querySelectorAll('.hjc-point')] : [];
	const photo = inside?.querySelector('.hjc-inside__helmet');
	let show = () => {};
	let pinned = null;

	if (points.length > 1 && photo) {
		const spots = [[48, 12], [62, 74], [21, 73], [35, 50], [75, 50], [50, 26]];
		const tabs = document.createElement('div');
		tabs.className = 'hjc-tabs';
		const pairs = points.map((point, i) => {
			const name = point.querySelector('h2, h3')?.textContent.trim() || String(i + 1);
			const tab = document.createElement('button');
			tab.type = 'button';
			tab.textContent = name;
			const spot = document.createElement('button');
			spot.type = 'button';
			spot.className = 'hjc-spot';
			spot.setAttribute('aria-label', name);
			const [x, y] = spots[i % spots.length];
			spot.style.left = x + '%';
			spot.style.top = y + '%';
			for (const b of [tab, spot]) {
				b.addEventListener('click', () => {
					show(i);
					// While the section is pinned, scroll position picks the point, so move the page to match.
					if (pinned) window.scrollTo({ top: pinned.start + (pinned.end - pinned.start) * ((i + 0.5) / points.length), behavior: 'instant' });
				});
			}
			tabs.append(tab);
			photo.append(spot);
			return [tab, spot];
		});
		points[0].parentElement.after(tabs);
		const side = document.createElement('div');
		points[0].parentElement.before(side);
		side.append(points[0].parentElement, tabs);
		inside.classList.add('is-live');
		let now = -1;
		show = (i) => {
			if (i === now) return;
			now = i;
			points.forEach((p, n) => p.classList.toggle('is-on', n === i));
			pairs.forEach((pair, n) => pair.forEach((b) => b.setAttribute('aria-pressed', String(n === i))));
		};
		show(0);
	}

	/* ---------- Scroll effects ---------- */

	const mm = gsap.matchMedia();

	mm.add('(prefers-reduced-motion: no-preference) and (min-width: 960px) and (min-height: 680px)', () => {
		if (!photo || points.length < 2) return;
		pinned = ScrollTrigger.create({
			trigger: inside,
			start: 'top top',
			end: () => '+=' + window.innerHeight * 0.4 * points.length,
			pin: true,
			onUpdate: (s) => show(Math.min(points.length - 1, Math.floor(s.progress * points.length))),
		});
		return () => { pinned = null; };
	});

	// Headline fonts change the height of the page, so measure again once they are in.
	document.fonts?.ready.then(() => ScrollTrigger.refresh());
})();
