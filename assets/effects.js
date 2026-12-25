// Promptable effects: see effects.css for the classes. No dependencies.
( () => {
	const root = document.documentElement;
	const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	root.classList.add( 'cc-js' );

	// Sticky header: expose its height, overlay it on a hero, mark the scrolled state.
	const header = document.querySelector( '.cc-sticky-header' );
	const wrapper = header && header.closest( '.wp-site-blocks > header' );
	if ( wrapper ) {
		const setHeight = () => root.style.setProperty( '--cc-header-h', wrapper.offsetHeight + 'px' );
		setHeight();
		new ResizeObserver( setHeight ).observe( wrapper );
		if ( document.querySelector( '.cc-hero' ) ) {
			root.classList.add( 'cc-has-hero' );
		}
	}

	// Scroll-linked zoom.
	const zooms = reduce ? [] : [ ...document.querySelectorAll( '.cc-scroll-zoom' ) ];
	let ticking = false;
	const update = () => {
		ticking = false;
		root.classList.toggle( 'cc-scrolled', window.scrollY > 8 );
		const vh = window.innerHeight;
		for ( const el of zooms ) {
			const top = el.getBoundingClientRect().top;
			const p = Math.min( 1, Math.max( 0, ( vh * 0.95 - top ) / ( vh * 0.55 ) ) );
			el.style.setProperty( '--cc-p', p.toFixed( 3 ) );
		}
	};
	const onScroll = () => {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	};
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	window.addEventListener( 'resize', onScroll );
	update();

	// Reveal on scroll.
	const reveals = document.querySelectorAll( '.cc-reveal, .cc-reveal-stagger' );
	document.querySelectorAll( '.cc-reveal-stagger' ).forEach( ( el ) => {
		[ ...el.children ].forEach( ( child, i ) => child.style.setProperty( '--cc-i', i ) );
	} );
	if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
		reveals.forEach( ( el ) => el.classList.add( 'is-revealed' ) );
	} else {
		const io = new IntersectionObserver( ( entries ) => {
			for ( const entry of entries ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-revealed' );
					io.unobserve( entry.target );
				}
			}
		}, { rootMargin: '0px 0px -10% 0px', threshold: 0.12 } );
		reveals.forEach( ( el ) => io.observe( el ) );
	}

	// Animated accordion for Details blocks.
	if ( ! reduce ) {
		document.querySelectorAll( '.wp-block-details' ).forEach( ( details ) => {
			const summary = details.querySelector( 'summary' );
			if ( ! summary ) {
				return;
			}
			let animation = null;
			summary.addEventListener( 'click', ( event ) => {
				event.preventDefault();
				if ( animation ) {
					animation.cancel();
				}
				const start = details.offsetHeight;
				const opening = ! details.open;
				if ( opening ) {
					details.open = true;
				}
				const end = opening ? details.offsetHeight : summary.offsetHeight;
				details.style.overflow = 'hidden';
				animation = details.animate( { height: [ start + 'px', end + 'px' ] }, { duration: 320, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' } );
				animation.onfinish = () => {
					animation = null;
					details.open = opening;
					details.style.overflow = '';
				};
				animation.oncancel = () => {
					animation = null;
				};
			} );
		} );
	}
} )();
