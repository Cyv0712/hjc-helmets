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

	/* ---------- Wind tunnel ---------- */

	const hero = document.querySelector('.hjc-hero');
	const stage = hero?.querySelector('.hjc-hero__stage');
	const slider = hero?.querySelector('.hjc-wind input');

	if (stage) {
		const COUNT = 17, CX = 730, CY = 300, R = 238, GAP = 520;
		const svg = make('svg', { class: 'hjc-air', viewBox: '0 0 1440 600', preserveAspectRatio: 'xMidYMid slice', 'aria-hidden': 'true' });
		const lines = Array.from({ length: COUNT }, (_, i) => {
			const hot = i % 5 === 2;
			const base = make('path', { fill: 'none', stroke: '#c3c7c9', 'stroke-width': 2 });
			const gust = make('path', { fill: 'none', stroke: hot ? '#0052a4' : i % 2 ? '#231916' : '#85898c', 'stroke-width': hot ? 5 : 2.5, 'stroke-linecap': 'round' });
			svg.append(base, gust);
			return { base, gust, d: (i - (COUNT - 1) / 2) * 38 + 6, i, offset: (i * 137) % GAP };
		});
		stage.prepend(svg);

		const title = hero.querySelector('.hjc-hero__title');
		const helmet = stage.querySelector('.wp-block-image');
		const value = hero.querySelector('.hjc-wind__value');
		const wind = { speed: slider ? Number(slider.value) : 160 };

		// Air parts around the helmet, and gets rougher behind it as the speed climbs.
		const draw = () => {
			const v = wind.speed;
			for (const l of lines) {
				const side = l.d < 0 ? -1 : 1;
				let path = '';
				for (let x = -20; x <= 1460; x += 20) {
					const near = Math.exp(-(((x - CX) / 300) ** 2));
					const behind = Math.max(0, (CX - 160 - x) / 560);
					const y = CY + side * Math.sqrt(l.d * l.d + R * R * near) + Math.sin(x / 46 + l.i * 1.7) * behind * Math.max(0, 1 - Math.abs(l.d) / 260) * v * 0.17;
					path += (path ? 'L' : 'M') + x + ' ' + y.toFixed(1);
				}
				l.base.setAttribute('d', path);
				l.gust.setAttribute('d', path);
				const dash = 60 + v * 1.6;
				l.gust.style.strokeDasharray = `${dash} ${GAP - dash}`;
				l.gust.style.opacity = Math.min(1, v / 20);
			}
			if (title) title.style.fontStretch = (62 + v * 0.315).toFixed(1) + '%';
			if (value) value.textContent = Math.round(v);
			if (slider) {
				slider.value = v;
				slider.style.setProperty('--fill', v / 2 + '%');
				slider.setAttribute('aria-valuetext', Math.round(v) + ' km/h');
			}
		};
		const place = () => lines.forEach((l) => { l.gust.style.strokeDashoffset = l.offset; });
		draw();
		place();

		let ramp;
		slider?.addEventListener('input', () => {
			ramp?.kill();
			wind.speed = Number(slider.value);
			draw();
		});

		if (!still.matches) {
			// Start calm, then let the fan spin up. The one big moment when the page opens.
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
			// Fast air makes the helmet tremble a little.
			if (helmet) helmet.style.translate = `0 ${(Math.sin(time * 31) * Math.max(0, wind.speed - 90) * 0.012).toFixed(2)}px`;
		});
	}

	/* ---------- Helmet styles: the air line behind each row ---------- */

	const rows = [...document.querySelectorAll('.hjc-type')];
	const rowLines = rows.map((row, i) => {
		const svg = make('svg', { class: 'hjc-type__line', viewBox: '0 0 1328 200', preserveAspectRatio: 'none', 'aria-hidden': 'true' });
		const path = make('path', { d: 'M1328 198C1190 198 1290 172 1200 172C1110 172 1060 198 960 198C700 198 500 198 0 198', fill: 'none', stroke: ['#0052a4', '#231916', '#85898c', '#231916'][i % 4], 'stroke-width': 4, 'vector-effect': 'non-scaling-stroke', pathLength: 1 });
		svg.append(path);
		row.prepend(svg);
		row.classList.add('has-line');
		return path;
	});

	/* ---------- Look closer: three points on one helmet ---------- */

	const inside = document.querySelector('.hjc-inside');
	const points = inside ? [...inside.querySelectorAll('.hjc-point')] : [];
	const photo = inside?.querySelector('.hjc-inside__helmet');
	let show = () => {};
	let pinned = null;

	if (points.length > 1 && photo) {
		const spots = [[46, 13], [31, 84], [79, 75], [52, 52], [17, 44], [66, 32]];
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

	mm.add('(prefers-reduced-motion: no-preference)', () => {
		if (stage) {
			const helmet = stage.querySelector('.wp-block-image img');
			gsap.to(helmet, { xPercent: 26, rotation: 7, ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
		}
		rows.forEach((row, i) => {
			const helmet = row.querySelector('.wp-block-image');
			const line = gsap.timeline({ scrollTrigger: { trigger: row, start: 'top 92%', end: 'top 45%', scrub: 0.4 } });
			line.fromTo(rowLines[i], { strokeDasharray: 1, strokeDashoffset: 1 }, { strokeDashoffset: 0, ease: 'none' }, 0);
			if (helmet) line.from(helmet, { x: 160, ease: 'power2.out' }, 0);
		});
		const closing = document.querySelector('.hjc-closing h2');
		if (closing) gsap.from(closing, { fontStretch: '62%', ease: 'none', scrollTrigger: { trigger: closing, start: 'top 95%', end: 'top 45%', scrub: true } });
	});

	mm.add('(prefers-reduced-motion: no-preference) and (min-width: 760px)', () => {
		rows.forEach((row) => {
			const name = row.querySelector('h3');
			if (name) gsap.from(name, { fontStretch: '62%', ease: 'none', scrollTrigger: { trigger: row, start: 'top 95%', end: 'top 50%', scrub: true } });
		});
	});

	mm.add('(prefers-reduced-motion: no-preference) and (min-width: 960px) and (min-height: 680px)', () => {
		if (!photo || points.length < 2) return;
		pinned = ScrollTrigger.create({
			trigger: inside,
			start: 'top top',
			end: () => '+=' + window.innerHeight * 0.6 * points.length,
			pin: true,
			onUpdate: (s) => show(Math.min(points.length - 1, Math.floor(s.progress * points.length))),
		});
		return () => { pinned = null; };
	});

	// Headline fonts change the height of the page, so measure again once they are in.
	document.fonts?.ready.then(() => ScrollTrigger.refresh());
})();
