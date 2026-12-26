/* Store tiles, filters, product choices and the cart count. */
(() => {
	const shop = window.hjcShop;
	const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

	/* ---------- Filters: apply as soon as a choice changes ---------- */

	const filters = document.querySelector('.hjc-filters__form');
	filters?.addEventListener('change', () => filters.requestSubmit());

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

	/* ---------- Colour tiles ---------- */

	const flyIn = (img) => {
		if (!calm.matches) img.animate([{ translate: '-14% 0', opacity: 0 }, { translate: '0 0', opacity: 1 }], { duration: 380, easing: 'cubic-bezier(.2,.8,.2,1)' });
	};

	document.querySelectorAll('.hjc-tile[data-colours]').forEach((tile) => {
		const colours = JSON.parse(tile.dataset.colours);
		const form = tile.querySelector('form');
		const img = tile.querySelector('.hjc-tile__photo img');
		const size = form.elements.attribute_pa_size;
		const button = form.querySelector('button');
		const picked = () => form.elements.attribute_pa_colour.value;

		const sizesFor = (colour) => {
			for (const option of size.options) {
				if (!option.value) continue;
				option.disabled = !colours[colour].sizes[option.value];
				if (option.disabled && option.selected) size.value = '';
			}
		};

		form.querySelectorAll('[name="attribute_pa_colour"]').forEach((radio) => radio.addEventListener('change', () => {
			const colour = colours[radio.value];
			tile.style.setProperty('--tile', colour.tile);
			sizesFor(radio.value);
			if (img && colour.img) {
				const next = new Image();
				next.onload = next.onerror = () => {
					if (picked() !== radio.value) return;
					[img.src, img.srcset] = colour.img;
					flyIn(img);
				};
				next.sizes = img.sizes;
				[next.src, next.srcset] = colour.img;
			}
		}));

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			if (button.getAttribute('aria-busy') === 'true') return;
			const colour = picked();
			const id = colours[colour].sizes[size.value];
			if (!id) return;
			button.setAttribute('aria-busy', 'true');
			button.textContent = shop.text.adding;
			try {
				const reply = await fetch(shop.addUrl, { method: 'POST', body: new URLSearchParams({ product_id: id, quantity: 1 }) });
				if (!reply.ok) throw new Error(String(reply.status));
				const data = await reply.json();
				if (data.error) {
					// WooCommerce explains the problem on the helmet's own page.
					window.location = data.product_url;
					return;
				}
				for (const [selector, html] of Object.entries(data.fragments || {})) {
					if (selector.startsWith('a.hjc-')) document.querySelectorAll(selector).forEach((el) => { el.outerHTML = html; });
				}
				button.textContent = shop.text.added;
				say(shop.text.done.replace('%s', `${form.dataset.name}, ${colours[colour].name}, ${size.selectedOptions[0].text}`), true);
			} catch {
				button.textContent = shop.text.add;
				say(shop.text.error, false);
			} finally {
				button.removeAttribute('aria-busy');
				setTimeout(() => { button.textContent = shop.text.add; }, 1800);
			}
		});
	});

	/* ---------- Product page: buttons in place of drop-downs ---------- */

	const world = document.querySelector('.hjc-world');
	const choices = document.querySelector('.variations_form');
	if (choices && window.jQuery) {
		const colours = JSON.parse(world?.dataset.colours || '{}');
		const $form = window.jQuery(choices);
		const groups = [...choices.querySelectorAll('.variations select')].map((select) => {
			const isColour = select.id === 'pa_colour';
			const box = document.createElement('div');
			box.className = 'hjc-choice' + (isColour ? ' hjc-choice--colour' : '');
			box.setAttribute('role', 'group');
			box.setAttribute('aria-label', choices.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || '');
			// WooCommerce removes options that can't be bought from the list, so keep the full set here.
			const buttons = [...select.options].filter((o) => o.value).map((option) => {
				const b = document.createElement('button');
				b.type = 'button';
				b.value = option.value;
				if (isColour && colours[option.value]) {
					b.style.setProperty('--swatch', colours[option.value].swatch);
					b.setAttribute('aria-label', option.text);
					b.title = option.text;
				} else {
					b.textContent = option.text;
				}
				b.addEventListener('click', () => {
					select.value = select.value === b.value ? '' : b.value;
					window.jQuery(select).trigger('change');
				});
				box.append(b);
				return b;
			});
			select.after(box);
			select.hidden = true;
			return { select, buttons, isColour };
		});
		// Sizes that are sold out in the chosen colour are crossed out. The list is false on helmets with very many variations.
		const variations = JSON.parse(choices.dataset.product_variations || 'false') || [];
		const soldOut = (select, value) => {
			const matches = variations.filter(({ attributes }) => groups.every((g) => {
				const want = g.select === select ? value : g.select.value;
				const has = attributes[g.select.name];
				return !want || !has || has === want;
			}));
			return matches.length > 0 && !matches.some((v) => v.is_in_stock);
		};
		const sync = () => groups.forEach(({ select, buttons, isColour }) => {
			const open = new Set([...select.options].filter((o) => !o.disabled).map((o) => o.value));
			buttons.forEach((b) => {
				b.setAttribute('aria-pressed', String(b.value === select.value));
				b.disabled = !open.has(b.value) || (!isColour && b.value !== select.value && soldOut(select, b.value));
			});
			if (isColour && world && colours[select.value]) world.style.setProperty('--tile', colours[select.value].tile);
		});
		$form.on('woocommerce_update_variation_values woocommerce_variation_has_changed reset_data found_variation', sync);
		sync();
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
