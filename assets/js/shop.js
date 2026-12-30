/* Store tiles, filters, product choices and the cart count. */
(() => {
	const shop = window.hjcShop;
	const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

	/* ---------- Filters ---------- */

	// Wide screens apply each choice at once. Smaller ones collect choices in a panel until "Show helmets".
	const store = document.querySelector('.hjc-store');
	if (store) {
		const wide = window.matchMedia('(min-width: 1000px)');
		const filters = document.querySelector('#hjc-filters-form');
		const side = store.querySelector('.hjc-side');
		const toggle = store.querySelector('.hjc-bar__toggle');
		const label = toggle.querySelector('.hjc-bar__label');
		// The Back button brings back an older page but keeps the last choice in the boxes. This makes them match the page again.
		window.addEventListener('pageshow', () => filters.reset());
		filters.addEventListener('change', (event) => { if (wide.matches || event.target.name === 'orderby') filters.requestSubmit(); });
		// Sorting sits outside the form, so its changes don't pass through it.
		filters.elements.orderby.addEventListener('change', () => filters.requestSubmit());

		const showState = () => {
			const open = wide.matches ? !store.classList.contains('is-bare') : side.classList.contains('is-open');
			toggle.setAttribute('aria-expanded', String(open));
			label.textContent = !wide.matches ? shop.text.filter : open ? shop.text.hide : shop.text.show;
		};
		// While the panel covers a small screen, nothing behind it can be reached.
		let asleep = [];
		const panel = (open) => {
			side.classList.toggle('is-open', open);
			asleep.forEach((el) => { el.inert = false; });
			asleep = [];
			if (open) {
				for (let el = side; el !== document.body; el = el.parentElement) asleep.push(...[...el.parentElement.children].filter((other) => other !== el && !other.inert));
				asleep.forEach((el) => { el.inert = true; });
				side.querySelector('.hjc-dialog__close').focus();
			} else {
				filters.reset();
				toggle.focus({ preventScroll: true });
			}
			showState();
		};
		toggle.addEventListener('click', () => {
			if (!wide.matches) {
				panel(true);
				return;
			}
			const bare = store.classList.toggle('is-bare');
			try { bare ? sessionStorage.setItem('hjcBare', '1') : sessionStorage.removeItem('hjcBare'); } catch { /* Private windows may not allow it. */ }
			showState();
		});
		side.querySelector('.hjc-dialog__close').addEventListener('click', () => panel(false));
		side.addEventListener('keydown', (event) => { if (event.key === 'Escape' && side.classList.contains('is-open')) panel(false); });
		wide.addEventListener('change', () => { side.classList.contains('is-open') ? panel(false) : showState(); });
		toggle.hidden = false;
		showState();

		// Bring the current link of a sideways row into view.
		const centre = (row) => {
			const current = row.querySelector('[aria-current]');
			if (current) row.scrollLeft = current.offsetLeft - (row.clientWidth - current.offsetWidth) / 2;
		};
		centre(document.querySelector('.hjc-types-nav'));

		const row = document.querySelector('.hjc-models__row');
		if (row) {
			const [back, on] = document.querySelectorAll('.hjc-models__arrow');
			const arrows = () => {
				back.hidden = row.scrollLeft < 4;
				on.hidden = row.scrollLeft > row.scrollWidth - row.clientWidth - 4;
			};
			const move = (way) => row.scrollBy({ left: way * row.clientWidth * 0.75, behavior: calm.matches ? 'auto' : 'smooth' });
			back.addEventListener('click', () => move(-1));
			on.addEventListener('click', () => move(1));
			row.addEventListener('scroll', arrows, { passive: true });
			new ResizeObserver(arrows).observe(row);
			centre(row);
			arrows();
		}
	}

	/* ---------- Message at the bottom of the screen ---------- */

	const toast = document.createElement('div');
	toast.className = 'hjc-toast';
	toast.innerHTML = '<span role="status"></span><a></a>';
	const [message, link] = toast.children;
	link.href = shop.cartUrl;
	link.textContent = shop.text.view;
	document.body.append(toast);
	let timer;
	const say = (text, withLink) => {
		message.textContent = text;
		link.hidden = !withLink;
		toast.classList.add('is-on');
		clearTimeout(timer);
		timer = setTimeout(() => toast.classList.remove('is-on'), 7000);
	};

	/* ---------- Add to cart without leaving the page ---------- */

	// Returns true once the helmet is in the cart. "what" is the wording for the message.
	// "words" is where "Adding" and "Added" show, when that isn't the button itself.
	const addToCart = async (button, id, quantity, what, words = button) => {
		button.setAttribute('aria-busy', 'true');
		words.textContent = shop.text.adding;
		try {
			const reply = await fetch(shop.addUrl, { method: 'POST', body: new URLSearchParams({ product_id: id, quantity }) });
			if (!reply.ok) throw new Error(String(reply.status));
			const data = await reply.json();
			if (data.error) {
				// WooCommerce explains the problem on the helmet's own page.
				window.location = data.product_url;
				return false;
			}
			for (const [selector, html] of Object.entries(data.fragments || {})) {
				if (selector.startsWith('a.hjc-')) document.querySelectorAll(selector).forEach((el) => { el.outerHTML = html; });
			}
			words.textContent = shop.text.added;
			say(shop.text.done.replace('%s', what), true);
			return true;
		} catch {
			say(shop.text.error, false);
			return false;
		} finally {
			button.removeAttribute('aria-busy');
		}
	};

	/* ---------- Colour tiles ---------- */

	// The new colour sweeps over the old one from front to back, like fresh paint. A copy of the old photo
	// stays in view until it is covered. "old" is that photo's src and srcset, and "change" puts the new one in.
	const paintOver = (img, old, change) => {
		img.endPaint?.();
		if (calm.matches) {
			change();
			return;
		}
		const copy = new Image();
		copy.className = 'hjc-old-paint';
		copy.alt = '';
		copy.decoding = 'sync';
		copy.sizes = img.sizes;
		[copy.src, copy.srcset] = old;
		const box = img.parentElement;
		img.after(copy);
		box.classList.add('is-painting');
		let sweep;
		const end = img.endPaint = () => {
			if (img.endPaint !== end) return;
			img.endPaint = null;
			sweep?.cancel();
			copy.remove();
			box.classList.remove('is-painting');
		};
		change();
		img.decode().catch(() => {}).then(() => {
			if (img.endPaint !== end) return;
			sweep = box.animate([{ '--paint': '0%' }, { '--paint': '120%' }], { duration: 600, easing: 'cubic-bezier(0.4, 0, 0.6, 1)' });
			sweep.onfinish = end;
		});
	};
	// Pointing at a colour fetches its photo, so it is ready by the time it is picked.
	const fetched = new Set();
	const fetchPhoto = ([src, srcset], sizes) => {
		if (!src || fetched.has(src)) return;
		fetched.add(src);
		const photo = new Image();
		photo.sizes = sizes;
		[photo.src, photo.srcset] = [src, srcset || ''];
	};

	const setUpTile = (tile) => {
		const colours = JSON.parse(tile.dataset.colours);
		const form = tile.querySelector('form');
		const img = tile.querySelector('.hjc-tile__photo img');
		const sizes = [...form.querySelectorAll('[name="attribute_pa_size"]')];
		const words = form.querySelector('.hjc-quick p');
		const links = tile.querySelectorAll('.hjc-tile__photo, .hjc-tile__name a');
		const picked = () => form.elements.attribute_pa_colour.value;
		const resetWords = () => { words.textContent = sizes.some((size) => !size.disabled) ? shop.text.quick : shop.text.sold; };

		form.querySelectorAll('[name="attribute_pa_colour"]').forEach((radio) => radio.addEventListener('change', () => {
			const colour = colours[radio.value];
			tile.style.setProperty('--tile', colour.tile);
			// The helmet's page then opens in the colour that was picked here.
			links.forEach((link) => {
				const to = new URL(link.href);
				to.searchParams.set('attribute_pa_colour', radio.value);
				link.href = to;
			});
			sizes.forEach((size) => { size.disabled = !colour.sizes[size.value]; });
			resetWords();
			if (img && colour.img) {
				paintOver(img, [img.src, img.srcset], () => { [img.src, img.srcset] = colour.img; });
			}
		}));
		form.querySelectorAll('.hjc-swatches label').forEach((swatch) => swatch.addEventListener('pointerenter', () => {
			const colour = colours[swatch.querySelector('input').value];
			if (img && colour.img) fetchPhoto(colour.img, img.sizes);
		}));

		// One press on a size adds the helmet in the colour that is showing.
		form.addEventListener('submit', async (event) => {
			const size = event.submitter;
			const colour = picked();
			event.preventDefault();
			if (!size || form.querySelector('[aria-busy]')) return;
			const what = `${form.dataset.name}, ${colours[colour].name}, ${size.textContent}`;
			const added = await addToCart(size, colours[colour].sizes[size.value], 1, what, words);
			setTimeout(resetWords, added ? 1800 : 0);
		});
	};
	document.querySelectorAll('.hjc-tile[data-colours]').forEach(setUpTile);

	/* ---------- More helmets while scrolling ---------- */

	const list = store?.querySelector('ul.products');
	if (list) {
		const total = Number(store.dataset.total);
		const here = location.pathname + location.search;
		const after = (page) => page.querySelector('.hjc-store .woocommerce-pagination a.next')?.href || '';
		let next = after(document);
		let html = '';
		let busy = false;

		const end = document.createElement('div');
		end.className = 'hjc-endless';
		// Screen readers hear how many helmets there are now. "Loading" shows only if someone gets ahead of it.
		end.innerHTML = '<span class="screen-reader-text" role="status"></span><p hidden></p><button type="button" class="hjc-button" hidden></button>';
		const [spoken, loading, again] = end.children;
		loading.textContent = shop.text.loading;
		again.textContent = shop.text.more;
		list.after(end);
		store.classList.add('is-endless');

		const add = (items) => {
			const box = document.createElement('template');
			box.innerHTML = items;
			const tiles = [...box.content.children];
			list.append(box.content);
			tiles.filter((tile) => tile.dataset.colours).forEach(setUpTile);
			spoken.textContent = shop.text.shown.replace('%1$s', list.children.length).replace('%2$s', total);
			end.hidden = !next;
		};
		// The Back button opens the page afresh with only the first helmets, so keep the rest and the place on the page.
		const keep = (key, value) => { try { sessionStorage.setItem(key, value); } catch { /* No room or not allowed. Back then opens at the top. */ } };
		const keepPlace = () => { if (html) keep(`hjcPlace ${here}`, String(Math.round(scrollY))); };

		const get = async (url) => {
			const reply = await fetch(url);
			if (!reply.ok) throw new Error(String(reply.status));
			return new DOMParser().parseFromString(await reply.text(), 'text/html');
		};
		const watch = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) load(); }, { rootMargin: '1400px 0px' });
		// One lot at a time, so a slow server is never asked for several at once.
		const load = async () => {
			if (busy || !next) return;
			busy = true;
			loading.hidden = false;
			again.hidden = true;
			try {
				const page = await get(next).catch(() => new Promise((wait) => { setTimeout(wait, 1500); }).then(() => get(next)));
				const items = [...page.querySelectorAll('.hjc-store ul.products > li')].map((li) => li.outerHTML).join('');
				next = after(page);
				html += items;
				add(items);
				// The browser can't find the old place until these helmets are back, so the script does it.
				history.scrollRestoration = 'manual';
				keep(`hjcStore ${here}`, JSON.stringify({ html, next }));
				keepPlace();
				// Look again: a tall screen may still have room.
				watch.unobserve(end);
				if (next) watch.observe(end);
			} catch {
				again.hidden = false;
				watch.unobserve(end);
			} finally {
				busy = false;
				loading.hidden = true;
			}
		};
		again.addEventListener('click', load);

		const isBack = performance.getEntriesByType('navigation')[0]?.type === 'back_forward';
		let kept = null;
		try {
			if (isBack) {
				kept = JSON.parse(sessionStorage.getItem(`hjcStore ${here}`));
				if (kept) {
					({ next, html } = kept);
					add(html);
					const place = Number(sessionStorage.getItem(`hjcPlace ${here}`));
					const goBack = () => window.scrollTo({ top: place, behavior: 'instant' });
					goBack();
					// An address that ends in #helmets makes the browser jump there once the page has loaded.
					window.addEventListener('load', () => requestAnimationFrame(goBack), { once: true });
				}
			} else {
				// A fresh visit starts again, so Back never jumps to a place from an older one.
				sessionStorage.removeItem(`hjcStore ${here}`);
				sessionStorage.removeItem(`hjcPlace ${here}`);
			}
		} catch { /* Nothing kept, or it can't be read. */ }
		if (!kept) history.scrollRestoration = 'auto';
		let still;
		window.addEventListener('scroll', () => { clearTimeout(still); still = setTimeout(keepPlace, 150); }, { passive: true });
		list.addEventListener('click', keepPlace, true);
		end.hidden = !next;
		if (next) watch.observe(end);
	}

	/* ---------- Product page: photos ---------- */

	// With several photos the gallery is a row that swipes. Small photos under it do the same job for a mouse.
	const world = document.querySelector('.hjc-world');
	const buildThumbs = () => {
		world.querySelectorAll('.hjc-thumbs, .hjc-angles').forEach((el) => el.remove());
		const row = world.querySelector('.woocommerce-product-gallery__wrapper');
		const all = row ? [...row.querySelectorAll('.woocommerce-product-gallery__image')] : [];
		// Photos that belong to a colour show only while that colour is picked.
		const picker = document.querySelector('.variations_form select[name="attribute_pa_colour"]');
		const colour = picker ? picker.value : all.find((p) => p.dataset.colour)?.dataset.colour;
		// A colour without its own side views borrows the ones of the colour that has the most, and the page says so.
		const own = all.some((p) => p.dataset.colour && p.dataset.colour === colour);
		const count = (slug) => all.filter((p) => p.dataset.colour === slug).length;
		const lent = own ? null : all.filter((p) => p.dataset.colour).sort((a, b) => count(b.dataset.colour) - count(a.dataset.colour))[0];
		const show = lent ? lent.dataset.colour : colour;
		all.forEach((p) => { p.hidden = Boolean(p.dataset.colour) && p.dataset.colour !== show; });
		const photos = all.filter((p) => !p.hidden);
		if (photos.length < 2) return;
		const thumbs = document.createElement('div');
		thumbs.className = 'hjc-thumbs';
		const buttons = photos.map((photo, i) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('aria-label', shop.text.photo.replace('%d', i + 1));
			const small = new Image();
			small.alt = '';
			small.src = photo.dataset.thumb || photo.querySelector('img')?.src || '';
			b.append(small);
			b.addEventListener('click', () => row.scrollTo({ left: photo.offsetLeft - photos[0].offsetLeft, behavior: calm.matches ? 'auto' : 'smooth' }));
			thumbs.append(b);
			return b;
		});
		const mark = () => {
			const now = Math.round(row.scrollLeft / row.clientWidth);
			buttons.forEach((b, i) => b.setAttribute('aria-pressed', String(i === now)));
		};
		row.onscroll = mark;
		mark();
		if (lent?.dataset.colourName) {
			const line = document.createElement('p');
			line.className = 'hjc-angles';
			line.textContent = shop.text.angles.replace('%s', lent.dataset.colourName.toLowerCase());
			world.append(line);
		}
		world.append(thumbs);
	};
	if (world) buildThumbs();

	/* ---------- Product page: buttons in place of drop-downs ---------- */

	const choices = document.querySelector('.variations_form');
	if (world && choices?.querySelector('.variations') && window.jQuery) {
		const colours = JSON.parse(world.dataset.colours || '{}');
		const $form = window.jQuery(choices);
		const buy = choices.querySelector('.single_add_to_cart_button');
		// The list is false on helmets with very many variations. WooCommerce then looks each one up itself.
		const variations = JSON.parse(choices.dataset.product_variations || 'false') || [];
		const matching = (wants) => variations.filter(({ attributes }) => Object.entries(wants).every(([name, value]) => !value || !attributes[name] || attributes[name] === value));
		const inStock = (wants) => matching(wants).some((v) => v.is_in_stock && v.is_purchasable);
		const chosen = () => Object.fromEntries(groups.map((g) => [g.select.name, g.select.value]));
		const set = (select, value) => {
			select.value = value;
			window.jQuery(select).trigger('change');
		};

		const groups = [...choices.querySelectorAll('.variations select')].map((select) => {
			const isColour = select.id === 'pa_colour';
			const label = choices.querySelector(`label[for="${select.id}"]`);
			// The chosen colour, or a request to choose, sits beside the label.
			const note = document.createElement('span');
			note.className = 'hjc-choice__note';
			note.id = `${select.id}-note`;
			label?.after(note);
			const box = document.createElement('div');
			box.className = 'hjc-choice' + (isColour ? ' hjc-choice--colour' : '');
			box.setAttribute('role', 'group');
			box.setAttribute('aria-label', label?.textContent.trim() || '');
			box.setAttribute('aria-describedby', note.id);
			const group = { select, isColour, box, note };
			// WooCommerce removes options that can't be bought from the list, so keep the full set here.
			group.buttons = [...select.options].filter((o) => o.value).map((option) => {
				const b = document.createElement('button');
				b.type = 'button';
				b.value = option.value;
				b.dataset.name = option.text;
				if (isColour && colours[option.value]) {
					b.style.setProperty('--swatch', colours[option.value].swatch);
					b.setAttribute('aria-label', option.text);
					b.title = option.text;
				} else {
					b.textContent = option.text;
				}
				b.addEventListener('click', () => {
					if (!isColour) {
						set(select, select.value === b.value ? '' : b.value);
						return;
					}
					// One colour is always on show. A size it doesn't come in is let go first.
					dropGone({ [select.name]: b.value });
					set(select, b.value);
				});
				if (isColour) {
					b.addEventListener('pointerenter', () => {
						const image = matching({ [select.name]: b.value }).find((v) => v.image?.src)?.image;
						if (image) fetchPhoto([image.src, image.srcset], image.sizes || '');
					});
				}
				box.append(b);
				return b;
			});
			select.after(box);
			select.hidden = true;
			return group;
		});

		const ask = (group, on) => {
			group.box.classList.toggle('is-missing', on);
			group.note.classList.toggle('is-missing', on);
			if (on) group.note.textContent = group.select.id === 'pa_size' ? shop.text.choose : shop.text.pick;
		};
		const dropGone = (colour) => {
			if (!variations.length) return;
			groups.forEach(({ select, isColour }) => {
				if (!isColour && select.value && !inStock({ ...colour, [select.name]: select.value })) set(select, '');
			});
		};
		// On a phone the buy box is soon out of sight, so a slim bar takes over until the next row of helmets.
		const bar = document.createElement('div');
		bar.className = 'hjc-buybar';
		bar.innerHTML = '<span class="hjc-buybar__what"><b></b><span></span></span><button type="button" class="hjc-button"></button>';
		const [barName, barPrice] = bar.firstChild.children;
		const barButton = bar.lastChild;
		barName.textContent = document.querySelector('.product_title').textContent.trim();
		barPrice.textContent = document.querySelector('.summary > .price')?.textContent.trim() || '';
		toast.before(bar);
		barButton.addEventListener('click', () => buy.click());
		const labelBar = () => {
			const size = groups.find((g) => !g.isColour && !g.select.value);
			barButton.textContent = size && !buy.disabled && buy.getAttribute('aria-busy') !== 'true' ? shop.text.choose : buy.textContent;
			barButton.disabled = buy.disabled;
		};
		new MutationObserver(labelBar).observe(buy, { childList: true, attributes: true, attributeFilter: ['disabled', 'aria-busy'] });
		let past = false;
		let next = false;
		const showBar = () => bar.classList.toggle('is-on', past && !next);
		new IntersectionObserver(([e]) => { past = !e.isIntersecting && e.boundingClientRect.top < 0; showBar(); }).observe(choices);
		const more = document.querySelector('.related.products') || document.querySelector('.hjc-footer');
		new IntersectionObserver(([e]) => { next = e.isIntersecting || e.boundingClientRect.top < 0; showBar(); }).observe(more);

		const resetButton = () => {
			const colour = groups.find((g) => g.isColour);
			const gone = variations.length > 0 && !inStock(colour ? { [colour.select.name]: colour.select.value } : {});
			buy.disabled = gone;
			buy.textContent = gone ? shop.text.sold : shop.text.add;
		};
		const sync = () => {
			groups.forEach((group) => {
				const { select, buttons, isColour, note } = group;
				const open = new Set([...select.options].filter((o) => !o.disabled).map((o) => o.value));
				buttons.forEach((b) => {
					b.setAttribute('aria-pressed', String(b.value === select.value));
					if (variations.length) b.disabled = !isColour && !inStock({ ...chosen(), [select.name]: b.value });
					else b.disabled = !open.has(b.value);
				});
				if (select.value) ask(group, false);
				if (!note.classList.contains('is-missing')) note.textContent = isColour ? buttons.find((b) => b.value === select.value)?.dataset.name || '' : '';
				if (isColour && colours[select.value]) world.style.setProperty('--tile', colours[select.value].tile);
			});
			if (buy.getAttribute('aria-busy') !== 'true') resetButton();
			labelBar();
		};

		// WooCommerce changes the photo only once every choice is made. Here the colour alone is enough.
		const photo = () => world.querySelector('.woocommerce-product-gallery__image img');
		let shown = [photo()?.src, photo()?.srcset];
		let ready = false;
		let angles = document.querySelector('.variations_form select[name="attribute_pa_colour"]')?.value;
		const showColour = () => {
			const colour = groups.find((g) => g.isColour);
			if (colour?.select.value && groups.some((g) => !g.select.value)) {
				const match = matching({ [colour.select.name]: colour.select.value }).find((v) => v.image?.src);
				if (match) $form.wc_variations_image_update(match);
			}
			const img = photo();
			if (!img) return;
			if (img.src === shown[0]) {
				// Two colours can share a main photo and still have different side views.
				if (colour && colour.select.value !== angles) buildThumbs();
				angles = colour?.select.value;
				return;
			}
			angles = colour?.select.value;
			// WooCommerce has already put the new photo in by now. A link that asked for a colour just shows it.
			if (ready) paintOver(img, shown, () => {});
			shown = [img.src, img.srcset];
			world.querySelector('.woocommerce-product-gallery__wrapper').scrollLeft = 0;
			buildThumbs();
			const first = world.querySelector('.hjc-thumbs img');
			if (first) first.src = img.src;
		};

		let variation = null;
		$form.on('found_variation', (event, found) => { variation = found; });
		$form.on('reset_data', () => { variation = null; });
		$form.on('woocommerce_update_variation_values found_variation reset_data', sync);
		$form.on('woocommerce_variation_has_changed', () => { sync(); showColour(); });
		// Runs once WooCommerce is ready: a link may have asked for a colour, or for a size that has since sold out.
		$form.on('wc_variation_form', () => {
			const colour = groups.find((g) => g.isColour);
			dropGone(colour ? { [colour.select.name]: colour.select.value } : {});
			sync();
			showColour();
			ready = true;
		});
		sync();

		// Caught before WooCommerce's own click handler, which would open a browser alert.
		choices.addEventListener('click', (event) => {
			if (!event.target.closest('.single_add_to_cart_button')) return;
			const missing = groups.filter((g) => !g.select.value);
			if (!missing.length) {
				// WooCommerce marks the button ready 200ms after the last choice. A quicker click counts too.
				if (variation?.is_in_stock && variation.is_purchasable) buy.classList.remove('disabled', 'wc-variation-selection-needed', 'wc-variation-is-unavailable');
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			missing.forEach((g) => ask(g, true));
			missing[0].buttons.find((b) => !b.disabled)?.focus();
		}, true);

		choices.addEventListener('submit', async (event) => {
			// A variation left on "Any size" needs WooCommerce's own form, which sends the choice along.
			if (!variation?.variation_id || Object.values(variation.attributes).includes('')) return;
			event.preventDefault();
			if (buy.getAttribute('aria-busy') === 'true') return;
			const name = document.querySelector('.product_title').textContent.trim();
			const what = [name, ...groups.map((g) => g.buttons.find((b) => b.value === g.select.value)?.dataset.name)].join(', ');
			const added = await addToCart(buy, variation.variation_id, choices.elements.quantity?.value || 1, what);
			setTimeout(resetButton, added ? 1800 : 0);
		});
	}

	/* ---------- Size guide ---------- */

	const sizing = document.querySelector('.hjc-sizing');
	if (sizing) {
		const find = sizing.querySelector('.hjc-sizing__find');
		const head = find.querySelector('input');
		const answer = find.querySelector('.hjc-sizing__answer');
		const rows = [...sizing.querySelectorAll('tbody tr')];
		const dialog = sizing.closest('dialog');
		const link = document.querySelector('.hjc-size-link');
		const sizeLabel = document.querySelector('.variations label[for="pa_size"]');
		const sizeButton = (size) => [...document.querySelectorAll('.hjc-choice button')].find((b) => b.value.toUpperCase() === size);
		find.hidden = false;

		head.addEventListener('input', () => {
			const cm = Number(head.value);
			rows.forEach((row) => row.classList.remove('is-yours'));
			answer.textContent = '';
			// Wait for a whole number of centimetres before answering.
			if (cm < 45) return;
			const row = cm >= Number(sizing.dataset.from) - 0.5 && rows.find((r) => cm <= Number(r.dataset.to));
			if (!row) {
				answer.textContent = shop.text.noSize;
				return;
			}
			row.classList.add('is-yours');
			const size = row.dataset.size;
			// Some head sizes sit on two rows of the chart, or between two.
			const at = rows.indexOf(row);
			const pair = rows[at + 1] && cm >= Number(rows[at + 1].dataset.from) ? [row, rows[at + 1]] : at && cm < Number(row.dataset.from) ? [rows[at - 1], row] : null;
			answer.textContent = pair
				? shop.text.between.replace('%1$s', pair[0].dataset.size).replace('%2$s', pair[1].dataset.size).replace('%3$s', size)
				: shop.text.yourSize.replace('%s', size);
			if (!dialog) return;
			const button = sizeButton(size);
			if (!button || button.disabled) {
				answer.textContent += ' ' + shop.text.notMade;
				return;
			}
			const pick = document.createElement('button');
			pick.type = 'button';
			pick.className = 'hjc-button';
			pick.textContent = shop.text.pickSize.replace('%s', size);
			pick.addEventListener('click', () => {
				if (button.getAttribute('aria-pressed') !== 'true') button.click();
				dialog.close();
			});
			answer.append(pick);
		});

		if (dialog && link) {
			if (sizeLabel) sizeLabel.parentElement.append(link);
			link.addEventListener('click', (event) => {
				if (event.ctrlKey || event.metaKey || event.shiftKey) return;
				event.preventDefault();
				dialog.showModal();
			});
			dialog.querySelector('.hjc-dialog__close').addEventListener('click', () => dialog.close());
			// A click on the dark area around the guide lands on the dialog itself.
			dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
		}
	}

	/* ---------- Cart page: keep the number in the header right ---------- */

	const data = window.wp?.data;
	if (data && document.querySelector('.wp-block-woocommerce-cart')) {
		data.subscribe(() => {
			const cart = data.select('wc/store/cart');
			const count = document.querySelector('.hjc-cart__count');
			if (!cart?.hasFinishedResolution('getCartData') || !count) return;
			const items = String(cart.getCartData().itemsCount);
			if (count.textContent !== items) count.textContent = items;
		});
	}
})();
